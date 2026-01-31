<?php
// Configurações do Sistema - ARQUIVO DE EXEMPLO
// Copie este arquivo para config.php e configure conforme seu ambiente

// Configurações do Banco de Dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_imobiliario');
define('DB_USER', 'root');
define('DB_PASS', ''); // Insira sua senha do MySQL aqui
define('DB_CHARSET', 'utf8mb4');

// Configurações do Sistema
define('SITE_URL', 'http://localhost/cada_clientes_imob'); // Altere conforme seu ambiente
define('SITE_NAME', 'Sistema Imobiliário');

// Configurações de Sessão
define('SESSION_TIMEOUT', 7200); // 2 horas em segundos

// Configurações de Upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Iniciar sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir classe Database
require_once __DIR__ . '/database.php';
