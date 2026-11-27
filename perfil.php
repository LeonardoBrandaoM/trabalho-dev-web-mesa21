<?php
/*
 * perfil.php
 * Página da conta do jogador. Mostra o saldo, deixa editar nome/senha,
 * reiniciar o saldo e mostra as últimas 20 mãos jogadas (com botão de
 * excluir cada uma). É o "Read" e o "Update" de jogadores no CRUD, e
 * mostra também o "Read" do histórico de partidas.
 */
require 'config.php';
exigir_login();
$id = $_SESSION['jogador_id'];
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['recarregar'])) {
        // UPDATE: recomeçar com 1000 fichas - útil se o jogador zerar o saldo
        $pdo->prepare('UPDATE jogadores SET saldo = 1000 WHERE id = ?')->execute([$id]);
        $msg = 'Saldo reiniciado para 1000 fichas.';
    } elseif (trim($_POST['nome'] ?? '') !== '') {
        // UPDATE: nome sempre atualiza; senha só muda se o campo vier preenchido
        $pdo->prepare('UPDATE jogadores SET nome = ? WHERE id = ?')->execute([trim($_POST['nome']), $id]);
        if (!empty($_POST['senha'])) {
            $pdo->prepare('UPDATE jogadores SET senha_hash = ? WHERE id = ?')
                ->execute([password_hash($_POST['senha'], PASSWORD_DEFAULT), $id]);
        }
        // Atualiza a sessão também, senão o nome no menu ficaria desatualizado
        $_SESSION['jogador_nome'] = trim($_POST['nome']);
        $msg = 'Perfil atualizado!';
    }
}
// Busca os dados atuais do jogador pra mostrar na tela
$st = $pdo->prepare('SELECT * FROM jogadores WHERE id = ?');
$st->execute([$id]);
$jogador = $st->fetch();

// Últimas 20 mãos do jogador, com o nome da mesa (por isso o JOIN)
$st = $pdo->prepare('SELECT p.*, m.nome AS mesa FROM partidas p JOIN mesas m ON m.id = p.mesa_id
                     WHERE p.jogador_id = ? ORDER BY p.jogada_em DESC, p.id DESC LIMIT 20');
$st->execute([$id]);
$partidas = $st->fetchAll();

$titulo = 'Meu perfil'; require 'partials/header.php';
?>
<h2>Meu perfil</h2>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<div class="row g-4">
  <div class="col-md-5">
    <div class="card p-3 mb-3 text-center"><span class="text-secondary">Saldo</span><span class="display-6 fw-bold"><i class="bi bi-coin text-warning"></i> <?= $jogador['saldo'] ?></span>
      <form method="post" class="mt-2" onsubmit="return confirm('Reiniciar seu saldo para 1000 fichas?');">
        <button name="recarregar" value="1" class="btn btn-sm btn-outline-warning">Recomeçar com 1000 fichas</button>
      </form>
    </div>
    <form method="post" class="card p-3">
      <div class="mb-3"><label class="form-label">Nome</label><input name="nome" class="form-control" value="<?= e($jogador['nome']) ?>" required></div>
      <div class="mb-3"><label class="form-label">E-mail</label><input class="form-control" value="<?= e($jogador['email']) ?>" disabled></div>
      <div class="mb-3"><label class="form-label">Nova senha (opcional)</label><input name="senha" type="password" class="form-control" minlength="6"></div>
      <button class="btn btn-warning">Salvar alterações</button>
    </form>
    <form method="post" action="excluir_conta.php" class="mt-3" onsubmit="return confirm('Excluir sua conta e todo o histórico? Isso não pode ser desfeito.');">
      <button class="btn btn-outline-danger w-100">Excluir minha conta</button>
    </form>
  </div>
  <div class="col-md-7">
    <h5>Minhas últimas mãos</h5>
    <table class="table table-dark table-striped">
      <thead><tr><th>Data</th><th>Mesa</th><th>Aposta</th><th>Placar</th><th>Resultado</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($partidas as $p): ?>
        <tr>
          <td><?= date('d/m H:i', strtotime($p['jogada_em'])) ?></td>
          <td><?= e($p['mesa']) ?></td>
          <td><?= $p['aposta'] ?></td>
          <td><?= $p['pontos_jogador'] ?> × <?= $p['pontos_dealer'] ?></td>
          <td class="<?= $p['variacao'] > 0 ? 'text-success' : ($p['variacao'] < 0 ? 'text-danger' : '') ?>"><?= e($p['resultado']) ?> (<?= $p['variacao'] > 0 ? '+' : '' ?><?= $p['variacao'] ?>)</td>
          <td><form method="post" action="partida_excluir.php" onsubmit="return confirm('Excluir esta mão do histórico?');">
              <input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-danger">Excluir</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$partidas): ?><tr><td colspan="6">Nenhuma mão ainda. <a href="mesas.php">Escolha uma mesa!</a></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require 'partials/footer.php'; ?>
