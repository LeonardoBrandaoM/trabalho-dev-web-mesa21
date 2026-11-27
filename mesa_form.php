<?php
/*
 * mesa_form.php
 * Um formulário só pra criar E editar mesa - se vier um "id" (por GET, ao
 * abrir, ou por POST, ao salvar), é edição; se não vier, é mesa nova. Essa
 * é a página de Create/Update de mesas no CRUD.
 */
require 'config.php';
exigir_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
// Valores padrão pra "mesa nova"; se for edição, são sobrescritos pela busca abaixo
$m = ['nome' => '', 'aposta_min' => 10, 'aposta_max' => 100, 'cor_feltro' => '#1b6b3a'];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM mesas WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch() ?: $m;
}
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $min  = (int)($_POST['aposta_min'] ?? 0);
    $max  = (int)($_POST['aposta_max'] ?? 0);
    // Se o valor da cor não for um hex válido, cai no verde padrão - evita
    // salvar lixo no banco vindo de alguém mexendo no HTML
    $cor  = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['cor_feltro'] ?? '') ? $_POST['cor_feltro'] : '#1b6b3a';
    if ($nome === '' || $min < 1 || $max < $min) {
        $erro = 'Informe um nome e apostas válidas (mínima ≥ 1 e máxima ≥ mínima).';
        $m = ['nome' => $nome, 'aposta_min' => $min, 'aposta_max' => $max, 'cor_feltro' => $cor];
    } elseif ($id) {
        // UPDATE - já existia, então atualiza a linha
        $pdo->prepare('UPDATE mesas SET nome = ?, aposta_min = ?, aposta_max = ?, cor_feltro = ? WHERE id = ?')
            ->execute([$nome, $min, $max, $cor, $id]);
        header('Location: mesas.php'); exit;
    } else {
        // CREATE - não tinha id, então é mesa nova
        $pdo->prepare('INSERT INTO mesas (nome, aposta_min, aposta_max, cor_feltro) VALUES (?, ?, ?, ?)')
            ->execute([$nome, $min, $max, $cor]);
        header('Location: mesas.php'); exit;
    }
}
$titulo = $id ? 'Editar mesa' : 'Nova mesa'; require 'partials/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6">
  <h2><?= $id ? 'Editar' : 'Nova' ?> mesa</h2>
  <?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="card p-3" id="form-mesa">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="mb-3"><label class="form-label">Nome</label><input name="nome" class="form-control" required value="<?= e($m['nome']) ?>"></div>
    <div class="row">
      <div class="col-6 mb-3"><label class="form-label">Aposta mínima</label><input name="aposta_min" type="number" min="1" class="form-control" value="<?= e($m['aposta_min']) ?>"></div>
      <div class="col-6 mb-3"><label class="form-label">Aposta máxima</label><input name="aposta_max" type="number" min="1" class="form-control" value="<?= e($m['aposta_max']) ?>"></div>
    </div>
    <div class="mb-3"><label class="form-label">Cor do feltro</label><input name="cor_feltro" type="color" class="form-control form-control-color" value="<?= e($m['cor_feltro']) ?>"></div>
    <button class="btn btn-warning">Salvar</button>
  </form>
</div></div>
<script>
// Validação em JavaScript: máxima não pode ser menor que a mínima
document.getElementById('form-mesa').addEventListener('submit', function (ev) {
  const min = Number(this.aposta_min.value), max = Number(this.aposta_max.value);
  if (max < min) { ev.preventDefault(); alert('A aposta máxima deve ser maior ou igual à mínima.'); }
});
</script>
<?php require 'partials/footer.php'; ?>
