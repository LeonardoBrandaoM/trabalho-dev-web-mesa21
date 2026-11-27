<?php
/*
 * partials/header.php
 * Topo que todas as páginas incluem: o <head>, o Bootstrap e a navbar.
 * Fica num arquivo separado pra não repetir essa parte em cada página e pra
 * trocar o menu de lugar único quando precisar. A página que incluir este
 * arquivo precisa fechar o <main> e o <html> depois, usando o footer.php.
 */
$logado = !empty($_SESSION['jogador_id']); // decide o que mostrar no menu
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ?? 'Mesa 21') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons: pacote de ícones aberto, combina com o Bootstrap que já usamos no site -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="css/estilo.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-black mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">♠ Mesa 21</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="sobre.php">Quem somos</a></li>
        <li class="nav-item"><a class="nav-link" href="mesas.php">Mesas</a></li>
        <li class="nav-item"><a class="nav-link" href="ranking.php">Ranking</a></li>
      </ul>
      <ul class="navbar-nav">
        <?php if ($logado): ?>
          <li class="nav-item"><a class="nav-link" href="perfil.php">Olá, <?= e($_SESSION['jogador_nome']) ?></a></li>
          <li class="nav-item"><a class="nav-link" href="logout.php">Sair</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Entrar</a></li>
          <li class="nav-item"><a class="btn btn-warning btn-sm ms-2" href="cadastro.php">Cadastrar</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container">
