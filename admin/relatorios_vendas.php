<?php
// Relatório de Contratos de Vendas

// Estatísticas de vendas
$stats_vendas = "SELECT 
    COUNT(*) as total_contratos,
    COUNT(CASE WHEN status = 'concluido' THEN 1 END) as vendas_concluidas,
    COUNT(CASE WHEN status IN ('em_andamento', 'escritura') THEN 1 END) as vendas_andamento,
    COUNT(CASE WHEN status = 'cancelado' THEN 1 END) as vendas_canceladas,
    SUM(CASE WHEN status = 'concluido' THEN valor_venda ELSE 0 END) as volume_vendas,
    AVG(CASE WHEN status = 'concluido' THEN valor_venda END) as ticket_medio_venda
    FROM contratos_venda
    WHERE data_venda BETWEEN ? AND ?";

$stmt = $db->prepare($stats_vendas);
$stmt->execute([$data_inicio, $data_fim]);
$stats_vendas = $stmt->fetch();

// Comissões geradas
$comissoes = "SELECT 
    COALESCE(SUM(valor_comissao), 0) as total_comissoes,
    COUNT(*) as num_comissoes,
    AVG(valor_comissao) as media_comissao
    FROM comissoes
    WHERE data_pagamento BETWEEN ? AND ? AND status = 'pago'";

$stmt = $db->prepare($comissoes);
$stmt->execute([$data_inicio, $data_fim]);
$dados_comissoes = $stmt->fetch();

// Taxa de conversão
$propostas_total = "SELECT COUNT(*) as total FROM contratos_venda WHERE data_venda BETWEEN ? AND ?";
$stmt = $db->prepare($propostas_total);
$stmt->execute([$data_inicio, $data_fim]);
$total_propostas = $stmt->fetch()['total'];

$taxa_conversao = $total_propostas > 0 ? 
    ($stats_vendas['vendas_concluidas'] / $total_propostas) * 100 : 0;
?>

