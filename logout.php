<?php
session_start();

// Destruir sessão
session_unset();
session_destroy();

// Redirecionar para login
header('Location: login.php?mensagem=logout');
exit();
