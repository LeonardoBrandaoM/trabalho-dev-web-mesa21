<?php
/*
 * api/jogo.php
 * Esse arquivo é o "motor" do jogo de 21. Não desenha nada na tela - ele só
 * recebe uma ação em JSON (vinda do fetch do jogo.js) e devolve o estado
 * atualizado da mão, também em JSON. O baralho e as cartas de cada mão
 * ficam guardados na SESSÃO do servidor, nunca no navegador. Assim, se
 * alguém abrir o F12 e mexer no JavaScript, não adianta nada: quem decide
 * as cartas e o resultado é sempre o PHP.
 * Ações aceitas no corpo do POST (sempre {"acao": "..."}):
 *   estado  -> retoma uma mão que já estava em andamento
 *   iniciar -> {mesa_id, aposta} começa uma mão nova
 *   pedir   -> compra mais uma carta
 *   parar   -> encerra a vez do jogador e deixa o dealer jogar
 */
require '../config.php';
header('Content-Type: application/json');

// Atalho pra responder em JSON e já encerrar o script - evita repetir
// json_encode/exit em cada ação abaixo.
function responder($dados, $codigo = 200) { http_response_code($codigo); echo json_encode($dados); exit; }

// Essa página responde JSON, não HTML, então não dá pra usar exigir_login()
// (que redireciona para login.php) - aqui o certo é devolver um erro 401
// e deixar o JS decidir o que fazer com isso.
if (empty($_SESSION['jogador_id'])) responder(['erro' => 'Faça login para jogar.'], 401);
$jogadorId = $_SESSION['jogador_id'];
$entrada = json_decode(file_get_contents('php://input'), true) ?? [];
$acao = $entrada['acao'] ?? '';

// ---------- Regras do 21 ----------

// Monta um baralho completo (4 naipes × 13 valores = 52 cartas) e embaralha.
// Cada carta é só um array associativo, nada sofisticado.
function novo_baralho() {
    $baralho = [];
    foreach (['♠', '♥', '♦', '♣'] as $naipe) {
        foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $valor) {
            $baralho[] = ['valor' => $valor, 'naipe' => $naipe];
        }
    }
    shuffle($baralho);
    return $baralho;
}

// Soma os pontos de uma mão. A parte chata é o Ás: ele vale 11, mas se isso
// estourar 21, cada Ás na mão pode "virar" 1 ponto até o total encaixar
// (ou até acabarem os ases). Por isso o while no final em vez de um if.
function pontos($mao) {
    $total = 0; $ases = 0;
    foreach ($mao as $c) {
        if ($c['valor'] === 'A') { $total += 11; $ases++; }
        elseif (in_array($c['valor'], ['J', 'Q', 'K'])) $total += 10;
        else $total += (int)$c['valor'];
    }
    while ($total > 21 && $ases > 0) { $total -= 10; $ases--; } // Ás passa a valer 1
    return $total;
}

// "21 natural" é fazer 21 logo nas duas primeiras cartas (não vale depois
// de comprar mais uma). Paga mais que uma vitória normal (ver finalizar()).
function eh_21_natural($mao) { return count($mao) === 2 && pontos($mao) === 21; }

// Monta o JSON que o navegador recebe depois de cada jogada. Enquanto a mão
// não acabou ($fim == null), a 2ª carta do dealer vira uma carta "?" - é
// assim que o jogo esconde a carta escondida do dealer sem o JS nunca
// chegar a receber o valor real por engano.
function estado($m, $fim = null) {
    $dealer = $m['dealer'];
    if (!$fim) $dealer = [$dealer[0], ['valor' => '?', 'naipe' => '?']];
    return [
        'jogador' => $m['jogador'], 'pontos_jogador' => pontos($m['jogador']),
        'dealer' => $dealer, 'pontos_dealer' => $fim ? pontos($m['dealer']) : null,
        'aposta' => $m['aposta'], 'fim' => $fim,
    ];
}