<div class="stats-summary">
    <div class="summary-card positive">
        <div class="summary-label">Vendas Concluídas</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo $stats_vendas['vendas_concluidas']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-check-circle"></i> De <?php echo $stats_vendas['total_contratos']; ?> contratos
        </div>
    </div>
    
    <div class="summary-card positive">
        <div class="summary-label">Volume de Vendas</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($stats_vendas['volume_vendas']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-dollar-sign"></i> Total vendido
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Ticket Médio</div>
        <div class="summary-value" style="color: #8b5cf6;">
            <?php echo formatar_dinheiro($stats_vendas['ticket_medio_venda'] ?? 0); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-chart-bar"></i> Valor médio por venda
        </div>
    </div>
    
    <div class="summary-card warning">
        <div class="summary-label">Em Andamento</div>
        <div class="summary-value" style="color: #f59e0b;">
            <?php echo $stats_vendas['vendas_andamento']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-hourglass-half"></i> Negociações ativas
        </div>
    </div>
    
    <div class="summary-card positive">
        <div class="summary-label">Total em Comissões</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($dados_comissoes['total_comissoes']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-percentage"></i> <?php echo $dados_comissoes['num_comissoes']; ?> pagamentos
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Taxa de Conversão</div>
        <div class="summary-value" style="color: #3b82f6;">
            <?php echo number_format($taxa_conversao, 1); ?>%
        </div>
        <div class="summary-trend">
            <i class="fas fa-chart-line"></i> Propostas x Vendas
        </div>
    </div>
</div>

<?php
// Vendas por mês
$vendas_mensais = "SELECT 
    DATE_FORMAT(data_venda, '%Y-%m') as mes,
    COUNT(*) as quantidade,
    SUM(valor_venda) as total_vendido
    FROM contratos_venda
    WHERE status = 'concluido' AND data_venda BETWEEN ? AND ?
    GROUP BY mes
    ORDER BY mes";

$stmt = $db->prepare($vendas_mensais);
$stmt->execute([$data_inicio, $data_fim]);
$dados_vendas_mes = $stmt->fetchAll();

$labels_vendas_mes = [];
$qtd_vendas_mes = [];
$valor_vendas_mes = [];

foreach ($dados_vendas_mes as $venda) {
    $labels_vendas_mes[] = date('m/Y', strtotime($venda['mes'] . '-01'));
    $qtd_vendas_mes[] = $venda['quantidade'];
    $valor_vendas_mes[] = $venda['total_vendido'];
}
?>

<div class="chart-container">
    <div class="chart-title">Evolução de Vendas por Mês</div>
    <div class="chart-subtitle">Quantidade e valor de vendas concluídas</div>
    <div class="chart-wrapper">
        <canvas id="chartVendasMensais"></canvas>
    </div>
</div>

<div class="two-column-charts">
    <?php
    // Status dos contratos de venda
    $status_vendas = "SELECT 
        status,
        COUNT(*) as quantidade
        FROM contratos_venda
        WHERE data_venda BETWEEN ? AND ?
        GROUP BY status";
    
    $stmt = $db->prepare($status_vendas);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_status_vendas = $stmt->fetchAll();
    
    $status_labels_map = [
        'em_andamento' => 'Em Andamento',
        'escritura' => 'Em Escritura',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado'
    ];
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Status dos Contratos</div>
        <div class="chart-subtitle">Distribuição por status</div>
        <div class="chart-wrapper">
            <canvas id="chartStatusVendas"></canvas>
        </div>
    </div>
    
    <?php
    // Forma de pagamento
    $formas_pagamento = "SELECT 
        forma_pagamento,
        COUNT(*) as quantidade,
        SUM(valor_venda) as total
        FROM contratos_venda
        WHERE status = 'concluido' AND data_venda BETWEEN ? AND ?
        GROUP BY forma_pagamento";
    
    $stmt = $db->prepare($formas_pagamento);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_formas = $stmt->fetchAll();
    
    $formas_map = [
        'a_vista' => 'À Vista',
        'financiamento' => 'Financiamento',
        'parcelado' => 'Parcelado'
    ];
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Formas de Pagamento</div>
        <div class="chart-subtitle">Distribuição das vendas por forma de pagamento</div>
        <div class="chart-wrapper">
            <canvas id="chartFormasPagamento"></canvas>
        </div>
    </div>
</div>

<?php
// Faixas de valor
$faixas_valor_venda = "SELECT 
    CASE 
        WHEN valor_venda < 100000 THEN 'Até R$ 100 mil'
        WHEN valor_venda < 250000 THEN 'R$ 100-250 mil'
        WHEN valor_venda < 500000 THEN 'R$ 250-500 mil'
        WHEN valor_venda < 1000000 THEN 'R$ 500 mil - 1 milhão'
        ELSE 'Acima de R$ 1 milhão'
    END as faixa,
    COUNT(*) as quantidade,
    SUM(valor_venda) as total
    FROM contratos_venda
    WHERE status = 'concluido' AND data_venda BETWEEN ? AND ?
    GROUP BY faixa
    ORDER BY MIN(valor_venda)";

$stmt = $db->prepare($faixas_valor_venda);
$stmt->execute([$data_inicio, $data_fim]);
$dados_faixas_venda = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Vendas por Faixa de Valor</div>
    <div class="chart-subtitle">Distribuição das vendas concluídas por valor</div>
    <div class="chart-wrapper">
        <canvas id="chartFaixasVenda"></canvas>
    </div>
</div>

<?php
// Comissões por corretor
$comissoes_corretor = "SELECT 
    u.nome as corretor,
    COUNT(c.id) as num_vendas,
    SUM(c.valor_comissao) as total_comissoes
    FROM comissoes c
    JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.data_pagamento BETWEEN ? AND ? AND c.status = 'pago'
    GROUP BY u.id
    ORDER BY total_comissoes DESC
    LIMIT 10";

$stmt = $db->prepare($comissoes_corretor);
$stmt->execute([$data_inicio, $data_fim]);
$dados_comissoes_corretor = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Top 10 Corretores - Comissões Recebidas</div>
    <div class="chart-subtitle">Corretores com maior volume de comissões no período</div>
    <div class="chart-wrapper">
        <canvas id="chartTopCorretores"></canvas>
    </div>
</div>

<?php
// Tempo médio de venda
$tempo_vendas = "SELECT 
    DATEDIFF(data_venda, data_proposta) as dias_venda
    FROM contratos_venda
    WHERE status = 'concluido' 
    AND data_venda BETWEEN ? AND ?
    AND data_proposta IS NOT NULL";

$stmt = $db->prepare($tempo_vendas);
$stmt->execute([$data_inicio, $data_fim]);
$tempos = $stmt->fetchAll(PDO::FETCH_COLUMN);

$tempo_medio = count($tempos) > 0 ? array_sum($tempos) / count($tempos) : 0;

// Distribuição de tempo
$faixas_tempo = [
    'Até 7 dias' => 0,
    '8-15 dias' => 0,
    '16-30 dias' => 0,
    '31-60 dias' => 0,
    'Mais de 60 dias' => 0
];

foreach ($tempos as $dias) {
    if ($dias <= 7) $faixas_tempo['Até 7 dias']++;
    elseif ($dias <= 15) $faixas_tempo['8-15 dias']++;
    elseif ($dias <= 30) $faixas_tempo['16-30 dias']++;
    elseif ($dias <= 60) $faixas_tempo['31-60 dias']++;
    else $faixas_tempo['Mais de 60 dias']++;
}
?>

<div class="two-column-charts">
    <div class="chart-container">
        <div class="chart-title">Tempo de Fechamento de Vendas</div>
        <div class="chart-subtitle">Distribuição do tempo entre proposta e venda (Média: <?php echo round($tempo_medio); ?> dias)</div>
        <div class="chart-wrapper">
            <canvas id="chartTempoVenda"></canvas>
        </div>
    </div>
    
    <div class="summary-card neutral" style="display: flex; flex-direction: column; justify-content: center;">
        <div class="summary-label" style="text-align: center;">Tempo Médio de Venda</div>
        <div class="summary-value" style="color: #8b5cf6; font-size: 48px; text-align: center;">
            <?php echo round($tempo_medio); ?> <span style="font-size: 24px;">dias</span>
        </div>
        <div class="summary-trend" style="justify-content: center;">
            <i class="fas fa-calendar-alt"></i> Da proposta até a venda
        </div>
    </div>
</div>

<script>
// Gráfico Vendas Mensais
new Chart(document.getElementById('chartVendasMensais'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels_vendas_mes); ?>,
        datasets: [{
            label: 'Valor Vendido (R$)',
            data: <?php echo json_encode($valor_vendas_mes); ?>,
            backgroundColor: 'rgba(139, 92, 246, 0.8)',
            yAxisID: 'y'
        }, {
            label: 'Quantidade de Vendas',
            data: <?php echo json_encode($qtd_vendas_mes); ?>,
            type: 'line',
            borderColor: 'rgba(236, 72, 153, 1)',
            backgroundColor: 'rgba(236, 72, 153, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        if (context.datasetIndex === 0) {
                            return 'Valor: ' + formatarMoeda(context.parsed.y);
                        } else {
                            return 'Quantidade: ' + context.parsed.y + ' vendas';
                        }
                    }
                }
            }
        },
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + value.toLocaleString('pt-BR');
                    }
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                beginAtZero: true,
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});

