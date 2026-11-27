<?php
// excluir_conta.php — não tem tela própria, é chamado pelo botão "Excluir
// minha conta" do perfil.php (via POST, pra não excluir sem querer com um
// link clicado por engano). Apaga o jogador e derruba a sessão.
require 'config.php';
exigir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // DELETE (as partidas somem junto por causa do ON DELETE CASCADE)
    $pdo->prepare('DELETE FROM jogadores WHERE id = ?')->execute([$_SESSION['jogador_id']]);
    session_destroy();
}
header('Location: index.php');
