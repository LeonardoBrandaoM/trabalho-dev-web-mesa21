<?php
// mesa_excluir.php - apaga uma mesa, chamado pelo botão "Excluir" de mesas.php.
require 'config.php';
exigir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // DELETE
        $pdo->prepare('DELETE FROM mesas WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    } catch (PDOException $e) {
        // A chave estrangeira (ON DELETE RESTRICT) impede apagar mesa com mãos
        // no histórico - em vez de deixar quebrar com erro feio, capturamos e
        // mandamos de volta com um aviso amigável
        header('Location: mesas.php?erro=1'); exit;
    }
}
header('Location: mesas.php');
