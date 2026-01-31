<?php
// Relatório de Contratos de Aluguel

// Estatísticas de aluguéis
$stats_aluguel = "SELECT 
    COUNT(*) as total_contratos,
    COUNT(CASE WHEN status = 'ativo' THEN 1 END) as contratos_ativos,
    COUNT(CASE WHEN status = 'encerrado' THEN 1 END) as contratos_encerrados,
    SUM(CASE WHEN status = 'ativo' THEN valor_aluguel ELSE 0 END) as receita_mensal_potencial,
    AVG(CASE WHEN status = 'ativo' THEN valor_aluguel END) as ticket_medio
    FROM contratos_aluguel
    WHERE data_inicio BETWEEN ? AND ? OR status = 'ativo'";

$stmt = $db->prepare($stats_aluguel);
$stmt->execute([$data_inicio, $data_fim]);
$stats_aluguel = $stmt->fetch();

// Cobranças pagas no período
$cobrancas_pagas = "SELECT COALESCE(SUM(valor_total), 0) as total_recebido
    FROM cobrancas_aluguel
    WHERE status = 'paga' AND data_pagamento BETWEEN ? AND ?";

$stmt = $db->prepare($cobrancas_pagas);
$stmt->execute([$data_inicio, $data_fim]);
$total_recebido = $stmt->fetch()['total_recebido'];

// Taxa de inadimplência
$inadimplencia = "SELECT 
    COUNT(*) as total_cobrancas,
    COUNT(CASE WHEN status = 'atrasada' THEN 1 END) as atrasadas,
    SUM(CASE WHEN status = 'atrasada' THEN valor_total ELSE 0 END) as valor_atrasado
    FROM cobrancas_aluguel
    WHERE data_vencimento BETWEEN ? AND ?";

$stmt = $db->prepare($inadimplencia);
$stmt->execute([$data_inicio, $data_fim]);
$dados_inadimplencia = $stmt->fetch();

$taxa_inadimplencia = $dados_inadimplencia['total_cobrancas'] > 0 ? 
    ($dados_inadimplencia['atrasadas'] / $dados_inadimplencia['total_cobrancas']) * 100 : 0;
?>

