<?php
/*
 * login.php
 * Tela de login. Busca o jogador pelo e-mail e confere a senha com
 * password_verify (comparando com o hash salvo, nunca com texto puro).
 * Se bater, guarda o id e o nome na sessão — é isso que o resto do site usa
 * pra saber "quem está jogando agora".
 */
require 'config.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare('SELECT * FROM jogadores WHERE email = ?');
    $st->execute([trim($_POST['email'] ?? '')]);
    $j = $st->fetch();
    if ($j && password_verify($_POST['senha'] ?? '', $j['senha_hash'])) {
        $_SESSION['jogador_id'] = $j['id'];
        $_SESSION['jogador_nome'] = $j['nome'];
        header('Location: mesas.php');
        exit;
    }
    // Mensagem genérica de propósito: não dá pra saber se foi o e-mail ou a
    // senha que errou, assim ninguém descobre se um e-mail está cadastrado.
    $erro = 'E-mail ou senha incorretos.';
}
$titulo = 'Entrar'; require 'partials/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
  <h2>Entrar</h2>
  <?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3"><label class="form-label">E-mail</label><input name="email" type="email" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Senha</label><input name="senha" type="password" class="form-control" required></div>
    <button class="btn btn-warning w-100">Entrar</button>
  </form>
  <p class="mt-3">Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</div></div>
<?php require 'partials/footer.php'; ?>
