<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

// Buscar pendências do sistema
$hoje = date('Y-m-d');

// Comissões pendentes e atrasadas
$stmt = $db->query("SELECT COUNT(*) as total FROM comissoes WHERE status = 'pendente' AND data_vencimento < '$hoje'");
$comissoes_atrasadas = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM comissoes WHERE status = 'pendente' AND data_vencimento >= '$hoje'");
$comissoes_pendentes = $stmt->fetch()['total'];

// Transações financeiras atrasadas
$stmt = $db->query("SELECT COUNT(*) as total FROM transacoes_financeiras WHERE status = 'pendente' AND data_vencimento < '$hoje'");
$transacoes_atrasadas = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM transacoes_financeiras WHERE status = 'pendente' AND data_vencimento >= '$hoje'");
$transacoes_pendentes = $stmt->fetch()['total'];

// Contratos de aluguel próximos ao vencimento (30 dias)
$data_limite = date('Y-m-d', strtotime('+30 days'));
$stmt = $db->query("SELECT COUNT(*) as total FROM contratos_aluguel WHERE status = 'ativo' AND data_fim BETWEEN '$hoje' AND '$data_limite'");
$contratos_vencendo = $stmt->fetch()['total'];

// Agendamentos de hoje não confirmados
$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE DATE(data_hora) = '$hoje' AND status IN ('agendado')");
$agendamentos_hoje = $stmt->fetch()['total'];

// Agendamentos próximos (próximas 24 horas)
$agora = date('Y-m-d H:i:s');
$proximas_24h = date('Y-m-d H:i:s', strtotime('+24 hours'));
$stmt = $db->query("SELECT COUNT(*) as total FROM agendamentos WHERE data_hora BETWEEN '$agora' AND '$proximas_24h' AND status IN ('agendado', 'confirmado')");
$agendamentos_proximos = $stmt->fetch()['total'];

