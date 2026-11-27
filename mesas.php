<?php
/*
 * mesas.php
 * Lista todas as mesas cadastradas - página pública (quem não logou também
 * vê as mesas, só não consegue jogar). Quem está logado ganha botões de
 * jogar, editar e excluir em cada card.
 */
require 'config.php';
// READ
$mesas = $pdo->query('SELECT * FROM mesas ORDER BY aposta_min')->fetchAll();
$logado = !empty($_SESSION['jogador_id']);
$titulo = 'Mesas'; require 'partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2><i class="bi bi-dice-5-fill text-warning"></i> Mesas</h2>
  <?php if ($logado): ?><a href="mesa_form.php" class="btn btn-warning">+ Nova mesa</a><?php endif; ?>
</div>
<?php // mesa_excluir.php manda de volta pra cá com ?erro=1 quando a exclusão esbarra na FK RESTRICT ?>
<?php if (isset($_GET['erro'])): ?><div class="alert alert-danger">Não é possível excluir uma mesa que já tem mãos no histórico.</div><?php endif; ?>
<div class="row g-3">
<?php foreach ($mesas as $m): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body" style="border-top: 8px solid <?= e($m['cor_feltro']) ?>">
        <h5><?= e($m['nome']) ?></h5>
        <p class="mb-3">Aposta: <i class="bi bi-coin text-warning"></i> <?= $m['aposta_min'] ?> a <?= $m['aposta_max'] ?></p>
        <?php if ($logado): ?>
          <a href="jogar.php?mesa=<?= $m['id'] ?>" class="btn btn-warning btn-sm">Sentar e jogar</a>
          <a href="mesa_form.php?id=<?= $m['id'] ?>" class="btn btn-outline-light btn-sm">Editar</a>
          <form method="post" action="mesa_excluir.php" class="d-inline" onsubmit="return confirm('Excluir <?= e($m['nome']) ?>?');">
            <input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-outline-danger btn-sm">Excluir</button>
          </form>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-warning btn-sm">Entre para jogar</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require 'partials/footer.php'; ?>
