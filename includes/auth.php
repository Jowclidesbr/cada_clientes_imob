<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar se está logado
verificar_login();

// Verificar timeout de sessão
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
    session_destroy();
    redirecionar('login.php?erro=timeout');
}

// Atualizar tempo de login
$_SESSION['login_time'] = time();