// Gráfico Status Vendas
new Chart(document.getElementById('chartStatusVendas'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($s) use ($status_labels_map) {
            return $status_labels_map[$s['status']] ?? ucfirst($s['status']);
        }, $dados_status_vendas)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_status_vendas, 'quantidade')); ?>,
            backgroundColor: [
                'rgba(245, 158, 11, 0.8)',
                'rgba(59, 130, 246, 0.8)',
                'rgba(16, 185, 129, 0.8)',
                'rgba(239, 68, 68, 0.8)'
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

// Gráfico Formas de Pagamento
new Chart(document.getElementById('chartFormasPagamento'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map(function($f) use ($formas_map) {
            return $formas_map[$f['forma_pagamento']] ?? ucfirst($f['forma_pagamento']);
        }, $dados_formas)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_formas, 'quantidade')); ?>,
            backgroundColor: [
                'rgba(16, 185, 129, 0.8)',
                'rgba(59, 130, 246, 0.8)',
                'rgba(245, 158, 11, 0.8)'
            ]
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
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Gráfico Faixas de Valor
new Chart(document.getElementById('chartFaixasVenda'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($dados_faixas_venda, 'faixa')); ?>,
        datasets: [{
            label: 'Quantidade de Vendas',
            data: <?php echo json_encode(array_column($dados_faixas_venda, 'quantidade')); ?>,
            backgroundColor: gradientColors
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Gráfico Top Corretores
new Chart(document.getElementById('chartTopCorretores'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($dados_comissoes_corretor, 'corretor')); ?>,
        datasets: [{
            label: 'Comissões (R$)',
            data: <?php echo json_encode(array_column($dados_comissoes_corretor, 'total_comissoes')); ?>,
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
                        return 'Comissões: ' + formatarMoeda(context.parsed.x);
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

// Gráfico Tempo de Venda
new Chart(document.getElementById('chartTempoVenda'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_keys($faixas_tempo)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($faixas_tempo)); ?>,
            backgroundColor: gradientColors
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
</script>
