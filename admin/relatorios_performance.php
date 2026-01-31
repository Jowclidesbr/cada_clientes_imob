<?php
// Relatório de Performance e Análises Avançadas

// Performance por corretor
$performance_corretor = "SELECT 
    u.nome as corretor,
    COUNT(DISTINCT cv.id) as num_vendas,
    COALESCE(SUM(cv.valor_venda), 0) as total_vendido,
    COALESCE(SUM(com.valor_comissao), 0) as comissoes_recebidas,
    AVG(cv.valor_venda) as ticket_medio,
    COUNT(DISTINCT ca.id) as alugueis_gerenciados
    FROM usuarios u
    LEFT JOIN contratos_venda cv ON u.id = cv.corretor_id 
        AND cv.data_venda BETWEEN ? AND ? 
        AND cv.status = 'concluido'
    LEFT JOIN comissoes com ON u.id = com.usuario_id 
        AND com.data_pagamento BETWEEN ? AND ?
        AND com.status = 'pago'
    LEFT JOIN contratos_aluguel ca ON u.id = ca.corretor_id
        AND ca.status = 'ativo'
    WHERE u.perfil IN ('corretor', 'gerente', 'admin')
    GROUP BY u.id
    ORDER BY total_vendido DESC";

$stmt = $db->prepare($performance_corretor);
$stmt->execute([$data_inicio, $data_fim, $data_inicio, $data_fim]);
$performance_dados = $stmt->fetchAll();

// Calcular totais
$total_vendas_geral = array_sum(array_column($performance_dados, 'total_vendido'));
$total_comissoes_geral = array_sum(array_column($performance_dados, 'comissoes_recebidas'));
?>

<div class="stats-summary">
    <div class="summary-card positive">
        <div class="summary-label">Total Vendido pela Equipe</div>
        <div class="summary-value" style="color: #10b981;">
            <?php echo formatar_dinheiro($total_vendas_geral); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-users"></i> Performance coletiva
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Total em Comissões</div>
        <div class="summary-value" style="color: #8b5cf6;">
            <?php echo formatar_dinheiro($total_comissoes_geral); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-hand-holding-usd"></i> Pagamentos realizados
        </div>
    </div>
    
    <div class="summary-card neutral">
        <div class="summary-label">Número de Corretores Ativos</div>
        <div class="summary-value" style="color: #3b82f6;">
            <?php echo count($performance_dados); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-user-tie"></i> Equipe de vendas
        </div>
    </div>
    
    <?php
    // Melhor corretor
    $melhor_corretor = $performance_dados[0] ?? null;
    if ($melhor_corretor):
    ?>
    <div class="summary-card positive">
        <div class="summary-label">Melhor Corretor do Período</div>
        <div class="summary-value" style="color: #10b981; font-size: 20px;">
            <?php echo htmlspecialchars($melhor_corretor['corretor']); ?>
        </div>
        <div class="summary-trend">
            <i class="fas fa-trophy"></i> <?php echo formatar_dinheiro($melhor_corretor['total_vendido']); ?> vendido
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="chart-container">
    <div class="chart-title">Ranking de Performance por Corretor</div>
    <div class="chart-subtitle">Total vendido por cada membro da equipe</div>
    <div class="chart-wrapper">
        <canvas id="chartPerformanceCorretor"></canvas>
    </div>
</div>

<?php
// ROI por tipo de imóvel
$roi_tipo_imovel = "SELECT 
    p.tipo,
    COUNT(DISTINCT cv.id) as num_vendas,
    AVG(cv.valor_venda) as valor_medio_venda,
    COUNT(DISTINCT ca.id) as num_alugueis,
    AVG(ca.valor_aluguel) as valor_medio_aluguel
    FROM propriedades p
    LEFT JOIN contratos_venda cv ON p.id = cv.propriedade_id 
        AND cv.data_venda BETWEEN ? AND ?
        AND cv.status = 'concluido'
    LEFT JOIN contratos_aluguel ca ON p.id = ca.propriedade_id 
        AND ca.status = 'ativo'
    GROUP BY p.tipo
    ORDER BY num_vendas DESC, num_alugueis DESC";

