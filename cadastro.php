<?php
/*
 * cadastro.php
 * Tela de criação de conta - o "Create" de jogadores no CRUD. Valida os
 * dados no servidor (nunca confiar só na validação do navegador), confere
 * se o e-mail já existe e, se tudo certo, insere o jogador e já loga ele.
 */
require 'config.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 6) {
        $erro = 'Preencha nome, um e-mail válido e senha com pelo menos 6 caracteres.';
    } else {
        // Email é UNIQUE no banco, mas checar antes dá uma mensagem melhor
        // do que deixar estourar um erro de chave duplicada.
        $st = $pdo->prepare('SELECT id FROM jogadores WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            // CREATE - grava a senha com hash (nunca em texto puro) e já
            // deixa o jogador logado, sem precisar passar pelo login de novo.
            $st = $pdo->prepare('INSERT INTO jogadores (nome, email, senha_hash) VALUES (?, ?, ?)');
            $st->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
            $_SESSION['jogador_id'] = $pdo->lastInsertId();
            $_SESSION['jogador_nome'] = $nome;
            header('Location: mesas.php');
            exit;
        }
    }
}
$titulo = 'Cadastro'; require 'partials/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
  <h2>Criar conta</h2>
  <?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" id="form-cadastro" novalidate>
    <div class="mb-3"><label class="form-label">Nome</label><input name="nome" class="form-control" required value="<?= e($_POST['nome'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label">E-mail</label><input name="email" type="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label">Senha</label><input name="senha" type="password" class="form-control" minlength="6" required></div>
    <button class="btn btn-warning w-100">Cadastrar</button>
  </form>
  <p class="mt-3">Já tem conta? <a href="login.php">Entrar</a></p>
</div></div>
<script>
// Validação no navegador (JavaScript) antes de enviar
document.getElementById('form-cadastro').addEventListener('submit', function (ev) {
  if (!this.checkValidity()) { ev.preventDefault(); this.classList.add('was-validated'); }
});
</script>
<?php require 'partials/footer.php'; ?>
