<?php
// logout.php — não tem tela própria, só derruba a sessão e manda pra Home.
require 'config.php';
session_destroy();
header('Location: index.php');
