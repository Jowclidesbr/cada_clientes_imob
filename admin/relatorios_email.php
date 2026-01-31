<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $email_destino = $_GET['enviar_email'] ?? '';
    
    if (empty($email_destino) || !filter_var($email_destino, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('E-mail de destino inválido');
    }
    
    $tipo_relatorio = $_GET['tipo'] ?? 'dashboard';
    $periodo = $_GET['periodo'] ?? 'mes_atual';
    $data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
    $data_fim = $_GET['data_fim'] ?? date('Y-m-t');
    
    // Calcular período
    switch($periodo) {
        case 'hoje':
            $data_inicio = $data_fim = date('Y-m-d');
            $periodo_texto = 'Hoje';
            break;
        case 'semana':
            $data_inicio = date('Y-m-d', strtotime('-7 days'));
            $data_fim = date('Y-m-d');
            $periodo_texto = 'Últimos 7 dias';
            break;
        case 'mes_atual':
            $data_inicio = date('Y-m-01');
            $data_fim = date('Y-m-t');
            $periodo_texto = 'Mês Atual';
            break;
        case 'mes_anterior':
            $data_inicio = date('Y-m-01', strtotime('first day of last month'));
            $data_fim = date('Y-m-t', strtotime('last day of last month'));
            $periodo_texto = 'Mês Anterior';
            break;
        case 'ano_atual':
            $data_inicio = date('Y-01-01');
            $data_fim = date('Y-12-31');
            $periodo_texto = 'Ano Atual';
            break;
        case 'personalizado':
            $periodo_texto = formatar_data($data_inicio) . ' a ' . formatar_data($data_fim);
            break;
        default:
            $periodo_texto = 'Período personalizado';
    }
    
    $tipo_titulo = [
        'dashboard' => 'Dashboard Geral',
        'financeiro' => 'Relatório Financeiro',
        'alugueis' => 'Relatório de Aluguéis',
        'vendas' => 'Relatório de Vendas',
        'performance' => 'Relatório de Performance'
    ];
    
    $titulo = $tipo_titulo[$tipo_relatorio] ?? 'Relatório';
    
    // Buscar dados resumidos para o e-mail
    $db = Database::getInstance()->getConnection();
    
    $stats_query = "SELECT 
        (SELECT COALESCE(SUM(valor), 0) FROM transacoes_financeiras 
         WHERE tipo = 'receita' AND data_transacao BETWEEN ? AND ?) as receitas_periodo,
        (SELECT COALESCE(SUM(valor), 0) FROM transacoes_financeiras 
         WHERE tipo = 'despesa' AND data_transacao BETWEEN ? AND ?) as despesas_periodo,
        (SELECT COUNT(*) FROM contratos_aluguel WHERE status = 'ativo') as alugueis_ativos,
        (SELECT COUNT(*) FROM contratos_venda WHERE status IN ('em_andamento', 'escritura')) as vendas_andamento";
    
    $stmt = $db->prepare($stats_query);
    $stmt->execute([$data_inicio, $data_fim, $data_inicio, $data_fim]);
    $stats = $stmt->fetch();
    
    $saldo_periodo = $stats['receitas_periodo'] - $stats['despesas_periodo'];
    
    // Montar HTML do e-mail
    $html_email = "
    <html>
    <head>
        <style>
            body {
                font-family: 'Arial', sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
                margin: 0;
                padding: 0;
            }
            .container {
                max-width: 600px;
                margin: 20px auto;
                background: white;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                color: white;
                padding: 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .header p {
                margin: 10px 0 0;
                opacity: 0.9;
            }
            .content {
                padding: 30px;
            }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
                margin: 20px 0;
            }
            .stat-card {
                background: #f9fafb;
                padding: 20px;
                border-radius: 8px;
                border-left: 4px solid;
            }
            .stat-card.positive {
                border-color: #10b981;
            }
            .stat-card.negative {
                border-color: #ef4444;
            }
            .stat-card.neutral {
                border-color: #3b82f6;
            }
            .stat-label {
                font-size: 12px;
                color: #6b7280;
                text-transform: uppercase;
                margin-bottom: 5px;
            }
            .stat-value {
                font-size: 24px;
                font-weight: bold;
                color: #1f2937;
            }
            .info-box {
                background: #dbeafe;
                border-left: 4px solid #3b82f6;
                padding: 15px;
                margin: 20px 0;
                border-radius: 4px;
            }
            .footer {
                background: #f9fafb;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #6b7280;
                border-top: 1px solid #e5e7eb;
            }
            .button {
                display: inline-block;
                padding: 12px 24px;
                background: #2563eb;
                color: white;
                text-decoration: none;
                border-radius: 6px;
                margin: 20px 0;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📊 " . htmlspecialchars($titulo) . "</h1>
                <p>Período: " . htmlspecialchars($periodo_texto) . "</p>
                <p style='font-size: 12px;'>Gerado em " . date('d/m/Y H:i') . "</p>
            </div>
            
            <div class='content'>
                <h2 style='color: #1f2937; margin-top: 0;'>Resumo Executivo</h2>
                
                <div class='stats-grid'>
                    <div class='stat-card positive'>
                        <div class='stat-label'>Receitas</div>
                        <div class='stat-value'>R$ " . number_format($stats['receitas_periodo'], 2, ',', '.') . "</div>
                    </div>
                    
                    <div class='stat-card negative'>
                        <div class='stat-label'>Despesas</div>
                        <div class='stat-value'>R$ " . number_format($stats['despesas_periodo'], 2, ',', '.') . "</div>
                    </div>
                    
                    <div class='stat-card " . ($saldo_periodo >= 0 ? 'positive' : 'negative') . "'>
                        <div class='stat-label'>Saldo</div>
                        <div class='stat-value'>R$ " . number_format($saldo_periodo, 2, ',', '.') . "</div>
                    </div>
                    
                    <div class='stat-card neutral'>
                        <div class='stat-label'>Aluguéis Ativos</div>
                        <div class='stat-value'>" . $stats['alugueis_ativos'] . "</div>
                    </div>
                </div>
                
                <div class='info-box'>
                    <strong>ℹ️ Informação:</strong> Este é um resumo executivo do relatório completo. 
                    Para visualizar todos os gráficos e análises detalhadas, acesse o sistema.
                </div>
                
                <div style='text-align: center;'>
                    <a href='" . SITE_URL . "/admin/relatorios.php?tipo=" . $tipo_relatorio . "&periodo=" . $periodo . "' class='button'>
                        Acessar Relatório Completo
                    </a>
                </div>
                
                <p style='margin-top: 30px; color: #6b7280; font-size: 14px;'>
                    Este relatório foi gerado automaticamente pelo sistema de gestão imobiliária.
                    Os dados apresentados refletem as informações disponíveis no momento da geração.
                </p>
            </div>
            
            <div class='footer'>
                <p><strong>" . SITE_NAME . "</strong></p>
                <p>Este é um e-mail automático. Por favor, não responda.</p>
            </div>
        </div>
    </body>
    </html>";
    
    // Enviar e-mail
    $assunto = $titulo . " - " . $periodo_texto;
    
    if (enviar_email($email_destino, $assunto, $html_email)) {
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Relatório enviado com sucesso!'
        ]);
    } else {
        throw new Exception('Falha ao enviar e-mail. Verifique as configurações de e-mail no sistema.');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'erro' => $e->getMessage()
    ]);
}
