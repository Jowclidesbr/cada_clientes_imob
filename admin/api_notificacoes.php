<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$usuario_id = $_SESSION['usuario_id'];

// Marcar notificação como lida
if (isset($_GET['marcar_lida'])) {
    $notif_id = (int)$_GET['marcar_lida'];
    $stmt = $db->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$notif_id, $usuario_id]);
    echo json_encode(['success' => true]);
    exit;
}

// Marcar todas como lidas
if (isset($_GET['marcar_todas_lidas'])) {
    $stmt = $db->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE usuario_id = ? AND lida = 0");
    $stmt->execute([$usuario_id]);
    echo json_encode(['success' => true]);
    exit;
}

// Buscar notificações
$stmt = $db->prepare("
    SELECT id, titulo, mensagem, tipo, icone, link, lida, data_criacao
    FROM notificacoes
    WHERE usuario_id = ?
    ORDER BY data_criacao DESC
    LIMIT 10
");
$stmt->execute([$usuario_id]);
$notificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Formatar tempo relativo
function tempoRelativo($datetime) {
    $agora = new DateTime();
    $data = new DateTime($datetime);
    $diff = $agora->diff($data);
    
    if ($diff->d > 7) {
        return $data->format('d/m/Y');
    } elseif ($diff->d > 0) {
        return $diff->d == 1 ? 'Ontem' : $diff->d . ' dias atrás';
    } elseif ($diff->h > 0) {
        return $diff->h == 1 ? '1 hora atrás' : $diff->h . ' horas atrás';
    } elseif ($diff->i > 0) {
        return $diff->i == 1 ? '1 minuto atrás' : $diff->i . ' minutos atrás';
    } else {
        return 'Agora';
    }
}

// Adicionar tempo relativo
foreach ($notificacoes as &$notif) {
    $notif['tempo'] = tempoRelativo($notif['data_criacao']);
    $notif['lida'] = (bool)$notif['lida'];
}

echo json_encode([
    'notificacoes' => $notificacoes,
    'total' => count($notificacoes)
]);
