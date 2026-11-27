<?php
// partida_excluir.php — apaga uma mão do histórico, chamado pelo botão
// "Excluir" de cada linha da tabela em perfil.php.
require 'config.php';
exigir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // DELETE — o "AND jogador_id = ?" é o que garante que ninguém apaga a
    // mão de outro jogador só trocando o id no formulário
    $pdo->prepare('DELETE FROM partidas WHERE id = ? AND jogador_id = ?')
        ->execute([(int)($_POST['id'] ?? 0), $_SESSION['jogador_id']]);
}
header('Location: perfil.php');
