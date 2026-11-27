<?php
/*
 * jogar.php
 * Monta a mesa de jogo (HTML) só com a "casca": os divs onde as cartas vão
 * entrar, o painel de aposta e o painel de ações. Quem mexe de verdade no
 * jogo é o js/jogo.js, conversando com api/jogo.php - esta página não tem
 * nenhuma regra do 21, só prepara a tela e repassa o id da mesa pro JS.
 */
require 'config.php';
exigir_login();
$st = $pdo->prepare('SELECT * FROM mesas WHERE id = ?');
$st->execute([(int)($_GET['mesa'] ?? 0)]);
$mesa = $st->fetch();
if (!$mesa) { header('Location: mesas.php'); exit; } // mesa inexistente ou id inválido na URL
$st = $pdo->prepare('SELECT saldo FROM jogadores WHERE id = ?');
$st->execute([$_SESSION['jogador_id']]);
$saldo = $st->fetchColumn();
$titulo = 'Jogar - ' . $mesa['nome']; require 'partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="d-flex align-items-center gap-3">
    <a href="index.php" class="btn btn-outline-light btn-sm">← Início</a>
    <h2 class="m-0"><?= e($mesa['nome']) ?></h2>
  </div>
  <span class="fs-5">Saldo: <i class="bi bi-coin text-warning"></i> <strong id="saldo"><?= $saldo ?></strong></span>
</div>
<div class="feltro" style="background: <?= e($mesa['cor_feltro']) ?>">
  <h5>Dealer <span id="pontos-dealer" class="badge bg-dark"></span></h5>
  <div id="mao-dealer" class="mao mb-4"></div>
  <h5>Você <span id="pontos-jogador" class="badge bg-dark"></span></h5>
  <div id="mao-jogador" class="mao mb-4"></div>
  <div id="mensagem" class="fs-4 fw-bold mb-3"></div>

  <div id="painel-aposta" class="d-flex gap-2 align-items-center">
    <label>Aposta (<?= $mesa['aposta_min'] ?>–<?= $mesa['aposta_max'] ?>):</label>
    <input id="aposta" type="number" class="form-control w-auto" min="<?= $mesa['aposta_min'] ?>" max="<?= $mesa['aposta_max'] ?>" value="<?= $mesa['aposta_min'] ?>">
    <button id="btn-distribuir" class="btn btn-warning">Distribuir cartas</button>
  </div>
  <div id="painel-jogada" class="d-none gap-2">
    <button id="btn-pedir" class="btn btn-light">Pedir carta</button>
    <button id="btn-parar" class="btn btn-outline-light">Parar</button>
  </div>
</div>
<!-- MESA_ID é a única informação que o PHP precisa "entregar" pro JavaScript;
     o resto (cartas, pontos, saldo) o próprio jogo.js vai buscando via fetch -->
<script>const MESA_ID = <?= (int)$mesa['id'] ?>;</script>
<script src="js/jogo.js"></script>
<?php require 'partials/footer.php'; ?>
