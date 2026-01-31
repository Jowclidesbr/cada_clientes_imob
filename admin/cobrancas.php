<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();
$acao = $_GET['acao'] ?? 'listar';
$mensagem = '';
$erro = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        if ($_POST['acao'] === 'gerar_manual') {
            try {
                // Executar script de geração
                $output = [];
                $return_var = 0;
                exec('/Applications/XAMPP/xamppfiles/bin/php ' . __DIR__ . '/../cron_cobrancas.php 2>&1', $output, $return_var);
                
                if ($return_var === 0) {
                    $mensagem = 'Geração de cobranças executada com sucesso! <br>' . nl2br(implode("\n", $output));
                } else {
                    $erro = 'Erro ao executar geração de cobranças: ' . implode("\n", $output);
                }
            } catch (Exception $e) {
                $erro = 'Erro: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'marcar_paga') {
            try {
                $stmt = $db->prepare("UPDATE cobrancas_aluguel SET status = 'paga', data_pagamento = CURDATE() WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensagem = 'Cobrança marcada como paga!';
            } catch (PDOException $e) {
                $erro = 'Erro ao atualizar cobrança: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'reenviar_email') {
            try {
                // Buscar dados da cobrança
                $stmt = $db->prepare("SELECT co.*, ca.numero_contrato, ca.valor_aluguel, ca.valor_condominio, ca.valor_iptu,
                                      c.nome as cliente_nome, c.email as cliente_email,
                                      p.endereco, p.numero, p.codigo as propriedade_codigo
                                      FROM cobrancas_aluguel co
                                      JOIN contratos_aluguel ca ON co.contrato_aluguel_id = ca.id
                                      JOIN clientes c ON co.cliente_id = c.id
                                      JOIN propriedades p ON co.propriedade_id = p.id
                                      WHERE co.id = ?");
                $stmt->execute([$_POST['id']]);
                $cobranca = $stmt->fetch();
                
                if ($cobranca && !empty($cobranca['cliente_email'])) {
                    // Preparar dados para envio
                    $assunto = "Cobrança de Aluguel - Vencimento " . formatar_data($cobranca['data_vencimento']);
                    $mensagem_email = gerar_html_cobranca($cobranca);
                    
                    if (enviar_email($cobranca['cliente_email'], $assunto, $mensagem_email)) {
                        $stmt_update = $db->prepare("UPDATE cobrancas_aluguel SET data_envio_email = NOW(), status = 'enviada' WHERE id = ?");
                        $stmt_update->execute([$_POST['id']]);
                        $mensagem = 'Email reenviado com sucesso!';
                    } else {
                        $erro = 'Erro ao enviar email. Verifique as configurações de email.';
                    }
                } else {
                    $erro = 'Cliente não possui email cadastrado.';
                }
            } catch (Exception $e) {
                $erro = 'Erro: ' . $e->getMessage();
            }
        }
    }
}

// Listar cobranças
$filtro = $_GET['filtro'] ?? '';
$status = $_GET['status'] ?? '';
$mes = $_GET['mes'] ?? date('Y-m');

$sql = "SELECT co.*, ca.numero_contrato, c.nome as cliente_nome, c.email as cliente_email,
        p.endereco, p.numero as prop_numero, p.codigo as propriedade_codigo
        FROM cobrancas_aluguel co
        JOIN contratos_aluguel ca ON co.contrato_aluguel_id = ca.id
        JOIN clientes c ON co.cliente_id = c.id
        JOIN propriedades p ON co.propriedade_id = p.id
        WHERE 1=1";
$params = [];

if (!empty($filtro)) {
    $sql .= " AND (c.nome LIKE ? OR ca.numero_contrato LIKE ? OR p.codigo LIKE ?)";
    $params[] = "%$filtro%";
    $params[] = "%$filtro%";
    $params[] = "%$filtro%";
}

if (!empty($status)) {
    $sql .= " AND co.status = ?";
    $params[] = $status;
}

if (!empty($mes)) {
    $sql .= " AND co.mes_referencia = ?";
    $params[] = $mes;
}

$sql .= " ORDER BY co.data_vencimento ASC, co.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$cobrancas = $stmt->fetchAll();

// Estatísticas
$stmt_stats = $db->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
    SUM(CASE WHEN status = 'enviada' THEN 1 ELSE 0 END) as enviadas,
    SUM(CASE WHEN status = 'paga' THEN 1 ELSE 0 END) as pagas,
    SUM(CASE WHEN status = 'atrasada' THEN 1 ELSE 0 END) as atrasadas,
    SUM(CASE WHEN status = 'paga' THEN valor_total ELSE 0 END) as valor_recebido,
    SUM(CASE WHEN status != 'paga' AND status != 'cancelada' THEN valor_total ELSE 0 END) as valor_pendente
    FROM cobrancas_aluguel
    WHERE mes_referencia = ?");
$stmt_stats->execute([$mes]);
$stats = $stmt_stats->fetch();

$page_title = 'Cobranças Mensais';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo $mensagem; ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error"><?php echo $erro; ?></div>
<?php endif; ?>

<?php if ($acao === 'listar'): ?>
    <div class="page-header">
        <h1><i class="fas fa-file-invoice-dollar"></i> Cobranças Mensais de Aluguel</h1>
        <div>
            <a href="?acao=configurar" class="btn btn-secondary">
                <i class="fas fa-cog"></i> Configurar Automação
            </a>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="acao" value="gerar_manual">
                <button type="submit" class="btn btn-primary" onclick="return confirm('Deseja executar a geração de cobranças manualmente?')">
                    <i class="fas fa-sync"></i> Gerar Cobranças Agora
                </button>
            </form>
        </div>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #6b7280;">
                <i class="fas fa-file-invoice"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Total de Cobranças</div>
                <div class="stat-value"><?php echo $stats['total']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #f59e0b;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Pendentes</div>
                <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['pendentes']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #3b82f6;">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Enviadas</div>
                <div class="stat-value" style="color: #3b82f6;"><?php echo $stats['enviadas']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #10b981;">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Pagas</div>
                <div class="stat-value" style="color: #10b981;"><?php echo $stats['pagas']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #10b981;">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Valor Recebido</div>
                <div class="stat-value" style="color: #10b981; font-size: 18px;"><?php echo formatar_dinheiro($stats['valor_recebido']); ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #ef4444;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Valor Pendente</div>
                <div class="stat-value" style="color: #ef4444; font-size: 18px;"><?php echo formatar_dinheiro($stats['valor_pendente']); ?></div>
            </div>
        </div>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar por cliente, contrato..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <input type="month" name="mes" value="<?php echo $mes; ?>">
            <select name="status">
                <option value="">Todos os status</option>
                <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                <option value="enviada" <?php echo $status === 'enviada' ? 'selected' : ''; ?>>Enviada</option>
                <option value="paga" <?php echo $status === 'paga' ? 'selected' : ''; ?>>Paga</option>
                <option value="atrasada" <?php echo $status === 'atrasada' ? 'selected' : ''; ?>>Atrasada</option>
                <option value="cancelada" <?php echo $status === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
            </select>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-search"></i> Buscar
            </button>
        </form>
    </div>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mês</th>
                    <th>Contrato</th>
                    <th>Cliente</th>
                    <th>Imóvel</th>
                    <th>Vencimento</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th>Envio</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cobrancas)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Nenhuma cobrança encontrada.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cobrancas as $cob): ?>
                        <tr>
                            <td><?php echo date('m/Y', strtotime($cob['mes_referencia'] . '-01')); ?></td>
                            <td><?php echo htmlspecialchars($cob['numero_contrato']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($cob['cliente_nome']); ?>
                                <?php if (empty($cob['cliente_email'])): ?>
                                    <br><small style="color: #ef4444;"><i class="fas fa-exclamation-circle"></i> Sem email</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($cob['endereco']) . ', ' . htmlspecialchars($cob['prop_numero']); ?></td>
                            <td><?php echo formatar_data($cob['data_vencimento']); ?></td>
                            <td style="font-weight: bold;"><?php echo formatar_dinheiro($cob['valor_total']); ?></td>
                            <td>
                                <span class="badge" style="background-color: <?php 
                                    echo $cob['status'] === 'paga' ? '#10b981' : 
                                        ($cob['status'] === 'enviada' ? '#3b82f6' : 
                                        ($cob['status'] === 'atrasada' ? '#ef4444' : '#f59e0b')); 
                                ?>;">
                                    <?php echo ucfirst($cob['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($cob['data_envio_email']): ?>
                                    <small><?php echo date('d/m/Y H:i', strtotime($cob['data_envio_email'])); ?></small>
                                <?php else: ?>
                                    <small style="color: #6b7280;">Não enviado</small>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <?php if ($cob['status'] !== 'paga'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="marcar_paga">
                                        <input type="hidden" name="id" value="<?php echo $cob['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success" title="Marcar como Pago">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!empty($cob['cliente_email'])): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="reenviar_email">
                                        <input type="hidden" name="id" value="<?php echo $cob['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-info" title="Reenviar Email">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($acao === 'configurar'): ?>
    <div class="page-header">
        <h1><i class="fas fa-cog"></i> Configurar Automação de Cobranças</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <div class="card">
        <h2>Guia de Configuração do Crontab</h2>
        
        <div style="background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0;">
            <strong>⚠️ Importante:</strong> A automação de cobranças requer acesso ao servidor via SSH/Terminal para configurar o crontab.
        </div>
        
        <h3>1. Arquivo do Script</h3>
        <p>O script de geração automática está localizado em:</p>
        <div style="background-color: #f3f4f6; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            <?php echo realpath(__DIR__ . '/../cron_cobrancas.php'); ?>
        </div>
        
        <h3>2. Funcionamento</h3>
        <ul style="line-height: 2;">
            <li><strong>Frequência:</strong> O script deve ser executado diariamente</li>
            <li><strong>Horário recomendado:</strong> 06:00 da manhã</li>
            <li><strong>Função:</strong> Verifica contratos ativos e gera cobranças 10 dias antes do vencimento</li>
            <li><strong>Email:</strong> Envia automaticamente o email de cobrança para os locatários</li>
        </ul>
        
        <h3>3. Configurar Crontab (Linux/macOS)</h3>
        <p><strong>Passo 1:</strong> Abra o terminal e edite o crontab:</p>
        <div style="background-color: #1e293b; color: #f1f5f9; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            crontab -e
        </div>
        
        <p><strong>Passo 2:</strong> Adicione a seguinte linha no final do arquivo:</p>
        <div style="background-color: #1e293b; color: #f1f5f9; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            0 6 * * * /Applications/XAMPP/xamppfiles/bin/php <?php echo realpath(__DIR__ . '/../cron_cobrancas.php'); ?> >> <?php echo dirname(realpath(__DIR__ . '/../cron_cobrancas.php')); ?>/logs/cron_cobrancas.log 2>&1
        </div>
        
        <p><strong>Passo 3:</strong> Salve e feche o editor (no vi/vim: pressione ESC, digite :wq e ENTER)</p>
        
        <h3>4. Explicação do Comando</h3>
        <table class="data-table" style="margin: 20px 0;">
            <thead>
                <tr>
                    <th>Parte</th>
                    <th>Significado</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>0 6 * * *</code></td>
                    <td>Executar às 06:00 todos os dias</td>
                </tr>
                <tr>
                    <td><code>/Applications/XAMPP/xamppfiles/bin/php</code></td>
                    <td>Caminho do executável PHP do XAMPP</td>
                </tr>
                <tr>
                    <td><code>script.php</code></td>
                    <td>Caminho completo do script</td>
                </tr>
                <tr>
                    <td><code>&gt;&gt; arquivo.log</code></td>
                    <td>Salva a saída em arquivo de log</td>
                </tr>
                <tr>
                    <td><code>2>&1</code></td>
                    <td>Redireciona erros para o mesmo log</td>
                </tr>
            </tbody>
        </table>
        
        <h3>5. Outros Horários Disponíveis</h3>
        <p>Você pode ajustar o horário conforme necessário:</p>
        <ul>
            <li><code>0 8 * * *</code> - 08:00 da manhã</li>
            <li><code>0 0 * * *</code> - Meia-noite</li>
            <li><code>0 */6 * * *</code> - A cada 6 horas</li>
            <li><code>30 9 * * *</code> - 09:30 da manhã</li>
        </ul>
        
        <h3>6. Verificar se Está Funcionando</h3>
        <p><strong>Para listar os crons configurados:</strong></p>
        <div style="background-color: #1e293b; color: #f1f5f9; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            crontab -l
        </div>
        
        <p><strong>Para verificar o log de execução:</strong></p>
        <div style="background-color: #1e293b; color: #f1f5f9; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            tail -f <?php echo dirname(realpath(__DIR__ . '/../cron_cobrancas.php')); ?>/logs/cron_cobrancas.log
        </div>
        
        <h3>7. Testar Manualmente</h3>
        <p>Antes de configurar o cron, teste o script manualmente:</p>
        <div style="background-color: #1e293b; color: #f1f5f9; padding: 15px; border-radius: 5px; font-family: monospace; margin: 10px 0;">
            /Applications/XAMPP/xamppfiles/bin/php <?php echo realpath(__DIR__ . '/../cron_cobrancas.php'); ?>
        </div>
        
        <div style="background-color: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0;">
            <strong>💡 Dica:</strong> Você também pode usar o botão "Gerar Cobranças Agora" na tela principal para executar o processo manualmente a qualquer momento.
        </div>
        
        <h3>8. Configuração em Hospedagem Compartilhada</h3>
        <p>Se você está usando hospedagem compartilhada (cPanel, Plesk, etc.):</p>
        <ol style="line-height: 2;">
            <li>Acesse o painel de controle da hospedagem</li>
            <li>Procure por "Cron Jobs" ou "Tarefas Agendadas"</li>
            <li>Adicione um novo cron job com o comando acima</li>
            <li>Defina a frequência como "Diário" às 06:00</li>
        </ol>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
