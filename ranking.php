<?php
/*
 * ranking.php
 * Página pública com o ranking por saldo de fichas. A consulta usa LEFT
 * JOIN pra não sumir com jogador que ainda não jogou nenhuma mão, e agrega
 * (COUNT/SUM) pra calcular quantas mãos cada um jogou e quantas venceu.
 * Também tem uma busca por nome, opcional.
 */
require 'config.php';
$busca = trim($_GET['busca'] ?? '');
// READ com JOIN + agregação: saldo e estatísticas de cada jogador
$sql = "SELECT j.nome, j.saldo,
               COUNT(p.id) AS maos,
               SUM(p.variacao > 0) AS vitorias
        FROM jogadores j
        LEFT JOIN partidas p ON p.jogador_id = j.id";
$params = [];
// Busca opcional por nome. Monta o WHERE só quando precisa, mas o valor
// continua indo como parâmetro do prepare - nunca concatenado na SQL.
if ($busca !== '') { $sql .= ' WHERE j.nome LIKE ?'; $params[] = "%$busca%"; }
$sql .= ' GROUP BY j.id, j.nome, j.saldo ORDER BY j.saldo DESC LIMIT 50';
$st = $pdo->prepare($sql);
$st->execute($params);
$linhas = $st->fetchAll();
$titulo = 'Ranking'; require 'partials/header.php';
?>
<h2><i class="bi bi-trophy-fill text-warning"></i> Ranking de fichas</h2>
<form class="row g-2 mb-3" method="get">
  <div class="col-auto"><input name="busca" class="form-control" placeholder="Buscar jogador" value="<?= e($busca) ?>"></div>
  <div class="col-auto"><button class="btn btn-warning">Buscar</button></div>
</form>
<table class="table table-dark table-hover">
  <thead><tr><th>#</th><th>Jogador</th><th>Saldo</th><th>Mãos jogadas</th><th>Vitórias</th><th>Aproveitamento</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $i => $l): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($l['nome']) ?></td><td><i class="bi bi-coin text-warning"></i> <?= $l['saldo'] ?></td><td><?= $l['maos'] ?></td>
        <td><?= (int)$l['vitorias'] ?></td><td><?= $l['maos'] ? round($l['vitorias'] / $l['maos'] * 100) . '%' : '-' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$linhas): ?><tr><td colspan="6">Nenhum jogador encontrado.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require 'partials/footer.php'; ?>
