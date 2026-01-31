<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();
$acao = $_GET['acao'] ?? 'dashboard';
$id = $_GET['id'] ?? null;
$mensagem = '';
$erro = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        if ($_POST['acao'] === 'salvar') {
            $dados = [
                'tipo' => $_POST['tipo'],
                'categoria' => $_POST['categoria'],
                'descricao' => limpar_entrada($_POST['descricao']),
                'valor' => str_replace(['.', ','], ['', '.'], $_POST['valor']),
                'data_vencimento' => formatar_data_bd($_POST['data_vencimento']),
                'data_pagamento' => !empty($_POST['data_pagamento']) ? formatar_data_bd($_POST['data_pagamento']) : null,
                'status' => $_POST['status'],
                'contrato_aluguel_id' => !empty($_POST['contrato_aluguel_id']) ? $_POST['contrato_aluguel_id'] : null,
                'contrato_venda_id' => !empty($_POST['contrato_venda_id']) ? $_POST['contrato_venda_id'] : null,
                'propriedade_id' => !empty($_POST['propriedade_id']) ? $_POST['propriedade_id'] : null,
                'cliente_id' => !empty($_POST['cliente_id']) ? $_POST['cliente_id'] : null,
                'forma_pagamento' => $_POST['forma_pagamento'],
                'observacoes' => limpar_entrada($_POST['observacoes'] ?? ''),
                'usuario_id' => $_SESSION['usuario_id']
            ];
            
            try {
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $campos = [];
                    foreach ($dados as $campo => $valor) {
                        $campos[] = "$campo = :$campo";
                    }
                    
                    $sql = "UPDATE transacoes_financeiras SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    $mensagem = 'Transação atualizada com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO transacoes_financeiras (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    $mensagem = 'Transação cadastrada com sucesso!';
                    $id = $db->lastInsertId();
                    $acao = 'editar';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar transação: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                $stmt = $db->prepare("DELETE FROM transacoes_financeiras WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $mensagem = 'Transação excluída com sucesso!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir transação: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'marcar_pago') {
            try {
                $stmt = $db->prepare("UPDATE transacoes_financeiras SET status = 'pago', data_pagamento = CURDATE() WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $mensagem = 'Transação marcada como paga!';
                $acao = $_POST['retorno'] ?? 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao atualizar transação: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$transacao = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM transacoes_financeiras WHERE id = ?");
    $stmt->execute([$id]);
    $transacao = $stmt->fetch();
    
    if (!$transacao) {
        $erro = 'Transação não encontrada!';
        $acao = 'listar';
    }
}

// Dashboard financeiro
if ($acao === 'dashboard') {
    $mes_atual = date('Y-m');
    $filtro_mes = $_GET['mes'] ?? $mes_atual;
    
    // Total de entradas
    $stmt = $db->prepare("SELECT COALESCE(SUM(valor), 0) as total FROM transacoes_financeiras 
                          WHERE tipo = 'entrada' AND status = 'pago' 
                          AND DATE_FORMAT(data_pagamento, '%Y-%m') = ?");
    $stmt->execute([$filtro_mes]);
    $total_entradas = $stmt->fetch()['total'];
    
    // Total de saídas
    $stmt = $db->prepare("SELECT COALESCE(SUM(valor), 0) as total FROM transacoes_financeiras 
                          WHERE tipo = 'saida' AND status = 'pago' 
                          AND DATE_FORMAT(data_pagamento, '%Y-%m') = ?");
    $stmt->execute([$filtro_mes]);
    $total_saidas = $stmt->fetch()['total'];
    
    // Saldo
    $saldo = $total_entradas - $total_saidas;
    
    // Pendentes
    $stmt = $db->prepare("SELECT COALESCE(SUM(valor), 0) as total FROM transacoes_financeiras 
                          WHERE status = 'pendente' 
                          AND DATE_FORMAT(data_vencimento, '%Y-%m') = ?");
    $stmt->execute([$filtro_mes]);
    $total_pendentes = $stmt->fetch()['total'];
    
    // Atrasados
    $stmt = $db->query("SELECT COALESCE(SUM(valor), 0) as total FROM transacoes_financeiras 
                        WHERE status = 'pendente' AND data_vencimento < CURDATE()");
    $total_atrasados = $stmt->fetch()['total'];
    
    // Entradas por categoria
    $stmt = $db->prepare("SELECT categoria, COALESCE(SUM(valor), 0) as total 
                          FROM transacoes_financeiras 
                          WHERE tipo = 'entrada' AND status = 'pago' 
                          AND DATE_FORMAT(data_pagamento, '%Y-%m') = ?
                          GROUP BY categoria ORDER BY total DESC");
    $stmt->execute([$filtro_mes]);
    $entradas_categoria = $stmt->fetchAll();
    
    // Saídas por categoria
    $stmt = $db->prepare("SELECT categoria, COALESCE(SUM(valor), 0) as total 
                          FROM transacoes_financeiras 
                          WHERE tipo = 'saida' AND status = 'pago' 
                          AND DATE_FORMAT(data_pagamento, '%Y-%m') = ?
                          GROUP BY categoria ORDER BY total DESC");
    $stmt->execute([$filtro_mes]);
    $saidas_categoria = $stmt->fetchAll();
    
    // Últimas transações
    $stmt = $db->prepare("SELECT t.*, c.nome as cliente_nome, p.codigo as propriedade_codigo
                          FROM transacoes_financeiras t
                          LEFT JOIN clientes c ON t.cliente_id = c.id
                          LEFT JOIN propriedades p ON t.propriedade_id = p.id
                          WHERE DATE_FORMAT(COALESCE(t.data_pagamento, t.data_vencimento), '%Y-%m') = ?
                          ORDER BY COALESCE(t.data_pagamento, t.data_vencimento) DESC, t.id DESC
                          LIMIT 10");
    $stmt->execute([$filtro_mes]);
    $ultimas_transacoes = $stmt->fetchAll();
}

// Listar transações
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    $categoria = $_GET['categoria'] ?? '';
    $status = $_GET['status'] ?? '';
    $data_inicio = $_GET['data_inicio'] ?? '';
    $data_fim = $_GET['data_fim'] ?? '';
    
    $sql = "SELECT t.*, c.nome as cliente_nome, p.codigo as propriedade_codigo,
            ca.numero_contrato as contrato_aluguel, cv.numero_contrato as contrato_venda
            FROM transacoes_financeiras t
            LEFT JOIN clientes c ON t.cliente_id = c.id
            LEFT JOIN propriedades p ON t.propriedade_id = p.id
            LEFT JOIN contratos_aluguel ca ON t.contrato_aluguel_id = ca.id
            LEFT JOIN contratos_venda cv ON t.contrato_venda_id = cv.id
            WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (t.descricao LIKE ? OR c.nome LIKE ? OR p.codigo LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($tipo)) {
        $sql .= " AND t.tipo = ?";
        $params[] = $tipo;
    }
    
    if (!empty($categoria)) {
        $sql .= " AND t.categoria = ?";
        $params[] = $categoria;
    }
    
    if (!empty($status)) {
        $sql .= " AND t.status = ?";
        $params[] = $status;
    }
    
    if (!empty($data_inicio)) {
        $sql .= " AND t.data_vencimento >= ?";
        $params[] = formatar_data_bd($data_inicio);
    }
    
    if (!empty($data_fim)) {
        $sql .= " AND t.data_vencimento <= ?";
        $params[] = formatar_data_bd($data_fim);
    }
    
    $sql .= " ORDER BY t.data_vencimento DESC, t.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $transacoes = $stmt->fetchAll();
    
    // Totais
    $total_geral = 0;
    $total_entradas_filtro = 0;
    $total_saidas_filtro = 0;
    foreach ($transacoes as $t) {
        if ($t['tipo'] === 'entrada') {
            $total_entradas_filtro += $t['valor'];
        } else {
            $total_saidas_filtro += $t['valor'];
        }
    }
    $total_geral = $total_entradas_filtro - $total_saidas_filtro;
}

// Buscar dados para o formulário
if ($acao === 'novo' || $acao === 'editar') {
    // Buscar clientes
    $stmt = $db->query("SELECT id, nome FROM clientes ORDER BY nome ASC");
    $clientes = $stmt->fetchAll();
    
    // Buscar propriedades
    $stmt = $db->query("SELECT id, codigo, endereco, numero FROM propriedades ORDER BY codigo ASC");
    $propriedades = $stmt->fetchAll();
    
    // Buscar contratos de aluguel ativos
    $stmt = $db->query("SELECT ca.id, ca.numero_contrato, c.nome as cliente_nome 
                        FROM contratos_aluguel ca
                        JOIN clientes c ON ca.cliente_id = c.id
                        WHERE ca.status = 'ativo'
                        ORDER BY ca.numero_contrato DESC");
    $contratos_aluguel = $stmt->fetchAll();
    
    // Buscar contratos de venda ativos
    $stmt = $db->query("SELECT cv.id, cv.numero_contrato, c.nome as cliente_nome 
                        FROM contratos_venda cv
                        JOIN clientes c ON cv.cliente_id = c.id
                        WHERE cv.status = 'ativo'
                        ORDER BY cv.numero_contrato DESC");
    $contratos_venda = $stmt->fetchAll();
}

$page_title = 'Controle Financeiro';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo $mensagem; ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error"><?php echo $erro; ?></div>
<?php endif; ?>

<?php if ($acao === 'dashboard'): ?>
    <div class="page-header">
        <h1>Dashboard Financeiro</h1>
        <div>
            <form method="GET" style="display: inline-block; margin-right: 10px;">
                <input type="hidden" name="acao" value="dashboard">
                <input type="month" name="mes" value="<?php echo $filtro_mes; ?>" 
                       onchange="this.form.submit()" style="padding: 8px;">
            </form>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-list"></i> Ver Todas
            </a>
            <a href="?acao=novo" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nova Transação
            </a>
        </div>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #10b981;">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Entradas</div>
                <div class="stat-value" style="color: #10b981;"><?php echo formatar_dinheiro($total_entradas); ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #ef4444;">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Saídas</div>
                <div class="stat-value" style="color: #ef4444;"><?php echo formatar_dinheiro($total_saidas); ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: <?php echo $saldo >= 0 ? '#3b82f6' : '#f59e0b'; ?>;">
                <i class="fas fa-balance-scale"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Saldo</div>
                <div class="stat-value" style="color: <?php echo $saldo >= 0 ? '#3b82f6' : '#f59e0b'; ?>;">
                    <?php echo formatar_dinheiro($saldo); ?>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #f59e0b;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Pendentes</div>
                <div class="stat-value"><?php echo formatar_dinheiro($total_pendentes); ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background-color: #ef4444;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Atrasados</div>
                <div class="stat-value" style="color: #ef4444;"><?php echo formatar_dinheiro($total_atrasados); ?></div>
            </div>
        </div>
    </div>
    
    <div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
        <div class="card">
            <h2>Entradas por Categoria</h2>
            <?php if (empty($entradas_categoria)): ?>
                <p style="color: #6b7280; padding: 20px;">Nenhuma entrada registrada neste período.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th style="text-align: right;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entradas_categoria as $cat): ?>
                            <tr>
                                <td><?php echo ucfirst($cat['categoria']); ?></td>
                                <td style="text-align: right; color: #10b981; font-weight: bold;">
                                    <?php echo formatar_dinheiro($cat['total']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>Saídas por Categoria</h2>
            <?php if (empty($saidas_categoria)): ?>
                <p style="color: #6b7280; padding: 20px;">Nenhuma saída registrada neste período.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th style="text-align: right;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($saidas_categoria as $cat): ?>
                            <tr>
                                <td><?php echo ucfirst($cat['categoria']); ?></td>
                                <td style="text-align: right; color: #ef4444; font-weight: bold;">
                                    <?php echo formatar_dinheiro($cat['total']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card" style="margin-top: 30px;">
        <h2>Últimas Transações</h2>
        <?php if (empty($ultimas_transacoes)): ?>
            <p style="color: #6b7280; padding: 20px;">Nenhuma transação registrada neste período.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimas_transacoes as $t): ?>
                        <tr>
                            <td><?php echo formatar_data($t['data_vencimento']); ?></td>
                            <td>
                                <span class="badge" style="background-color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>;">
                                    <?php echo $t['tipo'] === 'entrada' ? 'Entrada' : 'Saída'; ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst($t['categoria']); ?></td>
                            <td><?php echo htmlspecialchars($t['descricao']); ?></td>
                            <td style="color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>; font-weight: bold;">
                                <?php echo formatar_dinheiro($t['valor']); ?>
                            </td>
                            <td><span class="badge"><?php echo ucfirst($t['status']); ?></span></td>
                            <td class="actions">
                                <?php if ($t['status'] === 'pendente'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="marcar_pago">
                                        <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                        <input type="hidden" name="retorno" value="dashboard">
                                        <button type="submit" class="btn btn-sm btn-success" title="Marcar como Pago">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="?acao=editar&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

<?php elseif ($acao === 'listar'): ?>
    <div class="page-header">
        <h1>Transações Financeiras</h1>
        <div>
            <a href="?acao=dashboard" class="btn btn-secondary">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
            <a href="?acao=novo" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nova Transação
            </a>
        </div>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <select name="tipo">
                <option value="">Todos os tipos</option>
                <option value="entrada" <?php echo $tipo === 'entrada' ? 'selected' : ''; ?>>Entrada</option>
                <option value="saida" <?php echo $tipo === 'saida' ? 'selected' : ''; ?>>Saída</option>
            </select>
            <select name="categoria">
                <option value="">Todas categorias</option>
                <option value="aluguel" <?php echo $categoria === 'aluguel' ? 'selected' : ''; ?>>Aluguel</option>
                <option value="venda" <?php echo $categoria === 'venda' ? 'selected' : ''; ?>>Venda</option>
                <option value="comissao" <?php echo $categoria === 'comissao' ? 'selected' : ''; ?>>Comissão</option>
                <option value="condominio" <?php echo $categoria === 'condominio' ? 'selected' : ''; ?>>Condomínio</option>
                <option value="iptu" <?php echo $categoria === 'iptu' ? 'selected' : ''; ?>>IPTU</option>
                <option value="manutencao" <?php echo $categoria === 'manutencao' ? 'selected' : ''; ?>>Manutenção</option>
                <option value="taxa" <?php echo $categoria === 'taxa' ? 'selected' : ''; ?>>Taxa</option>
                <option value="outros" <?php echo $categoria === 'outros' ? 'selected' : ''; ?>>Outros</option>
            </select>
            <select name="status">
                <option value="">Todos os status</option>
                <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                <option value="pago" <?php echo $status === 'pago' ? 'selected' : ''; ?>>Pago</option>
                <option value="atrasado" <?php echo $status === 'atrasado' ? 'selected' : ''; ?>>Atrasado</option>
                <option value="cancelado" <?php echo $status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
            </select>
            <input type="text" name="data_inicio" placeholder="Data Início" 
                   value="<?php echo htmlspecialchars($data_inicio); ?>">
            <input type="text" name="data_fim" placeholder="Data Fim" 
                   value="<?php echo htmlspecialchars($data_fim); ?>">
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-search"></i> Buscar
            </button>
        </form>
    </div>
    
    <?php if (!empty($transacoes)): ?>
        <div class="stats-grid" style="margin-bottom: 20px;">
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Total Entradas</div>
                    <div class="stat-value" style="color: #10b981;"><?php echo formatar_dinheiro($total_entradas_filtro); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Total Saídas</div>
                    <div class="stat-value" style="color: #ef4444;"><?php echo formatar_dinheiro($total_saidas_filtro); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Saldo</div>
                    <div class="stat-value" style="color: <?php echo $total_geral >= 0 ? '#3b82f6' : '#f59e0b'; ?>;">
                        <?php echo formatar_dinheiro($total_geral); ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Cliente/Propriedade</th>
                    <th>Vencimento</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transacoes)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Nenhuma transação encontrada.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transacoes as $t): ?>
                        <tr>
                            <td><?php echo formatar_data($t['data_vencimento']); ?></td>
                            <td>
                                <span class="badge" style="background-color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>;">
                                    <?php echo $t['tipo'] === 'entrada' ? 'Entrada' : 'Saída'; ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst($t['categoria']); ?></td>
                            <td><?php echo htmlspecialchars($t['descricao']); ?></td>
                            <td>
                                <?php if ($t['cliente_nome']): ?>
                                    <small><?php echo htmlspecialchars($t['cliente_nome']); ?></small><br>
                                <?php endif; ?>
                                <?php if ($t['propriedade_codigo']): ?>
                                    <small><?php echo htmlspecialchars($t['propriedade_codigo']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t['data_vencimento']): ?>
                                    <?php echo formatar_data($t['data_vencimento']); ?>
                                <?php endif; ?>
                            </td>
                            <td style="color: <?php echo $t['tipo'] === 'entrada' ? '#10b981' : '#ef4444'; ?>; font-weight: bold;">
                                <?php echo formatar_dinheiro($t['valor']); ?>
                            </td>
                            <td><span class="badge"><?php echo ucfirst($t['status']); ?></span></td>
                            <td class="actions">
                                <?php if ($t['status'] === 'pendente'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="marcar_pago">
                                        <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                        <input type="hidden" name="retorno" value="listar">
                                        <button type="submit" class="btn btn-sm btn-success" title="Marcar como Pago">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="?acao=editar&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir esta transação?');">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Excluir">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($acao === 'novo' || $acao === 'editar'): ?>
    <div class="page-header">
        <h1><?php echo $acao === 'novo' ? 'Nova' : 'Editar'; ?> Transação</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($transacao): ?>
            <input type="hidden" name="id" value="<?php echo $transacao['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados da Transação</h2>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="tipo">Tipo: *</label>
                    <select id="tipo" name="tipo" required>
                        <option value="entrada" <?php echo ($transacao['tipo'] ?? 'entrada') === 'entrada' ? 'selected' : ''; ?>>Entrada</option>
                        <option value="saida" <?php echo ($transacao['tipo'] ?? '') === 'saida' ? 'selected' : ''; ?>>Saída</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="categoria">Categoria: *</label>
                    <select id="categoria" name="categoria" required>
                        <option value="aluguel" <?php echo ($transacao['categoria'] ?? 'aluguel') === 'aluguel' ? 'selected' : ''; ?>>Aluguel</option>
                        <option value="venda" <?php echo ($transacao['categoria'] ?? '') === 'venda' ? 'selected' : ''; ?>>Venda</option>
                        <option value="comissao" <?php echo ($transacao['categoria'] ?? '') === 'comissao' ? 'selected' : ''; ?>>Comissão</option>
                        <option value="condominio" <?php echo ($transacao['categoria'] ?? '') === 'condominio' ? 'selected' : ''; ?>>Condomínio</option>
                        <option value="iptu" <?php echo ($transacao['categoria'] ?? '') === 'iptu' ? 'selected' : ''; ?>>IPTU</option>
                        <option value="manutencao" <?php echo ($transacao['categoria'] ?? '') === 'manutencao' ? 'selected' : ''; ?>>Manutenção</option>
                        <option value="taxa" <?php echo ($transacao['categoria'] ?? '') === 'taxa' ? 'selected' : ''; ?>>Taxa</option>
                        <option value="outros" <?php echo ($transacao['categoria'] ?? '') === 'outros' ? 'selected' : ''; ?>>Outros</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="valor">Valor: *</label>
                    <input type="text" id="valor" name="valor" required 
                           value="<?php echo $transacao['valor'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="status">Status: *</label>
                    <select id="status" name="status" required>
                        <option value="pendente" <?php echo ($transacao['status'] ?? 'pendente') === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="pago" <?php echo ($transacao['status'] ?? '') === 'pago' ? 'selected' : ''; ?>>Pago</option>
                        <option value="atrasado" <?php echo ($transacao['status'] ?? '') === 'atrasado' ? 'selected' : ''; ?>>Atrasado</option>
                        <option value="cancelado" <?php echo ($transacao['status'] ?? '') === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="descricao">Descrição: *</label>
                    <input type="text" id="descricao" name="descricao" required 
                           value="<?php echo htmlspecialchars($transacao['descricao'] ?? ''); ?>"
                           placeholder="Descrição da transação">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Datas</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="data_vencimento">Data de Vencimento: *</label>
                    <input type="text" id="data_vencimento" name="data_vencimento" required
                           value="<?php echo formatar_data($transacao['data_vencimento'] ?? date('Y-m-d')); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="data_pagamento">Data de Pagamento:</label>
                    <input type="text" id="data_pagamento" name="data_pagamento" 
                           value="<?php echo formatar_data($transacao['data_pagamento'] ?? ''); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Vínculos</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="cliente_id">Cliente:</label>
                    <select id="cliente_id" name="cliente_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?php echo $cliente['id']; ?>" 
                                    <?php echo ($transacao['cliente_id'] ?? '') == $cliente['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cliente['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="propriedade_id">Propriedade:</label>
                    <select id="propriedade_id" name="propriedade_id">
                        <option value="">Nenhuma</option>
                        <?php foreach ($propriedades as $prop): ?>
                            <option value="<?php echo $prop['id']; ?>" 
                                    <?php echo ($transacao['propriedade_id'] ?? '') == $prop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prop['codigo'] . ' - ' . $prop['endereco'] . ', ' . $prop['numero']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="contrato_aluguel_id">Contrato de Aluguel:</label>
                    <select id="contrato_aluguel_id" name="contrato_aluguel_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($contratos_aluguel as $ca): ?>
                            <option value="<?php echo $ca['id']; ?>" 
                                    <?php echo ($transacao['contrato_aluguel_id'] ?? '') == $ca['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ca['numero_contrato'] . ' - ' . $ca['cliente_nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="contrato_venda_id">Contrato de Venda:</label>
                    <select id="contrato_venda_id" name="contrato_venda_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($contratos_venda as $cv): ?>
                            <option value="<?php echo $cv['id']; ?>" 
                                    <?php echo ($transacao['contrato_venda_id'] ?? '') == $cv['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cv['numero_contrato'] . ' - ' . $cv['cliente_nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Forma de Pagamento</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="forma_pagamento">Forma de Pagamento: *</label>
                    <select id="forma_pagamento" name="forma_pagamento" required>
                        <option value="dinheiro" <?php echo ($transacao['forma_pagamento'] ?? 'dinheiro') === 'dinheiro' ? 'selected' : ''; ?>>Dinheiro</option>
                        <option value="pix" <?php echo ($transacao['forma_pagamento'] ?? '') === 'pix' ? 'selected' : ''; ?>>PIX</option>
                        <option value="transferencia" <?php echo ($transacao['forma_pagamento'] ?? '') === 'transferencia' ? 'selected' : ''; ?>>Transferência</option>
                        <option value="cheque" <?php echo ($transacao['forma_pagamento'] ?? '') === 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                        <option value="cartao" <?php echo ($transacao['forma_pagamento'] ?? '') === 'cartao' ? 'selected' : ''; ?>>Cartão</option>
                        <option value="boleto" <?php echo ($transacao['forma_pagamento'] ?? '') === 'boleto' ? 'selected' : ''; ?>>Boleto</option>
                    </select>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" rows="3"><?php echo htmlspecialchars($transacao['observacoes'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Transação
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
