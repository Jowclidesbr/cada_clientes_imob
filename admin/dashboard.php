<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

// Buscar estatísticas
$stats = [];

// Total de clientes
$stmt = $db->query("SELECT COUNT(*) as total FROM clientes");
$stats['total_clientes'] = $stmt->fetch()['total'];

// Total de propriedades
$stmt = $db->query("SELECT COUNT(*) as total FROM propriedades");
$stats['total_propriedades'] = $stmt->fetch()['total'];

// Propriedades disponíveis
$stmt = $db->query("SELECT COUNT(*) as total FROM propriedades WHERE status = 'disponivel'");
$stats['propriedades_disponiveis'] = $stmt->fetch()['total'];

// Contratos ativos de aluguel
$stmt = $db->query("SELECT COUNT(*) as total FROM contratos_aluguel WHERE status = 'ativo'");
$stats['contratos_ativos'] = $stmt->fetch()['total'];

// Receita do mês
$stmt = $db->query("SELECT SUM(valor) as total FROM transacoes_financeiras 
                    WHERE tipo = 'entrada' AND status = 'pago' 
                    AND MONTH(data_pagamento) = MONTH(CURRENT_DATE) 
                    AND YEAR(data_pagamento) = YEAR(CURRENT_DATE)");
$stats['receita_mes'] = $stmt->fetch()['total'] ?? 0;

// Despesas do mês
$stmt = $db->query("SELECT SUM(valor) as total FROM transacoes_financeiras 
                    WHERE tipo = 'saida' AND status = 'pago' 
                    AND MONTH(data_pagamento) = MONTH(CURRENT_DATE) 
                    AND YEAR(data_pagamento) = YEAR(CURRENT_DATE)");
$stats['despesas_mes'] = $stmt->fetch()['total'] ?? 0;

// Pendências financeiras
$stmt = $db->query("SELECT COUNT(*) as total FROM transacoes_financeiras WHERE status = 'pendente'");
$stats['pendencias'] = $stmt->fetch()['total'];

// Agendamentos de hoje
$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos 
                    WHERE DATE(data_hora) = CURDATE() 
                    AND status IN ('agendado', 'confirmado')");
$stats['agendamentos_hoje'] = $stmt->fetch()['total'];

// Agendamentos do mês
$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos 
                    WHERE MONTH(data_hora) = MONTH(CURRENT_DATE) 
                    AND YEAR(data_hora) = YEAR(CURRENT_DATE)");
$stats['agendamentos_mes'] = $stmt->fetch()['total'];

$page_title = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Bem-vindo, <?php echo $_SESSION['usuario_nome']; ?>!</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #3498db;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total_clientes']; ?></h3>
                <p>Total de Clientes</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #2ecc71;">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total_propriedades']; ?></h3>
                <p>Total de Propriedades</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #f39c12;">
                <i class="fas fa-home"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['propriedades_disponiveis']; ?></h3>
                <p>Propriedades Disponíveis</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #9b59b6;">
                <i class="fas fa-file-contract"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['contratos_ativos']; ?></h3>
                <p>Contratos Ativos</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #27ae60;">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo formatar_dinheiro($stats['receita_mes']); ?></h3>
                <p>Receita do Mês</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #e74c3c;">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo formatar_dinheiro($stats['despesas_mes']); ?></h3>
                <p>Despesas do Mês</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #e67e22;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['pendencias']; ?></h3>
                <p>Pendências Financeiras</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #1abc9c;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo formatar_dinheiro($stats['receita_mes'] - $stats['despesas_mes']); ?></h3>
                <p>Saldo do Mês</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #667eea;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['agendamentos_hoje']; ?></h3>
                <p>Compromissos Hoje</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #764ba2;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['agendamentos_mes']; ?></h3>
                <p>Agendamentos do Mês</p>
            </div>
        </div>
    </div>
    
    <div class="dashboard-grid">
        <div class="dashboard-card">
            <h2>Ações Rápidas</h2>
            <div class="quick-actions">
                <a href="clientes.php?acao=novo" class="quick-action-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Novo Cliente</span>
                </a>
                <a href="propriedades.php?acao=novo" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Nova Propriedade</span>
                </a>
                <a href="contratos_aluguel.php?acao=novo" class="quick-action-btn">
                    <i class="fas fa-file-signature"></i>
                    <span>Novo Contrato</span>
                </a>
                <a href="agendamentos.php?acao=novo" class="quick-action-btn">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Novo Agendamento</span>
                </a>
                <a href="financeiro.php?acao=novo" class="quick-action-btn">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Nova Transação</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
