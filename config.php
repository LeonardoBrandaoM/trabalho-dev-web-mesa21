<?php
/*
 * config.php
 * Todo arquivo do site começa com um require deste aqui. Ele abre a conexão
 * com o banco, inicia a sessão do jogador e guarda duas funçõezinhas que
 * usamos o tempo todo: escapar texto na tela (e) e barrar quem não logou
 * (exigir_login). Separar isso num arquivo só evita copiar e colar a mesma
 * configuração em todo lugar.
 */

// ===== Ajuste com os dados do painel do InfinityFree (MySQL Databases) =====
$DB_HOST = 'localhost';          // InfinityFree: algo como sql123.infinityfree.com
$DB_NAME = 'mesa21';             // InfinityFree: if0_12345678_mesa21
$DB_USER = 'root';               // InfinityFree: if0_12345678
$DB_PASS = '';                   // InfinityFree: a senha da conta de hospedagem

// Abre a conexão com o banco via PDO. Erro de exceção liga, assim qualquer
// query que der errado joga uma exception em vez de só retornar false sem avisar.
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Erro ao conectar no banco: ' . $e->getMessage());
}

// A sessão guarda o jogador_id depois do login, então precisa estar ativa
// em toda página, mesmo nas públicas (pra saber se tem alguém logado ou não).
session_start();

// Função pra nunca esquecer de escapar o que vem do banco antes de jogar no HTML.
// Sem isso um nome de jogador com "<script>" dentro viraria um ataque de XSS.
function e($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); }

// Chamada no topo de toda página que só pode ser vista logado (jogar, perfil,
// criar mesa, exclusões). Se não tiver jogador_id na sessão, manda pro login
// e para a execução ali mesmo, sem continuar montando a página.
function exigir_login() {
    if (empty($_SESSION['jogador_id'])) {
        header('Location: login.php');
        exit;
    }
}