// Encerra a mão: decide o resultado, atualiza o saldo e grava a partida (UPDATE + CREATE).
// A ordem de comparação importa: primeiro vê se o jogador estourou (perde
// na hora, nem olha o dealer), depois o 21 natural (paga 3 por 2, ou seja,
// 1.5x a aposta), depois compara os pontos normalmente. Empate devolve a
// aposta (variação 0).
function finalizar($pdo, $jogadorId, $m) {
    $pj = pontos($m['jogador']);
    $pd = pontos($m['dealer']);
    $aposta = $m['aposta'];
    if ($pj > 21)                                          { $res = 'derrota';    $var = -$aposta; }
    elseif (eh_21_natural($m['jogador']) && !eh_21_natural($m['dealer'])) { $res = '21 natural'; $var = (int)floor($aposta * 1.5); }
    elseif ($pd > 21 || $pj > $pd)                         { $res = 'vitoria';    $var = $aposta; }
    elseif ($pj < $pd)                                     { $res = 'derrota';    $var = -$aposta; }
    else                                                   { $res = 'empate';     $var = 0; }

    // UPDATE do saldo + INSERT da partida andam juntos numa transação: ou os
    // dois acontecem, ou nenhum. Sem isso, uma falha no meio do caminho
    // podia mudar o saldo sem deixar registro da mão (ou o contrário).
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE jogadores SET saldo = saldo + ? WHERE id = ?')->execute([$var, $jogadorId]);
    $pdo->prepare('INSERT INTO partidas (jogador_id, mesa_id, aposta, resultado, pontos_jogador, pontos_dealer, variacao)
                   VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$jogadorId, $m['mesa_id'], $aposta, $res, $pj, $pd, $var]);
    $pdo->commit();

    // A mão acabou, então limpa da sessão - a próxima "iniciar" começa do zero.
    unset($_SESSION['mao']);
    $saldo = $pdo->prepare('SELECT saldo FROM jogadores WHERE id = ?');
    $saldo->execute([$jogadorId]);
    return estado($m, ['resultado' => $res, 'variacao' => $var, 'saldo' => (int)$saldo->fetchColumn()]);
}

// ---------- Ações ----------
// Retoma uma mão em andamento (ex.: o jogador recarregou a página)
if ($acao === 'estado') responder(isset($_SESSION['mao']) ? estado($_SESSION['mao']) : ['vazio' => true]);

if ($acao === 'iniciar') {
    // Impede abandonar uma mão ruim para começar outra
    if (isset($_SESSION['mao'])) responder(['erro' => 'Termine a mão atual antes de começar outra.'], 400);

    $st = $pdo->prepare('SELECT * FROM mesas WHERE id = ?');
    $st->execute([(int)($entrada['mesa_id'] ?? 0)]);
    $mesa = $st->fetch();
    if (!$mesa) responder(['erro' => 'Mesa não encontrada.'], 404);

    $st = $pdo->prepare('SELECT saldo FROM jogadores WHERE id = ?');
    $st->execute([$jogadorId]);
    $saldo = (int)$st->fetchColumn();

    // A aposta que chega do navegador não é confiável - ela é validada aqui
    // de novo contra os limites da mesa e o saldo real do banco, mesmo que
    // o campo do formulário já tenha min/max. Assim ninguém aposta mais
    // fichas do que tem só editando o HTML.
    $aposta = (int)($entrada['aposta'] ?? 0);
    if ($aposta < $mesa['aposta_min'] || $aposta > $mesa['aposta_max'])
        responder(['erro' => "A aposta nesta mesa vai de {$mesa['aposta_min']} a {$mesa['aposta_max']}."], 400);
    if ($aposta > $saldo) responder(['erro' => 'Saldo insuficiente. Recomece no seu perfil.'], 400);

    // Distribui 2 cartas pra cada lado, tirando do topo do baralho embaralhado
    $baralho = novo_baralho();
    $m = [
        'mesa_id' => $mesa['id'], 'aposta' => $aposta, 'baralho' => $baralho,
        'jogador' => [array_pop($baralho), array_pop($baralho)],
        'dealer'  => [array_pop($baralho), array_pop($baralho)],
    ];
    $m['baralho'] = $baralho;

    // 21 natural de qualquer lado encerra a mão na hora
    if (eh_21_natural($m['jogador']) || eh_21_natural($m['dealer'])) responder(finalizar($pdo, $jogadorId, $m));
    // Guarda a mão na sessão - é isso que deixa "pedir"/"parar" continuarem
    // de onde essa mão parou, mesmo que o navegador recarregue a página.
    $_SESSION['mao'] = $m;
    responder(estado($m));
}

// As próximas ações (pedir/parar) só fazem sentido se já existe uma mão
// em andamento guardada na sessão.
$m = $_SESSION['mao'] ?? null;
if (!$m) responder(['erro' => 'Nenhuma mão em andamento.'], 400);

if ($acao === 'pedir') {
    $m['jogador'][] = array_pop($m['baralho']);
    if (pontos($m['jogador']) >= 21) {
        if (pontos($m['jogador']) === 21) {   // fez 21: o dealer joga automaticamente
            while (pontos($m['dealer']) < 17) $m['dealer'][] = array_pop($m['baralho']);
        }
        // Passou de 21 (perdeu) ou fez 21 (dealer já jogou acima) - a mão
        // termina aqui, não dá pra pedir mais carta nos dois casos.
        responder(finalizar($pdo, $jogadorId, $m));
    }
    $_SESSION['mao'] = $m;
    responder(estado($m));
}

if ($acao === 'parar') {
    while (pontos($m['dealer']) < 17) $m['dealer'][] = array_pop($m['baralho']); // dealer compra até 17
    responder(finalizar($pdo, $jogadorId, $m));
}

responder(['erro' => 'Ação inválida.'], 400);
