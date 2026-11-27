<?php
// index.php — Home do site. Página pública, sem lógica própria: só mostra
// a chamada pro jogo e três cartões explicando a ideia. O botão "Jogar agora"
// já manda direto pra lista de mesas se o jogador já estiver logado.
require 'config.php';
$titulo = 'Home — Mesa 21';
require 'partials/header.php';
?>
<div class="p-5 mb-4 bg-black rounded-3 text-center">
  <h1 class="display-5 fw-bold">Chegue o mais perto de 21</h1>
  <p class="lead">Jogue 21 contra o dealer, aposte suas fichas e suba no ranking. Todo jogador começa com 1000 fichas.</p>
  <a href="<?= !empty($_SESSION['jogador_id']) ? 'mesas.php' : 'cadastro.php' ?>" class="btn btn-warning btn-lg">Jogar agora</a>
</div>
<div class="row g-4">
  <div class="col-md-4"><div class="card p-3 h-100"><h5><i class="bi bi-suit-spade-fill text-warning"></i> Regras simples</h5><p>Ás vale 1 ou 11, figuras valem 10. Passou de 21, perdeu. O dealer compra até 17.</p></div></div>
  <div class="col-md-4"><div class="card p-3 h-100"><h5><i class="bi bi-dice-5-fill text-warning"></i> Várias mesas</h5><p>Cada mesa tem aposta mínima e máxima. Crie a sua!</p></div></div>
  <div class="col-md-4"><div class="card p-3 h-100"><h5><i class="bi bi-trophy-fill text-warning"></i> Ranking</h5><p>Seu saldo de fichas e seu histórico ficam salvos no banco.</p></div></div>
</div>
<?php require 'partials/footer.php'; ?>
