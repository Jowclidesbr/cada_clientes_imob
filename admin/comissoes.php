<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();
$acao = $_GET['acao'] ?? 'listar';
$id = $_GET['id'] ?? null;
$mensagem = '';
$erro = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        if ($_POST['acao'] === 'salvar') {
            // Calcular valor da comissão
            $valor_base = str_replace(['.', ','], ['', '.'], $_POST['valor_base']);
            $percentual = str_replace(',', '.', $_POST['percentual']);
            $valor_comissao = $valor_base * ($percentual / 100);
            
            $dados = [
                'corretor_id' => $_POST['corretor_id'],
                'tipo' => $_POST['tipo'],
                'contrato_aluguel_id' => !empty($_POST['contrato_aluguel_id']) ? $_POST['contrato_aluguel_id'] : null,
                'contrato_venda_id' => !empty($_POST['contrato_venda_id']) ? $_POST['contrato_venda_id'] : null,
                'valor_base' => $valor_base,
                'percentual' => $percentual,
                'valor_comissao' => $valor_comissao,
                'data_vencimento' => formatar_data_bd($_POST['data_vencimento']),
                'data_pagamento' => !empty($_POST['data_pagamento']) ? formatar_data_bd($_POST['data_pagamento']) : null,
                'status' => $_POST['status'],
                'observacoes' => limpar_entrada($_POST['observacoes'] ?? '')
            ];
            
            try {
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $campos = [];
                    foreach ($dados as $campo => $valor) {
                        $campos[] = "$campo = :$campo";
                    }
                    
                    $sql = "UPDATE comissoes SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    $mensagem = 'Comissão atualizada com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO comissoes (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    $mensagem = 'Comissão cadastrada com sucesso!';
                    $id = $db->lastInsertId();
                    $acao = 'editar';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar comissão: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                $stmt = $db->prepare("DELETE FROM comissoes WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $mensagem = 'Comissão excluída com sucesso!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir comissão: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'marcar_pago') {
            try {
                $stmt = $db->prepare("UPDATE comissoes SET status = 'pago', data_pagamento = CURDATE() WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $mensagem = 'Comissão marcada como paga!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao atualizar comissão: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$comissao = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM comissoes WHERE id = ?");
    $stmt->execute([$id]);
    $comissao = $stmt->fetch();
    
    if (!$comissao) {
        $erro = 'Comissão não encontrada!';
        $acao = 'listar';
    }
}

// Listar comissões
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    $status = $_GET['status'] ?? '';
    $corretor_id = $_GET['corretor_id'] ?? '';
    
    $sql = "SELECT c.*, u.nome as corretor_nome,
            ca.numero_contrato as contrato_aluguel, cv.numero_contrato as contrato_venda
            FROM comissoes c
            JOIN usuarios u ON c.corretor_id = u.id
            LEFT JOIN contratos_aluguel ca ON c.contrato_aluguel_id = ca.id
            LEFT JOIN contratos_venda cv ON c.contrato_venda_id = cv.id
            WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (u.nome LIKE ? OR ca.numero_contrato LIKE ? OR cv.numero_contrato LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($tipo)) {
        $sql .= " AND c.tipo = ?";
        $params[] = $tipo;
    }
    
    if (!empty($status)) {
        $sql .= " AND c.status = ?";
        $params[] = $status;
    }
    
    if (!empty($corretor_id)) {
        $sql .= " AND c.corretor_id = ?";
        $params[] = $corretor_id;
    }
    
    $sql .= " ORDER BY c.data_vencimento DESC, c.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $comissoes = $stmt->fetchAll();
    
    // Totais
    $total_pendentes = 0;
    $total_pagos = 0;
    $total_geral = 0;
    foreach ($comissoes as $com) {
        $total_geral += $com['valor_comissao'];
        if ($com['status'] === 'pago') {
            $total_pagos += $com['valor_comissao'];
        } elseif ($com['status'] === 'pendente') {
            $total_pendentes += $com['valor_comissao'];
        }
    }
    
    // Buscar corretores para filtro
    $stmt = $db->query("SELECT id, nome FROM usuarios WHERE perfil = 'corretor' ORDER BY nome ASC");
    $corretores_filtro = $stmt->fetchAll();
}

// Buscar dados para o formulário
if ($acao === 'novo' || $acao === 'editar') {
    // Buscar corretores
    $stmt = $db->query("SELECT id, nome FROM usuarios WHERE perfil = 'corretor' ORDER BY nome ASC");
    $corretores = $stmt->fetchAll();
    
    // Buscar contratos de aluguel ativos
    $stmt = $db->query("SELECT ca.id, ca.numero_contrato, ca.valor_aluguel, c.nome as cliente_nome 
                        FROM contratos_aluguel ca
                        JOIN clientes c ON ca.cliente_id = c.id
                        WHERE ca.status = 'ativo'
                        ORDER BY ca.numero_contrato DESC");
    $contratos_aluguel = $stmt->fetchAll();
    
    // Buscar contratos de venda ativos
    $stmt = $db->query("SELECT cv.id, cv.numero_contrato, cv.valor_venda, c.nome as cliente_nome 
                        FROM contratos_venda cv
                        JOIN clientes c ON cv.cliente_id = c.id
                        WHERE cv.status = 'ativo'
                        ORDER BY cv.numero_contrato DESC");
    $contratos_venda = $stmt->fetchAll();
}

$page_title = 'Comissões';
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
        <h1>Comissões de Corretores</h1>
        <a href="?acao=novo" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nova Comissão
        </a>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar por corretor ou contrato..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <select name="corretor_id">
                <option value="">Todos os corretores</option>
                <?php foreach ($corretores_filtro as $corretor): ?>
                    <option value="<?php echo $corretor['id']; ?>" <?php echo $corretor_id == $corretor['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($corretor['nome']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="tipo">
                <option value="">Todos os tipos</option>
                <option value="aluguel" <?php echo $tipo === 'aluguel' ? 'selected' : ''; ?>>Aluguel</option>
                <option value="venda" <?php echo $tipo === 'venda' ? 'selected' : ''; ?>>Venda</option>
            </select>
            <select name="status">
                <option value="">Todos os status</option>
                <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                <option value="pago" <?php echo $status === 'pago' ? 'selected' : ''; ?>>Pago</option>
                <option value="cancelado" <?php echo $status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
            </select>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-search"></i> Buscar
            </button>
        </form>
    </div>
    
    <?php if (!empty($comissoes)): ?>
        <div class="stats-grid" style="margin-bottom: 20px;">
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Total Geral</div>
                    <div class="stat-value" style="color: #3b82f6;"><?php echo formatar_dinheiro($total_geral); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Pendentes</div>
                    <div class="stat-value" style="color: #f59e0b;"><?php echo formatar_dinheiro($total_pendentes); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-label">Pagos</div>
                    <div class="stat-value" style="color: #10b981;"><?php echo formatar_dinheiro($total_pagos); ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Corretor</th>
                    <th>Tipo</th>
                    <th>Contrato</th>
                    <th>Valor Base</th>
                    <th>%</th>
                    <th>Comissão</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($comissoes)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Nenhuma comissão encontrada.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comissoes as $com): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($com['corretor_nome']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($com['tipo']); ?></span></td>
                            <td>
                                <?php if ($com['contrato_aluguel']): ?>
                                    <?php echo htmlspecialchars($com['contrato_aluguel']); ?>
                                <?php elseif ($com['contrato_venda']): ?>
                                    <?php echo htmlspecialchars($com['contrato_venda']); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatar_dinheiro($com['valor_base']); ?></td>
                            <td><?php echo number_format($com['percentual'], 2, ',', '.'); ?>%</td>
                            <td style="font-weight: bold; color: #10b981;">
                                <?php echo formatar_dinheiro($com['valor_comissao']); ?>
                            </td>
                            <td><?php echo formatar_data($com['data_vencimento']); ?></td>
                            <td>
                                <span class="badge" style="background-color: <?php 
                                    echo $com['status'] === 'pago' ? '#10b981' : ($com['status'] === 'pendente' ? '#f59e0b' : '#ef4444'); 
                                ?>;">
                                    <?php echo ucfirst($com['status']); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <?php if ($com['status'] === 'pendente'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="acao" value="marcar_pago">
                                        <input type="hidden" name="id" value="<?php echo $com['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success" title="Marcar como Pago">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="?acao=editar&id=<?php echo $com['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir esta comissão?');">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?php echo $com['id']; ?>">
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
        <h1><?php echo $acao === 'novo' ? 'Nova' : 'Editar'; ?> Comissão</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <?php if (empty($corretores)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> É necessário ter corretores cadastrados.
            <br><a href="usuarios.php">Gerenciar Usuários</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($comissao): ?>
            <input type="hidden" name="id" value="<?php echo $comissao['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados da Comissão</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="corretor_id">Corretor: *</label>
                    <select id="corretor_id" name="corretor_id" required>
                        <option value="">Selecione um corretor...</option>
                        <?php foreach ($corretores as $corretor): ?>
                            <option value="<?php echo $corretor['id']; ?>" 
                                    <?php echo ($comissao['corretor_id'] ?? '') == $corretor['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($corretor['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="tipo">Tipo: *</label>
                    <select id="tipo" name="tipo" required onchange="toggleContratos()">
                        <option value="aluguel" <?php echo ($comissao['tipo'] ?? 'aluguel') === 'aluguel' ? 'selected' : ''; ?>>Aluguel</option>
                        <option value="venda" <?php echo ($comissao['tipo'] ?? '') === 'venda' ? 'selected' : ''; ?>>Venda</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="status">Status: *</label>
                    <select id="status" name="status" required>
                        <option value="pendente" <?php echo ($comissao['status'] ?? 'pendente') === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="pago" <?php echo ($comissao['status'] ?? '') === 'pago' ? 'selected' : ''; ?>>Pago</option>
                        <option value="cancelado" <?php echo ($comissao['status'] ?? '') === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6" id="grupo_contrato_aluguel">
                    <label for="contrato_aluguel_id">Contrato de Aluguel:</label>
                    <select id="contrato_aluguel_id" name="contrato_aluguel_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($contratos_aluguel as $ca): ?>
                            <option value="<?php echo $ca['id']; ?>" 
                                    data-valor="<?php echo $ca['valor_aluguel']; ?>"
                                    <?php echo ($comissao['contrato_aluguel_id'] ?? '') == $ca['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ca['numero_contrato'] . ' - ' . $ca['cliente_nome']); ?>
                                <?php if ($ca['valor_aluguel']): ?>
                                    (<?php echo formatar_dinheiro($ca['valor_aluguel']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-6" id="grupo_contrato_venda" style="display: none;">
                    <label for="contrato_venda_id">Contrato de Venda:</label>
                    <select id="contrato_venda_id" name="contrato_venda_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($contratos_venda as $cv): ?>
                            <option value="<?php echo $cv['id']; ?>" 
                                    data-valor="<?php echo $cv['valor_venda']; ?>"
                                    <?php echo ($comissao['contrato_venda_id'] ?? '') == $cv['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cv['numero_contrato'] . ' - ' . $cv['cliente_nome']); ?>
                                <?php if ($cv['valor_venda']): ?>
                                    (<?php echo formatar_dinheiro($cv['valor_venda']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Valores</h2>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="valor_base">Valor Base: *</label>
                    <input type="text" id="valor_base" name="valor_base" required 
                           value="<?php echo $comissao['valor_base'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="percentual">Percentual (%): *</label>
                    <input type="text" id="percentual" name="percentual" required 
                           value="<?php echo $comissao['percentual'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="valor_comissao_display">Valor da Comissão:</label>
                    <input type="text" id="valor_comissao_display" readonly 
                           style="background-color: #f3f4f6; font-weight: bold; color: #10b981;"
                           value="">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Datas</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="data_vencimento">Data de Vencimento: *</label>
                    <input type="text" id="data_vencimento" name="data_vencimento" required 
                           value="<?php echo formatar_data($comissao['data_vencimento'] ?? date('Y-m-d')); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="data_pagamento">Data de Pagamento:</label>
                    <input type="text" id="data_pagamento" name="data_pagamento" 
                           value="<?php echo formatar_data($comissao['data_pagamento'] ?? ''); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Observações</h2>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" rows="4"><?php echo htmlspecialchars($comissao['observacoes'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Comissão
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
    
    <script>
    // Toggle contratos baseado no tipo
    function toggleContratos() {
        const tipo = document.getElementById('tipo').value;
        const grupoAluguel = document.getElementById('grupo_contrato_aluguel');
        const grupoVenda = document.getElementById('grupo_contrato_venda');
        
        if (tipo === 'aluguel') {
            grupoAluguel.style.display = 'block';
            grupoVenda.style.display = 'none';
            document.getElementById('contrato_venda_id').value = '';
        } else {
            grupoAluguel.style.display = 'none';
            grupoVenda.style.display = 'block';
            document.getElementById('contrato_aluguel_id').value = '';
        }
    }
    
    // Auto-preencher valor base ao selecionar contrato
    document.getElementById('contrato_aluguel_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const valor = selectedOption.getAttribute('data-valor');
        if (valor && !document.getElementById('valor_base').value) {
            document.getElementById('valor_base').value = parseFloat(valor).toFixed(2).replace('.', ',');
            calcularComissao();
        }
    });
    
    document.getElementById('contrato_venda_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const valor = selectedOption.getAttribute('data-valor');
        if (valor && !document.getElementById('valor_base').value) {
            document.getElementById('valor_base').value = parseFloat(valor).toFixed(2).replace('.', ',');
            calcularComissao();
        }
    });
    
    // Calcular comissão automaticamente
    function calcularComissao() {
        const valorBase = parseFloat(document.getElementById('valor_base').value.replace(/\./g, '').replace(',', '.')) || 0;
        const percentual = parseFloat(document.getElementById('percentual').value.replace(',', '.')) || 0;
        
        const valorComissao = valorBase * (percentual / 100);
        
        document.getElementById('valor_comissao_display').value = valorComissao.toFixed(2).replace('.', ',');
    }
    
    document.getElementById('valor_base').addEventListener('blur', calcularComissao);
    document.getElementById('percentual').addEventListener('blur', calcularComissao);
    
    // Inicializar
    toggleContratos();
    calcularComissao();
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
