<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

header('Content-Type: application/json');

// Conexão com banco
$db = Database::getInstance()->getConnection();

try {
    $hoje = date('Y-m-d');
    
    $stmt = $db->prepare("
        SELECT a.*, 
               u.nome as corretor_nome,
               c.nome as cliente_nome_bd
        FROM agendamentos a
        JOIN usuarios u ON a.usuario_id = u.id
        LEFT JOIN clientes c ON a.cliente_id = c.id
        WHERE DATE(a.data_hora) = ?
        AND a.status IN ('agendado', 'confirmado')
        ORDER BY a.data_hora ASC
        LIMIT 5
    ");
    $stmt->execute([$hoje]);
    $agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $resultado = [
        'total' => count($agendamentos),
        'agendamentos' => []
    ];
    
    foreach ($agendamentos as $ag) {
        $resultado['agendamentos'][] = [
            'id' => $ag['id'],
            'horario' => date('H:i', strtotime($ag['data_hora'])),
            'titulo' => $ag['titulo'],
            'status' => $ag['status'],
            'cliente' => $ag['cliente_nome'] ?: $ag['cliente_nome_bd'] ?: 'Não informado'
        ];
    }
    
    echo json_encode($resultado);
    
} catch (Exception $e) {
    echo json_encode(['total' => 0, 'agendamentos' => [], 'error' => $e->getMessage()]);
}
