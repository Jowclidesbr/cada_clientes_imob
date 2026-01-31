<?php
// Relatório Financeiro Completo

// Estatísticas financeiras
$stats_fin = "SELECT 
    COALESCE(SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END), 0) as total_receitas,
    COALESCE(SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END), 0) as total_despesas,
    COALESCE(SUM(CASE WHEN tipo = 'receita' THEN valor ELSE -valor END), 0) as saldo_total,
    COUNT(CASE WHEN tipo = 'receita' THEN 1 END) as num_receitas,
    COUNT(CASE WHEN tipo = 'despesa' THEN 1 END) as num_despesas
    FROM transacoes_financeiras
    WHERE data_transacao BETWEEN ? AND ?";

$stmt = $db->prepare($stats_fin);
$stmt->execute([$data_inicio, $data_fim]);
$stats_financeiro = $stmt->fetch();

// Calcular médias
$media_receitas = $stats_financeiro['num_receitas'] > 0 ? 
    $stats_financeiro['total_receitas'] / $stats_financeiro['num_receitas'] : 0;
$media_despesas = $stats_financeiro['num_despesas'] > 0 ? 
    $stats_financeiro['total_despesas'] / $stats_financeiro['num_despesas'] : 0;
?>

<div class="stats-summary">
    <div class="summary-card positive">
        <div class="summary-label">Total de Receitas</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($stats_financeiro['total_receitas']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-chart-line"></i> <?php echo $stats_financeiro['num_receitas']; ?> transações
        </div>
    </div>
    
    <div class="summary-card negative">
        <div class="summary-label">Total de Despesas</div>
        <div class="summary-value" style="color: #ef4444;">
            <?php echo formatar_dinheiro($stats_financeiro['total_despesas']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-chart-line"></i> <?php echo $stats_financeiro['num_despesas']; ?> transações
        </div>
    </div>
    
    <div class="summary-card <?php echo $stats_financeiro['saldo_total'] >= 0 ? 'positive' : 'negative'; ?>">
        <div class="summary-label">Saldo do Período</div>
        <div class="summary-value" style="color: <?php echo $stats_financeiro['saldo_total'] >= 0 ? '#10b981' : '#ef4444'; ?>;">
            <?php echo formatar_dinheiro($stats_financeiro['saldo_total']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-wallet"></i> Receitas - Despesas
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Ticket Médio Receitas</div>
        <div class="summary-value" style="color: #3b82f6;">
            <?php echo formatar_dinheiro($media_receitas); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-calculator"></i> Média por transação
        </div>
    </div>
</div>

<?php
// Fluxo de caixa diário
$fluxo_diario = "SELECT 
    DATE_FORMAT(data_transacao, '%d/%m') as dia,
    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as receitas,
    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as despesas
    FROM transacoes_financeiras
    WHERE data_transacao BETWEEN ? AND ?
    GROUP BY DATE(data_transacao)
    ORDER BY data_transacao";

$stmt = $db->prepare($fluxo_diario);
$stmt->execute([$data_inicio, $data_fim]);
$dados_fluxo = $stmt->fetchAll();

$labels_dias = [];
$receitas_dia = [];
$despesas_dia = [];
$saldo_acumulado = [];
$saldo_atual = 0;

foreach ($dados_fluxo as $dia) {
    $labels_dias[] = $dia['dia'];
    $receitas_dia[] = $dia['receitas'];
    $despesas_dia[] = $dia['despesas'];
    $saldo_atual += ($dia['receitas'] - $dia['despesas']);
    $saldo_acumulado[] = $saldo_atual;
}
?>

<div class="chart-container">
    <div class="chart-title">Fluxo de Caixa Diário</div>
    <div class="chart-subtitle">Entradas e saídas por dia com saldo acumulado</div>
    <div class="chart-wrapper">
        <canvas id="chartFluxoCaixa"></canvas>
    </div>
</div>

<div class="two-column-charts">
    <?php
    // Receitas por Categoria
    $receitas_cat = "SELECT 
        categoria,
        COUNT(*) as quantidade,
        SUM(valor) as total
        FROM transacoes_financeiras
        WHERE tipo = 'receita' AND data_transacao BETWEEN ? AND ?
        GROUP BY categoria
        ORDER BY total DESC";
    
    $stmt = $db->prepare($receitas_cat);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_rec_cat = $stmt->fetchAll();
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Receitas por Categoria</div>
        <div class="chart-subtitle">Distribuição das receitas</div>
        <div class="chart-wrapper">
            <canvas id="chartReceitasCategoria"></canvas>
        </div>
    </div>
    
    <?php
    // Despesas por Categoria
    $despesas_cat = "SELECT 
        categoria,
        COUNT(*) as quantidade,
        SUM(valor) as total
        FROM transacoes_financeiras
        WHERE tipo = 'despesa' AND data_transacao BETWEEN ? AND ?
        GROUP BY categoria
        ORDER BY total DESC";
    
    $stmt = $db->prepare($despesas_cat);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_desp_cat = $stmt->fetchAll();
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Despesas por Categoria</div>
        <div class="chart-subtitle">Distribuição das despesas</div>
        <div class="chart-wrapper">
            <canvas id="chartDespesasCategoria"></canvas>
        </div>
    </div>
</div>

<?php
// Evolução mensal comparativa
$evolucao_mensal = "SELECT 
    DATE_FORMAT(data_transacao, '%Y-%m') as mes,
    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as receitas,
    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as despesas
    FROM transacoes_financeiras
    WHERE data_transacao BETWEEN DATE_SUB(?, INTERVAL 12 MONTH) AND ?
    GROUP BY mes
    ORDER BY mes";

$stmt = $db->prepare($evolucao_mensal);
$stmt->execute([$data_fim, $data_fim]);
$dados_evolucao = $stmt->fetchAll();

$labels_evolucao = [];
$receitas_evolucao = [];
$despesas_evolucao = [];

foreach ($dados_evolucao as $ev) {
    $labels_evolucao[] = date('m/Y', strtotime($ev['mes'] . '-01'));
    $receitas_evolucao[] = $ev['receitas'];
    $despesas_evolucao[] = $ev['despesas'];
}
?>

<div class="chart-container">
    <div class="chart-title">Evolução Financeira - Últimos 12 Meses</div>
    <div class="chart-subtitle">Comparativo de receitas e despesas ao longo do ano</div>
    <div class="chart-wrapper">
        <canvas id="chartEvolucaoAnual"></canvas>
    </div>
</div>

<?php
// Tabela detalhada de transações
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
?>

<div class="table-report">
    <h3><i class="fas fa-list"></i> Últimas 50 Transações do Período</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Forma Pagamento</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista_transacoes as $trans): ?>
                <tr>
                    <td><?php echo formatar_data($trans['data_transacao']); ?></td>
                    <td>
                        <span class="badge" style="background-color: <?php echo $trans['tipo'] === 'receita' ? '#10b981' : '#ef4444'; ?>;">
                            <?php echo ucfirst($trans['tipo']); ?>
                        </span>
                    </td>
                    <td><?php echo ucfirst($trans['categoria']); ?></td>
                    <td><?php echo htmlspecialchars($trans['descricao']); ?></td>
                    <td><?php echo ucfirst($trans['forma_pagamento']); ?></td>
                    <td style="font-weight: bold; color: <?php echo $trans['tipo'] === 'receita' ? '#10b981' : '#ef4444'; ?>;">
                        <?php echo formatar_dinheiro($trans['valor']); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Gráfico Fluxo de Caixa
new Chart(document.getElementById('chartFluxoCaixa'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels_dias); ?>,
        datasets: [{
            label: 'Receitas',
            data: <?php echo json_encode($receitas_dia); ?>,
            backgroundColor: 'rgba(16, 185, 129, 0.7)',
            yAxisID: 'y'
        }, {
            label: 'Despesas',
            data: <?php echo json_encode($despesas_dia); ?>,
            backgroundColor: 'rgba(239, 68, 68, 0.7)',
            yAxisID: 'y'
        }, {
            label: 'Saldo Acumulado',
            data: <?php echo json_encode($saldo_acumulado); ?>,
            type: 'line',
            borderColor: 'rgba(37, 99, 235, 1)',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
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
                grid: {
                    drawOnChartArea: false
                },
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + value.toLocaleString('pt-BR');
                    }
                }
            }
        }
    }
});

// Gráfico Receitas por Categoria
new Chart(document.getElementById('chartReceitasCategoria'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($dados_rec_cat, 'categoria')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_rec_cat, 'total')); ?>,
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
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + formatarMoeda(context.parsed) + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Gráfico Despesas por Categoria
new Chart(document.getElementById('chartDespesasCategoria'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($dados_desp_cat, 'categoria')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_desp_cat, 'total')); ?>,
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
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + formatarMoeda(context.parsed) + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Gráfico Evolução Anual
new Chart(document.getElementById('chartEvolucaoAnual'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($labels_evolucao); ?>,
        datasets: [{
            label: 'Receitas',
            data: <?php echo json_encode($receitas_evolucao); ?>,
            borderColor: 'rgba(16, 185, 129, 1)',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }, {
            label: 'Despesas',
            data: <?php echo json_encode($despesas_evolucao); ?>,
            borderColor: 'rgba(239, 68, 68, 1)',
            backgroundColor: 'rgba(239, 68, 68, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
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
</script>
