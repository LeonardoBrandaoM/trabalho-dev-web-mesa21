<?php
// sobre.php — "Quem somos". Página pública e estática, sem consulta ao
// banco: só apresenta a dupla e o contexto da disciplina.
require 'config.php';
$titulo = 'Quem somos';
require 'partials/header.php';
?>
<h2>Quem somos</h2>
<p>Somos estudantes de Ciência da Computação da UFF (Rio das Ostras). O Mesa 21 foi criado para a disciplina de Desenvolvimento Web: um jogo de cartas 21 com contas, mesas configuráveis e ranking.</p>
<div class="row g-4">
  <div class="col-md-6"><div class="card p-3"><h5>Leonardo Apicelo</h5><p>Banco de dados, PHP e hospedagem.</p></div></div>
  <div class="col-md-6"><div class="card p-3"><h5>Leonardo Brandão</h5><p>Interface do jogo em JavaScript e layout.</p></div></div>
</div>
<?php require 'partials/footer.php'; ?>