$stmt = $db->prepare($roi_tipo_imovel);
$stmt->execute([$data_inicio, $data_fim]);
$dados_roi_tipo = $stmt->fetchAll();

$tipos_imovel_map = [
    'apartamento' => 'Apartamento',
    'casa' => 'Casa',
    'comercial' => 'Comercial',
    'terreno' => 'Terreno',
    'chacara' => 'Chácara'
];
?>

<div class="two-column-charts">
    <div class="chart-container">
        <div class="chart-title">Performance por Tipo de Imóvel - Vendas</div>
        <div class="chart-subtitle">Quantidade de vendas por tipo</div>
        <div class="chart-wrapper">
            <canvas id="chartTipoImovelVendas"></canvas>
        </div>
    </div>
    
    <div class="chart-container">
        <div class="chart-title">Performance por Tipo de Imóvel - Aluguéis</div>
        <div class="chart-subtitle">Quantidade de aluguéis ativos por tipo</div>
        <div class="chart-wrapper">
            <canvas id="chartTipoImovelAlugueis"></canvas>
        </div>
    </div>
</div>

<?php
// Taxa de ocupação
$taxa_ocupacao = "SELECT 
    p.tipo,
    COUNT(*) as total_imoveis,
    SUM(CASE WHEN p.status = 'alugado' THEN 1 ELSE 0 END) as imoveis_alugados,
    SUM(CASE WHEN p.status = 'vendido' THEN 1 ELSE 0 END) as imoveis_vendidos,
    SUM(CASE WHEN p.status = 'disponivel' THEN 1 ELSE 0 END) as imoveis_disponiveis
    FROM propriedades p
    GROUP BY p.tipo";

$stmt = $db->query($taxa_ocupacao);
$dados_ocupacao = $stmt->fetchAll();
?>

<div class="chart-container">
    <div class="chart-title">Taxa de Ocupação por Tipo de Imóvel</div>
    <div class="chart-subtitle">Status de ocupação dos imóveis cadastrados</div>
    <div class="chart-wrapper">
        <canvas id="chartTaxaOcupacao"></canvas>
    </div>
</div>

<?php
// Sazonalidade - Melhor mês para vendas
$sazonalidade = "SELECT 
    MONTH(data_venda) as mes,
    COUNT(*) as num_vendas,
    SUM(valor_venda) as total_vendido
    FROM contratos_venda
    WHERE status = 'concluido' 
    AND YEAR(data_venda) = YEAR(CURDATE())
    GROUP BY mes
    ORDER BY mes";

$stmt = $db->query($sazonalidade);
$dados_sazonalidade = $stmt->fetchAll();

$meses_nome = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
$labels_sazonalidade = [];
$valores_sazonalidade = [];

