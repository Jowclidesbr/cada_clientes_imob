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
            $periodo_texto = 'Ultimos_7_dias';
            break;
        case 'mes_atual':
            $data_inicio = date('Y-m-01');
            $data_fim = date('Y-m-t');
            $periodo_texto = 'Mes_Atual';
            break;
        case 'mes_anterior':
            $data_inicio = date('Y-m-01', strtotime('first day of last month'));
            $data_fim = date('Y-m-t', strtotime('last day of last month'));
            $periodo_texto = 'Mes_Anterior';
            break;
        case 'ano_atual':
            $data_inicio = date('Y-01-01');
            $data_fim = date('Y-12-31');
            $periodo_texto = 'Ano_Atual';
            break;
        default:
            $periodo_texto = date('Y-m-d', strtotime($data_inicio)) . '_a_' . date('Y-m-d', strtotime($data_fim));
    }
    
    $tipo_titulo = [
        'dashboard' => 'Dashboard_Geral',
        'financeiro' => 'Relatorio_Financeiro',
        'alugueis' => 'Relatorio_Alugueis',
        'vendas' => 'Relatorio_Vendas',
        'performance' => 'Relatorio_Performance'
    ];
    
    $titulo = $tipo_titulo[$tipo_relatorio] ?? 'Relatorio';
    $filename = $titulo . '_' . $periodo_texto . '_' . date('Y-m-d') . '.csv';
    
    // Buscar dados para exportação
    $db = Database::getInstance()->getConnection();
    
    // Cabeçalhos para download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    // Abrir output stream
    $output = fopen('php://output', 'w');
    
    // BOM UTF-8 para Excel reconhecer acentos
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Cabeçalho do relatório
    fputcsv($output, ['RELATÓRIO: ' . str_replace('_', ' ', $titulo)], ';');
    fputcsv($output, ['Período: ' . str_replace('_', ' ', $periodo_texto)], ';');
    fputcsv($output, ['Gerado em: ' . date('d/m/Y H:i:s')], ';');
    fputcsv($output, [''], ';'); // Linha em branco
    
    // Dados gerais
    fputcsv($output, ['RESUMO GERAL'], ';');
    fputcsv($output, ['Métrica', 'Valor'], ';');
    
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
    
    fputcsv($output, ['Receitas do Período', 'R$ ' . number_format($stats['receitas_periodo'], 2, ',', '.')], ';');
    fputcsv($output, ['Despesas do Período', 'R$ ' . number_format($stats['despesas_periodo'], 2, ',', '.')], ';');
    fputcsv($output, ['Saldo do Período', 'R$ ' . number_format($stats['receitas_periodo'] - $stats['despesas_periodo'], 2, ',', '.')], ';');
    fputcsv($output, ['Aluguéis Ativos', $stats['alugueis_ativos']], ';');
    fputcsv($output, ['Vendas em Andamento', $stats['vendas_andamento']], ';');
    fputcsv($output, [''], ';'); // Linha em branco
    
    // Transações do período
    if ($tipo_relatorio == 'financeiro' || $tipo_relatorio == 'dashboard') {
        fputcsv($output, ['TRANSAÇÕES DO PERÍODO'], ';');
        fputcsv($output, ['Data', 'Tipo', 'Categoria', 'Descrição', 'Valor', 'Forma Pagamento'], ';');
        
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
            LIMIT 100";
        
        $stmt = $db->prepare($transacoes);
        $stmt->execute([$data_inicio, $data_fim]);
        
        while ($trans = $stmt->fetch()) {
            fputcsv($output, [
                date('d/m/Y', strtotime($trans['data_transacao'])),
                ucfirst($trans['tipo']),
                ucfirst($trans['categoria']),
                $trans['descricao'],
                'R$ ' . number_format($trans['valor'], 2, ',', '.'),
                ucfirst($trans['forma_pagamento'])
            ], ';');
        }
        
        fputcsv($output, [''], ';'); // Linha em branco
    }
    
    // Contratos de aluguel
    if ($tipo_relatorio == 'alugueis' || $tipo_relatorio == 'dashboard') {
        fputcsv($output, ['CONTRATOS DE ALUGUEL ATIVOS'], ';');
        fputcsv($output, ['Cliente', 'Imóvel', 'Valor Aluguel', 'Data Início', 'Data Fim', 'Status'], ';');
        
        $alugueis = "SELECT 
            c.nome as cliente,
            CONCAT(p.endereco, ', ', p.numero) as imovel,
            ca.valor_aluguel,
            ca.data_inicio,
            ca.data_fim,
            ca.status
            FROM contratos_aluguel ca
            JOIN clientes c ON ca.cliente_id = c.id
            JOIN propriedades p ON ca.propriedade_id = p.id
            WHERE ca.status = 'ativo'
            ORDER BY ca.data_inicio DESC
            LIMIT 100";
        
        $stmt = $db->query($alugueis);
        
        while ($aluguel = $stmt->fetch()) {
            fputcsv($output, [
                $aluguel['cliente'],
                $aluguel['imovel'],
                'R$ ' . number_format($aluguel['valor_aluguel'], 2, ',', '.'),
                date('d/m/Y', strtotime($aluguel['data_inicio'])),
                date('d/m/Y', strtotime($aluguel['data_fim'])),
                ucfirst($aluguel['status'])
            ], ';');
        }
        
        fputcsv($output, [''], ';'); // Linha em branco
    }
    
    // Contratos de venda
    if ($tipo_relatorio == 'vendas' || $tipo_relatorio == 'dashboard') {
        fputcsv($output, ['CONTRATOS DE VENDA'], ';');
        fputcsv($output, ['Cliente', 'Imóvel', 'Valor Venda', 'Data Proposta', 'Data Venda', 'Status'], ';');
        
        $vendas = "SELECT 
            c.nome as cliente,
            CONCAT(p.endereco, ', ', p.numero) as imovel,
            cv.valor_venda,
            cv.data_proposta,
            cv.data_venda,
            cv.status
            FROM contratos_venda cv
            JOIN clientes c ON cv.cliente_id = c.id
            JOIN propriedades p ON cv.propriedade_id = p.id
            WHERE cv.data_venda BETWEEN ? AND ? OR cv.status IN ('em_andamento', 'escritura')
            ORDER BY cv.data_venda DESC
            LIMIT 100";
        
        $stmt = $db->prepare($vendas);
        $stmt->execute([$data_inicio, $data_fim]);
        
        while ($venda = $stmt->fetch()) {
            fputcsv($output, [
                $venda['cliente'],
                $venda['imovel'],
                'R$ ' . number_format($venda['valor_venda'], 2, ',', '.'),
                $venda['data_proposta'] ? date('d/m/Y', strtotime($venda['data_proposta'])) : '-',
                $venda['data_venda'] ? date('d/m/Y', strtotime($venda['data_venda'])) : '-',
                ucfirst(str_replace('_', ' ', $venda['status']))
            ], ';');
        }
    }
    
    fclose($output);
    exit;
    
} catch (Exception $e) {
    die('Erro ao gerar relatório: ' . $e->getMessage());
}
