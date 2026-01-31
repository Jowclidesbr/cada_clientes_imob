<?php
// Relatório Dashboard Geral

// Buscar estatísticas gerais
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM contratos_aluguel WHERE status = 'ativo') as alugueis_ativos,
    (SELECT COUNT(*) FROM contratos_venda WHERE status IN ('em_andamento', 'escritura')) as vendas_andamento,
    (SELECT COALESCE(SUM(valor), 0) FROM transacoes_financeiras 
     WHERE tipo = 'receita' AND data_transacao BETWEEN ? AND ?) as receitas_periodo,
    (SELECT COALESCE(SUM(valor), 0) FROM transacoes_financeiras 
     WHERE tipo = 'despesa' AND data_transacao BETWEEN ? AND ?) as despesas_periodo,
    (SELECT COUNT(*) FROM cobrancas_aluguel 
     WHERE status = 'atrasada' AND data_vencimento < CURDATE()) as alugueis_atrasados,
    (SELECT COUNT(*) FROM propriedades WHERE status = 'disponivel') as imoveis_disponiveis";

$stmt = $db->prepare($stats_query);
$stmt->execute([$data_inicio, $data_fim, $data_inicio, $data_fim]);
$stats = $stmt->fetch();

$saldo_periodo = $stats['receitas_periodo'] - $stats['despesas_periodo'];
?>

<div class="stats-summary">
    <div class="summary-card positive">
        <div class="summary-label">Receitas no Período</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($stats['receitas_periodo']); ?>
        </div>
        <div class="summary-trend up">
            <i class="fas fa-arrow-up"></i> Total de receitas
        </div>
    </div>
    
    <div class="summary-card negative">
        <div class="summary-label">Despesas no Período</div>
        <div class="summary-value" style="color: #ef4444;">
            <?php echo formatar_dinheiro($stats['despesas_periodo']); ?>
        </div>
        <div class="summary-trend down">
            <i class="fas fa-arrow-down"></i> Total de despesas
        </div>
    </div>
    
    <div class="summary-card <?php echo $saldo_periodo >= 0 ? 'positive' : 'negative'; ?>">
        <div class="summary-label">Saldo do Período</div>
        <div class="summary-value" style="color: <?php echo $saldo_periodo >= 0 ? '#10b981' : '#ef4444'; ?>;">
            <?php echo formatar_dinheiro($saldo_periodo); ?>
        </div>
        <div class="summary-trend <?php echo $saldo_periodo >= 0 ? 'up' : 'down'; ?>">
            <i class="fas fa-<?php echo $saldo_periodo >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
            <?php echo $saldo_periodo >= 0 ? 'Lucro' : 'Prejuízo'; ?>
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Aluguéis Ativos</div>
        <div class="summary-value" style="color: #3b82f6;">
            <?php echo $stats['alugueis_ativos']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-home"></i> Contratos vigentes
        </div>
    </div>
    
    <div class="summary-card warning">
        <div class="summary-label">Aluguéis Atrasados</div>
        <div class="summary-value" style="color: #f59e0b;">
            <?php echo $stats['alugueis_atrasados']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-exclamation-triangle"></i> Pendentes
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Vendas em Andamento</div>
        <div class="summary-value" style="color: #8b5cf6;">
            <?php echo $stats['vendas_andamento']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-handshake"></i> Em processo
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Imóveis Disponíveis</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo $stats['imoveis_disponiveis']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-building"></i> Para locação/venda
        </div>
    </div>
</div>

<?php
// Dados para gráfico de Receitas x Despesas por mês
$meses_query = "SELECT 
    DATE_FORMAT(data_transacao, '%Y-%m') as mes,
    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as receitas,
    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as despesas
    FROM transacoes_financeiras
    WHERE data_transacao BETWEEN ? AND ?
    GROUP BY mes
    ORDER BY mes";

$stmt = $db->prepare($meses_query);
$stmt->execute([$data_inicio, $data_fim]);
$dados_meses = $stmt->fetchAll();

$labels_meses = [];
$receitas_mes = [];
$despesas_mes = [];
$saldo_mes = [];

foreach ($dados_meses as $mes) {
    $labels_meses[] = date('m/Y', strtotime($mes['mes'] . '-01'));
    $receitas_mes[] = $mes['receitas'];
    $despesas_mes[] = $mes['despesas'];
    $saldo_mes[] = $mes['receitas'] - $mes['despesas'];
}
?>

<div class="chart-container">
    <div class="chart-title">
        <span>Receitas x Despesas - Evolução Mensal</span>
    </div>
    <div class="chart-subtitle">Comparação entre receitas e despesas ao longo do período</div>
    <div class="chart-wrapper">
        <canvas id="chartReceitasDespesas"></canvas>
    </div>
</div>

