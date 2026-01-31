<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();
$tipo_relatorio = $_GET['tipo'] ?? 'dashboard';
$periodo = $_GET['periodo'] ?? 'mes_atual';
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');

// Calcular período
switch($periodo) {
    case 'hoje':
        $data_inicio = $data_fim = date('Y-m-d');
        break;
    case 'semana':
        $data_inicio = date('Y-m-d', strtotime('-7 days'));
        $data_fim = date('Y-m-d');
        break;
    case 'mes_atual':
        $data_inicio = date('Y-m-01');
        $data_fim = date('Y-m-t');
        break;
    case 'mes_anterior':
        $data_inicio = date('Y-m-01', strtotime('first day of last month'));
        $data_fim = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'ano_atual':
        $data_inicio = date('Y-01-01');
        $data_fim = date('Y-12-31');
        break;
    case 'personalizado':
        // Usa as datas fornecidas
        break;
}

$page_title = 'Relatórios e Análises';
include __DIR__ . '/../includes/header.php';
?>

<style>
.report-nav {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.report-nav .btn {
    flex: 1;
    min-width: 150px;
}

.report-nav .btn.active {
    background-color: #1e40af;
    color: white;
}

.period-selector {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.period-selector form {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.chart-container {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.chart-wrapper {
    position: relative;
    height: 400px;
    margin-top: 20px;
}

.chart-title {
    font-size: 18px;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chart-subtitle {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 15px;
}

.report-actions {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    border-left: 4px solid;
}

.summary-card.positive {
    border-color: #10b981;
}

.summary-card.negative {
    border-color: #ef4444;
}

.summary-card.neutral {
    border-color: #3b82f6;
}

.summary-card.warning {
    border-color: #f59e0b;
}

.summary-label {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 5px;
}

.summary-value {
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 5px;
}

.summary-trend {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.summary-trend.up {
    color: #10b981;
}

.summary-trend.down {
    color: #ef4444;
}

.two-column-charts {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.table-report {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

@media print {
    .report-nav, .period-selector, .report-actions, .btn {
        display: none !important;
    }
    
    .chart-container, .table-report {
        page-break-inside: avoid;
        box-shadow: none;
        border: 1px solid #e5e7eb;
    }
}

.loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.loading-overlay.active {
    display: flex;
}

.loading-spinner {
    background: white;
    padding: 30px;
    border-radius: 8px;
    text-align: center;
}
</style>

<div class="page-header">
    <h1><i class="fas fa-chart-line"></i> <?php echo $page_title; ?></h1>
</div>

<div class="report-nav">
    <a href="?tipo=dashboard" class="btn <?php echo $tipo_relatorio === 'dashboard' ? 'active' : 'btn-secondary'; ?>">
        <i class="fas fa-tachometer-alt"></i> Dashboard Geral
    </a>
    <a href="?tipo=financeiro" class="btn <?php echo $tipo_relatorio === 'financeiro' ? 'active' : 'btn-secondary'; ?>">
        <i class="fas fa-dollar-sign"></i> Financeiro
    </a>
    <a href="?tipo=alugueis" class="btn <?php echo $tipo_relatorio === 'alugueis' ? 'active' : 'btn-secondary'; ?>">
        <i class="fas fa-home"></i> Aluguéis
    </a>
    <a href="?tipo=vendas" class="btn <?php echo $tipo_relatorio === 'vendas' ? 'active' : 'btn-secondary'; ?>">
        <i class="fas fa-handshake"></i> Vendas
    </a>
    <a href="?tipo=performance" class="btn <?php echo $tipo_relatorio === 'performance' ? 'active' : 'btn-secondary'; ?>">
        <i class="fas fa-trophy"></i> Performance
    </a>
</div>

<div class="period-selector">
    <form method="GET">
        <input type="hidden" name="tipo" value="<?php echo $tipo_relatorio; ?>">
        
        <div class="form-group">
            <label>Período</label>
            <select name="periodo" id="periodoSelect" class="form-control" onchange="toggleCustomDates()">
                <option value="hoje" <?php echo $periodo === 'hoje' ? 'selected' : ''; ?>>Hoje</option>
                <option value="semana" <?php echo $periodo === 'semana' ? 'selected' : ''; ?>>Últimos 7 dias</option>
                <option value="mes_atual" <?php echo $periodo === 'mes_atual' ? 'selected' : ''; ?>>Mês Atual</option>
                <option value="mes_anterior" <?php echo $periodo === 'mes_anterior' ? 'selected' : ''; ?>>Mês Anterior</option>
                <option value="ano_atual" <?php echo $periodo === 'ano_atual' ? 'selected' : ''; ?>>Ano Atual</option>
                <option value="personalizado" <?php echo $periodo === 'personalizado' ? 'selected' : ''; ?>>Personalizado</option>
            </select>
        </div>
        
        <div id="customDates" style="display: <?php echo $periodo === 'personalizado' ? 'flex' : 'none'; ?>; gap: 15px;">
            <div class="form-group">
                <label>Data Início</label>
                <input type="date" name="data_inicio" value="<?php echo $data_inicio; ?>" class="form-control">
            </div>
            
            <div class="form-group">
                <label>Data Fim</label>
                <input type="date" name="data_fim" value="<?php echo $data_fim; ?>" class="form-control">
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary" style="margin-top: 24px;">
            <i class="fas fa-filter"></i> Aplicar
        </button>
    </form>
</div>

<div class="report-actions">
    <button onclick="window.print()" class="btn btn-secondary">
        <i class="fas fa-print"></i> Imprimir
    </button>
    <button onclick="exportarPDF()" class="btn btn-secondary">
        <i class="fas fa-file-pdf"></i> Exportar PDF
    </button>
    <button onclick="enviarEmail()" class="btn btn-secondary">
        <i class="fas fa-envelope"></i> Enviar por E-mail
    </button>
    <button onclick="exportarExcel()" class="btn btn-secondary">
        <i class="fas fa-file-excel"></i> Exportar Excel
    </button>
</div>

<?php include __DIR__ . '/relatorios_' . $tipo_relatorio . '.php'; ?>

<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <i class="fas fa-spinner fa-spin fa-3x" style="color: #2563eb;"></i>
        <p style="margin-top: 15px;">Processando...</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>

<script>
// Configurações globais do Chart.js
Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
Chart.defaults.color = '#6b7280';
Chart.defaults.plugins.legend.display = true;
Chart.defaults.plugins.legend.position = 'bottom';

// Cores padrão para os gráficos
const colors = {
    primary: '#2563eb',
    success: '#10b981',
    danger: '#ef4444',
    warning: '#f59e0b',
    info: '#3b82f6',
    purple: '#8b5cf6',
    pink: '#ec4899',
    indigo: '#6366f1'
};

const gradientColors = [
    'rgba(37, 99, 235, 0.8)',
    'rgba(16, 185, 129, 0.8)',
    'rgba(239, 68, 68, 0.8)',
    'rgba(245, 158, 11, 0.8)',
    'rgba(139, 92, 246, 0.8)',
    'rgba(236, 72, 153, 0.8)',
    'rgba(99, 102, 241, 0.8)',
    'rgba(34, 197, 94, 0.8)'
];

function toggleCustomDates() {
    const periodo = document.getElementById('periodoSelect').value;
    const customDates = document.getElementById('customDates');
    customDates.style.display = periodo === 'personalizado' ? 'flex' : 'none';
}

function enviarEmail() {
    const email = prompt('Digite o e-mail de destino:');
    if (!email) return;
    
    document.getElementById('loadingOverlay').classList.add('active');
    
    const params = new URLSearchParams(window.location.search);
    params.set('enviar_email', email);
    
    fetch('relatorios_email.php?' + params.toString())
        .then(response => response.json())
        .then(data => {
            document.getElementById('loadingOverlay').classList.remove('active');
            if (data.sucesso) {
                alert('Relatório enviado com sucesso para ' + email);
            } else {
                alert('Erro ao enviar e-mail: ' + data.erro);
            }
        })
        .catch(error => {
            document.getElementById('loadingOverlay').classList.remove('active');
            alert('Erro ao enviar e-mail: ' + error);
        });
}

function exportarPDF() {
    document.getElementById('loadingOverlay').classList.add('active');
    
    const params = new URLSearchParams(window.location.search);
    params.set('exportar_pdf', '1');
    
    window.location.href = 'relatorios_pdf.php?' + params.toString();
    
    setTimeout(() => {
        document.getElementById('loadingOverlay').classList.remove('active');
    }, 2000);
}

function exportarExcel() {
    document.getElementById('loadingOverlay').classList.add('active');
    
    const params = new URLSearchParams(window.location.search);
    params.set('exportar_excel', '1');
    
    window.location.href = 'relatorios_excel.php?' + params.toString();
    
    setTimeout(() => {
        document.getElementById('loadingOverlay').classList.remove('active');
    }, 2000);
}

// Formatar moeda
function formatarMoeda(valor) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(valor);
}

// Formatar número
function formatarNumero(valor) {
    return new Intl.NumberFormat('pt-BR').format(valor);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