<div class="stats-summary">
    <div class="summary-card neutral">
        <div class="summary-label">Contratos Ativos</div>
        <div class="summary-value" style="color: #3b82f6;">
            <?php echo $stats_aluguel['contratos_ativos']; ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-file-contract"></i> De <?php echo $stats_aluguel['total_contratos']; ?> contratos
        </div>
    </div>
    
    <div class="summary-card positive">
        <div class="summary-label">Receita Mensal Potencial</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($stats_aluguel['receita_mensal_potencial']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-calculator"></i> Soma de todos aluguéis ativos
        </div>
    </div>
    
    <div class="summary-card positive">
        <div class="summary-label">Total Recebido no Período</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($total_recebido); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-money-bill-wave"></i> Cobranças pagas
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Ticket Médio</div>
        <div class="summary-value" style="color: #8b5cf6;">
            <?php echo formatar_dinheiro($stats_aluguel['ticket_medio'] ?? 0); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-chart-bar"></i> Valor médio de aluguel
        </div>
    </div>
    
    <div class="summary-card <?php echo $taxa_inadimplencia > 10 ? 'negative' : 'warning'; ?>">
        <div class="summary-label">Taxa de Inadimplência</div>
        <div class="summary-value" style="color: <?php echo $taxa_inadimplencia > 10 ? '#ef4444' : '#f59e0b'; ?>;">
            <?php echo number_format($taxa_inadimplencia, 1); ?>%
        </div>
        <div class="summary-trend">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $dados_inadimplencia['atrasadas']; ?> em atraso
        </div>
    </div>
    
    <div class="summary-card negative">
        <div class="summary-label">Valor em Atraso</div>
        <div class="summary-value" style="color: #ef4444;">
            <?php echo formatar_dinheiro($dados_inadimplencia['valor_atrasado']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-clock"></i> A receber
        </div>
    </div>
</div>

<?php
// Receitas de aluguel por mês
$receitas_mensais = "SELECT 
    DATE_FORMAT(data_pagamento, '%Y-%m') as mes,
    COUNT(*) as num_pagamentos,
    SUM(valor_total) as total
    FROM cobrancas_aluguel
    WHERE status = 'paga' AND data_pagamento BETWEEN ? AND ?
    GROUP BY mes
    ORDER BY mes";

$stmt = $db->prepare($receitas_mensais);
$stmt->execute([$data_inicio, $data_fim]);
$dados_receitas_mes = $stmt->fetchAll();

$labels_rec_mes = [];
$valores_rec_mes = [];
$qtd_rec_mes = [];

foreach ($dados_receitas_mes as $rec) {
    $labels_rec_mes[] = date('m/Y', strtotime($rec['mes'] . '-01'));
    $valores_rec_mes[] = $rec['total'];
    $qtd_rec_mes[] = $rec['num_pagamentos'];
}
?>

<div class="chart-container">
    <div class="chart-title">Receitas de Aluguéis por Mês</div>
    <div class="chart-subtitle">Evolução das receitas e quantidade de pagamentos</div>
    <div class="chart-wrapper">
        <canvas id="chartReceitasAlugueis"></canvas>
    </div>
</div>

<div class="two-column-charts">
    <?php
    // Status das cobranças
    $status_cobrancas = "SELECT 
        status,
        COUNT(*) as quantidade,
        SUM(valor_total) as valor_total
        FROM cobrancas_aluguel
        WHERE mes_referencia BETWEEN DATE_FORMAT(?, '%Y-%m') AND DATE_FORMAT(?, '%Y-%m')
        GROUP BY status";
    
    $stmt = $db->prepare($status_cobrancas);
    $stmt->execute([$data_inicio, $data_fim]);
    $dados_status_cob = $stmt->fetchAll();
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Status das Cobranças</div>
        <div class="chart-subtitle">Distribuição por status</div>
        <div class="chart-wrapper">
            <canvas id="chartStatusCobrancas"></canvas>
        </div>
    </div>
    
    <?php
    // Evolução de contratos
    $evolucao_contratos = "SELECT 
        DATE_FORMAT(data_inicio, '%Y-%m') as mes,
        COUNT(*) as novos_contratos
        FROM contratos_aluguel
        WHERE data_inicio BETWEEN DATE_SUB(?, INTERVAL 12 MONTH) AND ?
        GROUP BY mes
        ORDER BY mes";
    
    $stmt = $db->prepare($evolucao_contratos);
    $stmt->execute([$data_fim, $data_fim]);
    $dados_evolucao_cont = $stmt->fetchAll();
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Novos Contratos - Últimos 12 Meses</div>
        <div class="chart-subtitle">Quantidade de novos contratos por mês</div>
        <div class="chart-wrapper">
            <canvas id="chartNovosContratos"></canvas>
        </div>
    </div>
</div>

<?php
// Contratos por valor
$faixas_valor = "SELECT 
    CASE 
        WHEN valor_aluguel < 1000 THEN 'Até R$ 1.000'
        WHEN valor_aluguel < 2000 THEN 'R$ 1.000 - R$ 2.000'
        WHEN valor_aluguel < 3000 THEN 'R$ 2.000 - R$ 3.000'
        WHEN valor_aluguel < 5000 THEN 'R$ 3.000 - R$ 5.000'
        ELSE 'Acima de R$ 5.000'
    END as faixa,
    COUNT(*) as quantidade
    FROM contratos_aluguel
    WHERE status = 'ativo'
    GROUP BY faixa
    ORDER BY MIN(valor_aluguel)";

$stmt = $db->query($faixas_valor);
$dados_faixas = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Distribuição de Contratos por Faixa de Valor</div>
    <div class="chart-subtitle">Aluguéis ativos agrupados por valor</div>
    <div class="chart-wrapper">
        <canvas id="chartFaixasValor"></canvas>
    </div>
</div>

<?php
// Top 10 propriedades com maior receita
$top_imoveis = "SELECT 
    p.codigo,
    p.endereco,
    p.numero,
    ca.valor_aluguel,
    COUNT(cob.id) as num_pagamentos,
    SUM(cob.valor_total) as receita_total
    FROM propriedades p
    JOIN contratos_aluguel ca ON p.id = ca.propriedade_id AND ca.status = 'ativo'
    LEFT JOIN cobrancas_aluguel cob ON ca.id = cob.contrato_aluguel_id 
        AND cob.status = 'paga' 
        AND cob.data_pagamento BETWEEN ? AND ?
    GROUP BY p.id, ca.id
    ORDER BY receita_total DESC
    LIMIT 10";

$stmt = $db->prepare($top_imoveis);
$stmt->execute([$data_inicio, $data_fim]);
$top_imoveis_data = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Top 10 Imóveis com Maior Receita no Período</div>
    <div class="chart-subtitle">Imóveis mais rentáveis</div>
    <div class="chart-wrapper">
        <canvas id="chartTopImoveis"></canvas>
    </div>
</div>

<script>
// Gráfico Receitas de Aluguéis
new Chart(document.getElementById('chartReceitasAlugueis'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels_rec_mes); ?>,
        datasets: [{
            label: 'Receita Total (R$)',
            data: <?php echo json_encode($valores_rec_mes); ?>,
            backgroundColor: 'rgba(16, 185, 129, 0.8)',
            yAxisID: 'y'
        }, {
            label: 'Quantidade de Pagamentos',
            data: <?php echo json_encode($qtd_rec_mes); ?>,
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
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        if (context.datasetIndex === 0) {
                            return 'Receita: ' + formatarMoeda(context.parsed.y);
                        } else {
                            return 'Quantidade: ' + context.parsed.y + ' pagamentos';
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

// Gráfico Status Cobranças
const statusColors = {
    'paga': 'rgba(16, 185, 129, 0.8)',
    'pendente': 'rgba(245, 158, 11, 0.8)',
    'enviada': 'rgba(59, 130, 246, 0.8)',
    'atrasada': 'rgba(239, 68, 68, 0.8)',
    'cancelada': 'rgba(107, 114, 128, 0.8)'
};

new Chart(document.getElementById('chartStatusCobrancas'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map('ucfirst', array_column($dados_status_cob, 'status'))); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_status_cob, 'quantidade')); ?>,
            backgroundColor: <?php echo json_encode(array_map(function($s) use ($statusColors) {
                return $statusColors[$s['status']] ?? 'rgba(107, 114, 128, 0.8)';
            }, $dados_status_cob)); ?>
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

// Gráfico Novos Contratos
new Chart(document.getElementById('chartNovosContratos'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($d) {
            return date('m/Y', strtotime($d['mes'] . '-01'));
        }, $dados_evolucao_cont)); ?>,
        datasets: [{
            label: 'Novos Contratos',
            data: <?php echo json_encode(array_column($dados_evolucao_cont, 'novos_contratos')); ?>,
            borderColor: 'rgba(139, 92, 246, 1)',
            backgroundColor: 'rgba(139, 92, 246, 0.2)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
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

// Gráfico Faixas de Valor
new Chart(document.getElementById('chartFaixasValor'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($dados_faixas, 'faixa')); ?>,
        datasets: [{
            label: 'Quantidade de Contratos',
            data: <?php echo json_encode(array_column($dados_faixas, 'quantidade')); ?>,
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

// Gráfico Top Imóveis
new Chart(document.getElementById('chartTopImoveis'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($im) {
            return $im['codigo'] . ' - ' . substr($im['endereco'], 0, 15);
        }, $top_imoveis_data)); ?>,
        datasets: [{
            label: 'Receita Total',
            data: <?php echo json_encode(array_column($top_imoveis_data, 'receita_total')); ?>,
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