// Preencher todos os meses
for ($m = 1; $m <= 12; $m++) {
    $labels_sazonalidade[] = $meses_nome[$m];
    $found = false;
    foreach ($dados_sazonalidade as $saz) {
        if ($saz['mes'] == $m) {
            $valores_sazonalidade[] = $saz['num_vendas'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $valores_sazonalidade[] = 0;
    }
}
?>

<div class="chart-container">
    <div class="chart-title">Sazonalidade de Vendas - Ano Atual</div>
    <div class="chart-subtitle">Identificação de melhores meses para vendas</div>
    <div class="chart-wrapper">
        <canvas id="chartSazonalidade"></canvas>
    </div>
</div>

<?php
// Funil de vendas (se houver dados de leads)
$funil_vendas = "SELECT 
    COUNT(DISTINCT CASE WHEN status IN ('em_andamento', 'escritura', 'concluido') THEN id END) as propostas,
    COUNT(DISTINCT CASE WHEN status = 'escritura' OR status = 'concluido' THEN id END) as escrituras,
    COUNT(DISTINCT CASE WHEN status = 'concluido' THEN id END) as concluidos
    FROM contratos_venda
    WHERE data_proposta BETWEEN ? AND ?";

$stmt = $db->prepare($funil_vendas);
$stmt->execute([$data_inicio, $data_fim]);
$dados_funil = $stmt->fetch();
?>

<div class="two-column-charts">
    <div class="chart-container">
        <div class="chart-title">Funil de Vendas</div>
        <div class="chart-subtitle">Conversão de propostas em vendas</div>
        <div class="chart-wrapper">
            <canvas id="chartFunilVendas"></canvas>
        </div>
    </div>
    
    <?php
    // Tempo médio de resposta/atendimento (baseado em contratos)
    $metricas_tempo = "SELECT 
        AVG(DATEDIFF(data_venda, data_proposta)) as tempo_medio_fechamento,
        MIN(DATEDIFF(data_venda, data_proposta)) as tempo_minimo,
        MAX(DATEDIFF(data_venda, data_proposta)) as tempo_maximo
        FROM contratos_venda
        WHERE status = 'concluido' 
        AND data_venda BETWEEN ? AND ?
        AND data_proposta IS NOT NULL
        AND DATEDIFF(data_venda, data_proposta) >= 0";
    
    $stmt = $db->prepare($metricas_tempo);
    $stmt->execute([$data_inicio, $data_fim]);
    $metricas = $stmt->fetch();
    ?>
    
    <div class="chart-container">
        <div class="chart-title">Métricas de Tempo</div>
        <div class="chart-subtitle">Análise de tempo de fechamento</div>
        <div style="padding: 20px;">
            <div style="margin-bottom: 20px;">
                <div style="color: #6b7280; font-size: 14px;">Tempo Médio de Fechamento</div>
                <div style="font-size: 32px; font-weight: bold; color: #8b5cf6;">
                    <?php echo round($metricas['tempo_medio_fechamento'] ?? 0); ?> dias
                </div>
            </div>
            <div style="display: flex; gap: 30px;">
                <div>
                    <div style="color: #6b7280; font-size: 12px;">Mais Rápido</div>
                    <div style="font-size: 20px; font-weight: bold; color: #10b981;">
                        <?php echo $metricas['tempo_minimo'] ?? 0; ?> dias
                    </div>
                </div>
                <div>
                    <div style="color: #6b7280; font-size: 12px;">Mais Lento</div>
                    <div style="font-size: 20px; font-weight: bold; color: #ef4444;">
                        <?php echo $metricas['tempo_maximo'] ?? 0; ?> dias
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabela de Performance Detalhada -->
<div class="table-report">
    <h3><i class="fas fa-chart-bar"></i> Performance Detalhada por Corretor</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Posição</th>
                    <th>Corretor</th>
                    <th>Vendas</th>
                    <th>Total Vendido</th>
                    <th>Ticket Médio</th>
                    <th>Comissões</th>
                    <th>Aluguéis Gerenciados</th>
                    <th>% do Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $posicao = 1;
                foreach ($performance_dados as $perf): 
                    $percentual = $total_vendas_geral > 0 ? 
                        ($perf['total_vendido'] / $total_vendas_geral) * 100 : 0;
                ?>
                <tr>
                    <td>
                        <?php if ($posicao == 1): ?>
                            <i class="fas fa-trophy" style="color: #fbbf24;"></i>
                        <?php elseif ($posicao == 2): ?>
                            <i class="fas fa-medal" style="color: #9ca3af;"></i>
                        <?php elseif ($posicao == 3): ?>
                            <i class="fas fa-medal" style="color: #d97706;"></i>
                        <?php endif; ?>
                        <?php echo $posicao; ?>º
                    </td>
                    <td><strong><?php echo htmlspecialchars($perf['corretor']); ?></strong></td>
                    <td><?php echo $perf['num_vendas']; ?></td>
                    <td style="color: #10b981; font-weight: bold;">
                        <?php echo formatar_dinheiro($perf['total_vendido']); ?>
                    </td>
                    <td><?php echo formatar_dinheiro($perf['ticket_medio'] ?? 0); ?></td>
                    <td style="color: #8b5cf6; font-weight: bold;">
                        <?php echo formatar_dinheiro($perf['comissoes_recebidas']); ?>
                    </td>
                    <td><?php echo $perf['alugueis_gerenciados']; ?></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="flex: 1; background: #e5e7eb; height: 20px; border-radius: 10px; overflow: hidden;">
                                <div style="background: linear-gradient(90deg, #10b981, #059669); height: 100%; width: <?php echo min(100, $percentual); ?>%;"></div>
                            </div>
                            <span style="font-weight: bold;"><?php echo number_format($percentual, 1); ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php 
                    $posicao++;
                endforeach; 
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Gráfico Performance por Corretor
new Chart(document.getElementById('chartPerformanceCorretor'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($performance_dados, 'corretor')); ?>,
        datasets: [{
            label: 'Total Vendido (R$)',
            data: <?php echo json_encode(array_column($performance_dados, 'total_vendido')); ?>,
            backgroundColor: gradientColors,
            borderWidth: 0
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
                        return 'Total: ' + formatarMoeda(context.parsed.x);
                    }
                }
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + (value / 1000).toFixed(0) + 'k';
                    }
                }
            }
        }
    }
});

