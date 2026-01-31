<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

try {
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
        default:
            $periodo_texto = formatar_data($data_inicio) . ' a ' . formatar_data($data_fim);
    }
    
    $tipo_titulo = [
        'dashboard' => 'Dashboard Geral',
        'financeiro' => 'Relatório Financeiro',
        'alugueis' => 'Relatório de Aluguéis',
        'vendas' => 'Relatório de Vendas',
        'performance' => 'Relatório de Performance'
    ];
    
    $titulo = $tipo_titulo[$tipo_relatorio] ?? 'Relatório';
    $filename = str_replace(' ', '_', $titulo) . '_' . date('Y-m-d_His') . '.html';
    
    // Buscar dados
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
    
    // Gerar HTML para PDF
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title><?php echo htmlspecialchars($titulo); ?></title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                padding: 20px;
                background: white;
            }
            .header {
                background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                color: white;
                padding: 30px;
                margin-bottom: 30px;
                border-radius: 8px;
            }
            .header h1 { font-size: 28px; margin-bottom: 10px; }
            .header p { opacity: 0.9; font-size: 14px; }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
                margin: 30px 0;
            }
            .stat-card {
                background: #f9fafb;
                padding: 20px;
                border-radius: 8px;
                border-left: 4px solid;
            }
            .stat-card.positive { border-color: #10b981; }
            .stat-card.negative { border-color: #ef4444; }
            .stat-card.neutral { border-color: #3b82f6; }
            .stat-label {
                font-size: 12px;
                color: #6b7280;
                text-transform: uppercase;
                margin-bottom: 8px;
            }
            .stat-value {
                font-size: 24px;
                font-weight: bold;
                color: #1f2937;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                background: white;
            }
            th, td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px solid #e5e7eb;
            }
            th {
                background: #f9fafb;
                font-weight: 600;
                color: #1f2937;
            }
            tr:hover { background: #f9fafb; }
            h2 {
                color: #1f2937;
                margin: 30px 0 15px;
                padding-bottom: 10px;
                border-bottom: 2px solid #2563eb;
            }
            .footer {
                margin-top: 50px;
                padding-top: 20px;
                border-top: 1px solid #e5e7eb;
                text-align: center;
                color: #6b7280;
                font-size: 12px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1><?php echo htmlspecialchars($titulo); ?></h1>
            <p>Período: <?php echo htmlspecialchars($periodo_texto); ?></p>
            <p>Gerado em <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card positive">
                <div class="stat-label">Receitas</div>
                <div class="stat-value">R$ <?php echo number_format($stats['receitas_periodo'], 2, ',', '.'); ?></div>
            </div>
            
            <div class="stat-card negative">
                <div class="stat-label">Despesas</div>
                <div class="stat-value">R$ <?php echo number_format($stats['despesas_periodo'], 2, ',', '.'); ?></div>
            </div>
            
            <div class="stat-card <?php echo $saldo_periodo >= 0 ? 'positive' : 'negative'; ?>">
                <div class="stat-label">Saldo</div>
                <div class="stat-value">R$ <?php echo number_format($saldo_periodo, 2, ',', '.'); ?></div>
            </div>
            
            <div class="stat-card neutral">
                <div class="stat-label">Contratos Ativos</div>
                <div class="stat-value"><?php echo $stats['alugueis_ativos']; ?></div>
            </div>
        </div>
        
        <?php
        // Transações
        $transacoes = "SELECT 
            data_transacao,
            tipo,
            categoria,
            descricao,
            valor,
            forma_pagamento
            FROM transacoes_financeiras
            WHERE data_transacao BETWEEN ? AND ?
            ORDER BY data_transacao DESC
            LIMIT 50";
        
        $stmt = $db->prepare($transacoes);
        $stmt->execute([$data_inicio, $data_fim]);
        $lista_transacoes = $stmt->fetchAll();
        
        if (count($lista_transacoes) > 0):
        ?>
        <h2>Transações do Período</h2>
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Forma Pagamento</th>
                    <th style="text-align: right;">Valor</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista_transacoes as $trans): ?>
                <tr>
                    <td><?php echo date('d/m/Y', strtotime($trans['data_transacao'])); ?></td>
                    <td><?php echo ucfirst($trans['tipo']); ?></td>
                    <td><?php echo ucfirst($trans['categoria']); ?></td>
                    <td><?php echo htmlspecialchars($trans['descricao']); ?></td>
                    <td><?php echo ucfirst($trans['forma_pagamento']); ?></td>
                    <td style="text-align: right; font-weight: bold;">
                        R$ <?php echo number_format($trans['valor'], 2, ',', '.'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        
        <div class="footer">
            <p><strong><?php echo SITE_NAME; ?></strong></p>
            <p>Relatório gerado automaticamente pelo sistema</p>
        </div>
        
        <script>
            // Auto-abrir diálogo de impressão
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            };
        </script>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    die('Erro ao gerar PDF: ' . $e->getMessage());
}