// Últimas comissões pendentes
$stmt = $db->prepare("SELECT c.*, u.nome as corretor_nome, 
                      ca.numero_contrato as contrato_aluguel, cv.numero_contrato as contrato_venda
                      FROM comissoes c
                      JOIN usuarios u ON c.corretor_id = u.id
                      LEFT JOIN contratos_aluguel ca ON c.contrato_aluguel_id = ca.id
                      LEFT JOIN contratos_venda cv ON c.contrato_venda_id = cv.id
                      WHERE c.status = 'pendente'
                      ORDER BY c.data_vencimento ASC
                      LIMIT 10");
$stmt->execute();
$ultimas_comissoes = $stmt->fetchAll();

// Últimas transações pendentes
$stmt = $db->prepare("SELECT t.*, c.nome as cliente_nome, p.codigo as propriedade_codigo
                      FROM transacoes_financeiras t
                      LEFT JOIN clientes c ON t.cliente_id = c.id
                      LEFT JOIN propriedades p ON t.propriedade_id = p.id
                      WHERE t.status = 'pendente'
                      ORDER BY t.data_vencimento ASC
                      LIMIT 10");
$stmt->execute();
$ultimas_transacoes = $stmt->fetchAll();

// Contratos próximos ao vencimento
$stmt = $db->prepare("SELECT ca.*, c.nome as cliente_nome, p.endereco, p.numero
                      FROM contratos_aluguel ca
                      JOIN clientes c ON ca.cliente_id = c.id
                      JOIN propriedades p ON ca.propriedade_id = p.id
                      WHERE ca.status = 'ativo' AND ca.data_fim BETWEEN ? AND ?
                      ORDER BY ca.data_fim ASC");
$stmt->execute([$hoje, $data_limite]);
$contratos_vencendo_lista = $stmt->fetchAll();

// Agendamentos de hoje
$stmt = $db->prepare("SELECT a.*, u.nome as corretor_nome, c.nome as cliente_nome_bd
                      FROM agendamentos a
                      JOIN usuarios u ON a.usuario_id = u.id
                      LEFT JOIN clientes c ON a.cliente_id = c.id
                      WHERE DATE(a.data_hora) = ?
                      ORDER BY a.data_hora ASC");
$stmt->execute([$hoje]);
$agendamentos_hoje_lista = $stmt->fetchAll();
$contratos_vencendo_lista = $stmt->fetchAll();

$page_title = 'Alertas e Pendências';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-bell"></i> Alertas e Pendências do Sistema</h1>
</div>

<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #ef4444;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Comissões Atrasadas</div>
            <div class="stat-value" style="color: #ef4444;"><?php echo $comissoes_atrasadas; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #f59e0b;">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Comissões Pendentes</div>
            <div class="stat-value" style="color: #f59e0b;"><?php echo $comissoes_pendentes; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #ef4444;">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Transações Atrasadas</div>
            <div class="stat-value" style="color: #ef4444;"><?php echo $transacoes_atrasadas; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #f59e0b;">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Transações Pendentes</div>
            <div class="stat-value" style="color: #f59e0b;"><?php echo $transacoes_pendentes; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #3b82f6;">
            <i class="fas fa-file-contract"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Contratos Vencendo (30d)</div>
            <div class="stat-value" style="color: #3b82f6;"><?php echo $contratos_vencendo; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #ef4444;">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Compromissos Hoje</div>
            <div class="stat-value" style="color: #ef4444;"><?php echo $agendamentos_hoje; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: #f59e0b;">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Próximas 24 horas</div>
            <div class="stat-value" style="color: #f59e0b;"><?php echo $agendamentos_proximos; ?></div>
        </div>
    </div>
</div>

<?php if (!empty($agendamentos_hoje_lista)): ?>
<div class="card" style="margin-top: 30px;">
    <h2><i class="fas fa-calendar-check"></i> Compromissos de Hoje</h2>
    <p style="color: #6b7280; margin-bottom: 20px;">Agendamentos que precisam de atenção</p>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Horário</th>
                <th>Tipo</th>
                <th>Título</th>
                <th>Cliente</th>
                <th>Corretor</th>
                <th>Status</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($agendamentos_hoje_lista as $ag): ?>
                <tr>
                    <td><?php echo date('H:i', strtotime($ag['data_hora'])); ?></td>
                    <td>
                        <?php
                        $tipo_labels = [
                            'visita_propriedade' => '<i class="fas fa-home"></i> Propriedade',
                            'visita_loja' => '<i class="fas fa-store"></i> Loja',
                            'visita_imovel_proprietario' => '<i class="fas fa-handshake"></i> Captação'
                        ];
                        echo $tipo_labels[$ag['tipo']] ?? $ag['tipo'];
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($ag['titulo']); ?></td>
                    <td><?php echo htmlspecialchars($ag['cliente_nome'] ?: $ag['cliente_nome_bd'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($ag['corretor_nome']); ?></td>
                    <td>
                        <?php
                        $status_badges = [
                            'agendado' => '<span class="badge bg-warning">Aguardando</span>',
                            'confirmado' => '<span class="badge bg-success">Confirmado</span>',
                            'realizado' => '<span class="badge bg-primary">Realizado</span>',
                            'cancelado' => '<span class="badge bg-danger">Cancelado</span>'
                        ];
                        echo $status_badges[$ag['status']] ?? $ag['status'];
                        ?>
                    </td>
                    <td>
                        <a href="agendamentos.php?acao=editar&id=<?php echo $ag['id']; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-eye"></i> Ver
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($contratos_vencendo_lista)): ?>
<div class="card" style="margin-top: 30px;">
    <h2><i class="fas fa-calendar-times"></i> Contratos Próximos ao Vencimento</h2>
    <p style="color: #6b7280; margin-bottom: 20px;">Contratos que vencem nos próximos 30 dias</p>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Número</th>
                <th>Cliente</th>
                <th>Propriedade</th>
                <th>Início</th>
                <th>Vencimento</th>
                <th>Dias Restantes</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contratos_vencendo_lista as $contrato): 
                $dias_restantes = (strtotime($contrato['data_fim']) - strtotime($hoje)) / 86400;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($contrato['numero_contrato']); ?></td>
                    <td><?php echo htmlspecialchars($contrato['cliente_nome']); ?></td>
                    <td><?php echo htmlspecialchars($contrato['endereco']) . ', ' . htmlspecialchars($contrato['numero']); ?></td>
                    <td><?php echo formatar_data($contrato['data_inicio']); ?></td>
                    <td><?php echo formatar_data($contrato['data_fim']); ?></td>
                    <td>
                        <span class="badge" style="background-color: <?php echo $dias_restantes <= 7 ? '#ef4444' : '#f59e0b'; ?>;">
                            <?php echo round($dias_restantes); ?> dias
                        </span>
                    </td>
                    <td class="actions">
                        <a href="contratos_aluguel.php?acao=editar&id=<?php echo $contrato['id']; ?>" class="btn btn-sm btn-info" title="Ver Contrato">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($ultimas_comissoes)): ?>
<div class="card" style="margin-top: 30px;">
    <h2><i class="fas fa-percentage"></i> Comissões Pendentes</h2>
    <p style="color: #6b7280; margin-bottom: 20px;">Comissões que aguardam pagamento</p>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Corretor</th>
                <th>Tipo</th>
                <th>Contrato</th>
                <th>Valor</th>
                <th>Vencimento</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ultimas_comissoes as $com): 
                $atrasada = $com['data_vencimento'] < $hoje;
            ?>
                <tr style="<?php echo $atrasada ? 'background-color: #fee2e2;' : ''; ?>">
                    <td><?php echo htmlspecialchars($com['corretor_nome']); ?></td>
                    <td><span class="badge"><?php echo ucfirst($com['tipo']); ?></span></td>
                    <td>
                        <?php if ($com['contrato_aluguel']): ?>
                            <?php echo htmlspecialchars($com['contrato_aluguel']); ?>
                        <?php elseif ($com['contrato_venda']): ?>
                            <?php echo htmlspecialchars($com['contrato_venda']); ?>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight: bold; color: #10b981;">
                        <?php echo formatar_dinheiro($com['valor_comissao']); ?>
                    </td>
                    <td>
                        <?php echo formatar_data($com['data_vencimento']); ?>
                        <?php if ($atrasada): ?>
                            <span class="badge" style="background-color: #ef4444; margin-left: 5px;">ATRASADA</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge" style="background-color: #f59e0b;">Pendente</span></td>
                    <td class="actions">
                        <a href="comissoes.php?acao=editar&id=<?php echo $com['id']; ?>" class="btn btn-sm btn-info" title="Ver Comissão">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 15px; text-align: right;">
        <a href="comissoes.php" class="btn btn-secondary">Ver Todas as Comissões</a>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($ultimas_transacoes)): ?>
<div class="card" style="margin-top: 30px;">
    <h2><i class="fas fa-money-check-alt"></i> Transações Financeiras Pendentes</h2>
    <p style="color: #6b7280; margin-bottom: 20px;">Transações que aguardam pagamento</p>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Tipo</th>
                <th>Categoria</th>
                <th>Descrição</th>
                <th>Cliente</th>
                <th>Valor</th>
                <th>Vencimento</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ultimas_transacoes as $t): 
                $atrasada = $t['data_vencimento'] < $hoje;
            ?>
                <tr style="<?php echo $atrasada ? 'background-color: #fee2e2;' : ''; ?>">
                    <td>
                        <span class="badge" style="background-color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>;">
                            <?php echo $t['tipo'] === 'entrada' ? 'Entrada' : 'Saída'; ?>
                        </span>
                    </td>
                    <td><?php echo ucfirst($t['categoria']); ?></td>
                    <td><?php echo htmlspecialchars($t['descricao']); ?></td>
                    <td><?php echo $t['cliente_nome'] ? htmlspecialchars($t['cliente_nome']) : '-'; ?></td>
                    <td style="font-weight: bold; color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>;">
                        <?php echo formatar_dinheiro($t['valor']); ?>
                    </td>
                    <td>
                        <?php echo formatar_data($t['data_vencimento']); ?>
                        <?php if ($atrasada): ?>
                            <span class="badge" style="background-color: #ef4444; margin-left: 5px;">ATRASADA</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="financeiro.php?acao=editar&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-info" title="Ver Transação">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 15px; text-align: right;">
        <a href="financeiro.php?acao=listar" class="btn btn-secondary">Ver Todas as Transações</a>
    </div>
</div>
<?php endif; ?>

<?php if (empty($ultimas_comissoes) && empty($ultimas_transacoes) && empty($contratos_vencendo_lista)): ?>
<div class="card" style="margin-top: 30px; text-align: center; padding: 60px 20px;">
    <i class="fas fa-check-circle" style="font-size: 80px; color: #10b981; margin-bottom: 20px;"></i>
    <h2 style="color: #10b981; margin-bottom: 10px;">Tudo em Ordem!</h2>
    <p style="color: #6b7280; font-size: 16px;">Não há pendências ou alertas no momento.</p>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