// Gráfico Tipo Imóvel Vendas
new Chart(document.getElementById('chartTipoImovelVendas'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map(function($t) use ($tipos_imovel_map) {
            return $tipos_imovel_map[$t['tipo']] ?? ucfirst($t['tipo']);
        }, $dados_roi_tipo)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_roi_tipo, 'num_vendas')); ?>,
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

// Gráfico Tipo Imóvel Aluguéis
new Chart(document.getElementById('chartTipoImovelAlugueis'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map(function($t) use ($tipos_imovel_map) {
            return $tipos_imovel_map[$t['tipo']] ?? ucfirst($t['tipo']);
        }, $dados_roi_tipo)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($dados_roi_tipo, 'num_alugueis')); ?>,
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

// Gráfico Taxa de Ocupação
new Chart(document.getElementById('chartTaxaOcupacao'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($t) use ($tipos_imovel_map) {
            return $tipos_imovel_map[$t['tipo']] ?? ucfirst($t['tipo']);
        }, $dados_ocupacao)); ?>,
        datasets: [{
            label: 'Alugados',
            data: <?php echo json_encode(array_column($dados_ocupacao, 'imoveis_alugados')); ?>,
            backgroundColor: 'rgba(16, 185, 129, 0.8)'
        }, {
            label: 'Vendidos',
            data: <?php echo json_encode(array_column($dados_ocupacao, 'imoveis_vendidos')); ?>,
            backgroundColor: 'rgba(139, 92, 246, 0.8)'
        }, {
            label: 'Disponíveis',
            data: <?php echo json_encode(array_column($dados_ocupacao, 'imoveis_disponiveis')); ?>,
            backgroundColor: 'rgba(245, 158, 11, 0.8)'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: {
                stacked: true
            },
            y: {
                stacked: true,
                beginAtZero: true
            }
        }
    }
});

// Gráfico Sazonalidade
new Chart(document.getElementById('chartSazonalidade'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($labels_sazonalidade); ?>,
        datasets: [{
            label: 'Número de Vendas',
            data: <?php echo json_encode($valores_sazonalidade); ?>,
            borderColor: 'rgba(139, 92, 246, 1)',
            backgroundColor: 'rgba(139, 92, 246, 0.2)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointHoverRadius: 7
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

// Gráfico Funil de Vendas
new Chart(document.getElementById('chartFunilVendas'), {
    type: 'bar',
    data: {
        labels: ['Propostas', 'Em Escritura', 'Concluídas'],
        datasets: [{
            label: 'Quantidade',
            data: [
                <?php echo $dados_funil['propostas']; ?>,
                <?php echo $dados_funil['escrituras']; ?>,
                <?php echo $dados_funil['concluidos']; ?>
            ],
            backgroundColor: [
                'rgba(245, 158, 11, 0.8)',
                'rgba(59, 130, 246, 0.8)',
                'rgba(16, 185, 129, 0.8)'
            ]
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
</script>