<div class="two-column-charts">
    <?php
    // Gráfico de Tipos de Receitas
    $receitas_tipo = "SELECT 
        categoria,
        SUM(valor) as total
        FROM transacoes_financeiras
        WHERE tipo = 'receita' AND data_transacao BETWEEN ? AND ?
        GROUP BY categoria
        ORDER BY total DESC";
    
    $stmt = $db->prepare($receitas_tipo);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_receitas_tipo = $stmt->fetchAll();
    
    $labels_receitas = [];
    $valores_receitas = [];
    foreach ($dados_receitas_tipo as $rec) {
        $labels_receitas[] = ucfirst($rec['categoria']);
        $valores_receitas[] = $rec['total'];
    }
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Receitas por Categoria</div>
        <div class="chart-subtitle">Distribuição das receitas</div>
        <div class="chart-wrapper">
            <canvas id="chartReceitasTipo"></canvas>
        </div>
    </div>
    
    <?php
    // Gráfico de Status de Contratos
    $status_contratos = "SELECT 
        'Aluguéis Ativos' as tipo, COUNT(*) as total FROM contratos_aluguel WHERE status = 'ativo'
        UNION ALL
        SELECT 'Aluguéis Encerrados', COUNT(*) FROM contratos_aluguel WHERE status = 'encerrado'
        UNION ALL
        SELECT 'Vendas Concluídas', COUNT(*) FROM contratos_venda WHERE status = 'concluido'
        UNION ALL
        SELECT 'Vendas em Andamento', COUNT(*) FROM contratos_venda WHERE status IN ('em_andamento', 'escritura')";
    
    $stmt = $db->query($status_contratos);
    $dados_status = $stmt->fetchAll();
    
    $labels_status = [];
    $valores_status = [];
    foreach ($dados_status as $st) {
        $labels_status[] = $st['tipo'];
        $valores_status[] = $st['total'];
    }
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Status dos Contratos</div>
        <div class="chart-subtitle">Distribuição geral de contratos</div>
        <div class="chart-wrapper">
            <canvas id="chartStatusContratos"></canvas>
        </div>
    </div>
</div>

<?php
// Top 10 Propriedades mais rentáveis
$top_propriedades = "SELECT 
    p.codigo,
    p.endereco,
    p.numero,
    COUNT(DISTINCT ca.id) as num_contratos,
    COALESCE(SUM(cob.valor_total), 0) as receita_total
    FROM propriedades p
    LEFT JOIN contratos_aluguel ca ON p.id = ca.propriedade_id
    LEFT JOIN cobrancas_aluguel cob ON ca.id = cob.contrato_aluguel_id AND cob.status = 'paga'
    WHERE cob.data_pagamento BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY receita_total DESC
    LIMIT 10";

$stmt = $db->prepare($top_propriedades);
$stmt->execute([$data_inicio, $data_fim]);
$top_props = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Top 10 Propriedades Mais Rentáveis</div>
    <div class="chart-subtitle">Propriedades com maior receita no período</div>
    <div class="chart-wrapper">
        <canvas id="chartTopPropriedades"></canvas>
    </div>
</div>

<script>
// Gráfico Receitas x Despesas
new Chart(document.getElementById('chartReceitasDespesas'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels_meses); ?>,
        datasets: [{
            label: 'Receitas',
            data: <?php echo json_encode($receitas_mes); ?>,
            backgroundColor: 'rgba(16, 185, 129, 0.8)',
            borderColor: 'rgba(16, 185, 129, 1)',
            borderWidth: 2
        }, {
            label: 'Despesas',
            data: <?php echo json_encode($despesas_mes); ?>,
            backgroundColor: 'rgba(239, 68, 68, 0.8)',
            borderColor: 'rgba(239, 68, 68, 1)',
            borderWidth: 2
        }, {
            label: 'Saldo',
            data: <?php echo json_encode($saldo_mes); ?>,
            type: 'line',
            borderColor: 'rgba(37, 99, 235, 1)',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + formatarMoeda(context.parsed.y);
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + value.toLocaleString('pt-BR');
                    }
                }
            }
        }
    }
});

// Gráfico Receitas por Tipo
new Chart(document.getElementById('chartReceitasTipo'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($labels_receitas); ?>,
        datasets: [{
            data: <?php echo json_encode($valores_receitas); ?>,
            backgroundColor: gradientColors
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + formatarMoeda(context.parsed);
                    }
                }
            }
        }
    }
});

// Gráfico Status Contratos
new Chart(document.getElementById('chartStatusContratos'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($labels_status); ?>,
        datasets: [{
            data: <?php echo json_encode($valores_status); ?>,
            backgroundColor: [
                'rgba(16, 185, 129, 0.8)',
                'rgba(107, 114, 128, 0.8)',
                'rgba(139, 92, 246, 0.8)',
                'rgba(37, 99, 235, 0.8)'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right'
            }
        }
    }
});

// Gráfico Top Propriedades
new Chart(document.getElementById('chartTopPropriedades'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($p) {
            return $p['codigo'] . ' - ' . substr($p['endereco'], 0, 20);
        }, $top_props)); ?>,
        datasets: [{
            label: 'Receita Total',
            data: <?php echo json_encode(array_column($top_props, 'receita_total')); ?>,
            backgroundColor: gradientColors
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Receita: ' + formatarMoeda(context.parsed.x);
                    }
                }
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + value.toLocaleString('pt-BR');
                    }
                }
            }
        }
    }
});
</script>
