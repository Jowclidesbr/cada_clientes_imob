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
            $dados = [
                'numero_contrato' => limpar_entrada($_POST['numero_contrato']),
                'propriedade_id' => $_POST['propriedade_id'],
                'cliente_id' => $_POST['cliente_id'],
                'data_inicio' => formatar_data_bd($_POST['data_inicio']),
                'data_fim' => formatar_data_bd($_POST['data_fim']),
                'valor_aluguel' => str_replace(['.', ','], ['', '.'], $_POST['valor_aluguel']),
                'valor_condominio' => !empty($_POST['valor_condominio']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_condominio']) : null,
                'valor_iptu' => !empty($_POST['valor_iptu']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_iptu']) : null,
                'taxa_administracao' => !empty($_POST['taxa_administracao']) ? str_replace(',', '.', $_POST['taxa_administracao']) : 10.00,
                'dia_vencimento' => $_POST['dia_vencimento'],
                'duracao_meses' => $_POST['duracao_meses'],
                'reajuste_percentual' => !empty($_POST['reajuste_percentual']) ? str_replace(',', '.', $_POST['reajuste_percentual']) : null,
                'tipo_reajuste' => $_POST['tipo_reajuste'],
                'observacoes' => limpar_entrada($_POST['observacoes']),
                'status' => $_POST['status'],
                'usuario_id' => $_SESSION['usuario_id']
            ];
            
            // Dados da comissão (se preenchido)
            $comissao_corretor_id = !empty($_POST['comissao_corretor_id']) ? $_POST['comissao_corretor_id'] : null;
            $comissao_percentual = !empty($_POST['comissao_percentual']) ? str_replace(',', '.', $_POST['comissao_percentual']) : null;
            $comissao_vencimento = !empty($_POST['comissao_vencimento']) ? formatar_data_bd($_POST['comissao_vencimento']) : null;
            
            try {
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $campos = [];
                    foreach ($dados as $campo => $valor) {
                        $campos[] = "$campo = :$campo";
                    }
                    
                    $sql = "UPDATE contratos_aluguel SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    // Atualizar ou criar comissão
                    if ($comissao_corretor_id && $comissao_percentual && $comissao_vencimento) {
                        // Verificar se já existe comissão para este contrato
                        $stmt_check = $db->prepare("SELECT id FROM comissoes WHERE contrato_aluguel_id = ? AND tipo = 'aluguel'");
                        $stmt_check->execute([$_POST['id']]);
                        $comissao_existente = $stmt_check->fetch();
                        
                        $valor_base = $dados['valor_aluguel'];
                        $valor_comissao = $valor_base * ($comissao_percentual / 100);
                        
                        if ($comissao_existente) {
                            // Atualizar comissão existente
                            $stmt_update_comissao = $db->prepare("UPDATE comissoes SET corretor_id = ?, valor_base = ?, percentual = ?, valor_comissao = ?, data_vencimento = ? WHERE id = ?");
                            $stmt_update_comissao->execute([$comissao_corretor_id, $valor_base, $comissao_percentual, $valor_comissao, $comissao_vencimento, $comissao_existente['id']]);
                        } else {
                            // Criar nova comissão
                            $stmt_nova_comissao = $db->prepare("INSERT INTO comissoes (corretor_id, tipo, contrato_aluguel_id, valor_base, percentual, valor_comissao, data_vencimento, status, observacoes) VALUES (?, 'aluguel', ?, ?, ?, ?, ?, 'pendente', 'Comissão gerada automaticamente')");
                            $stmt_nova_comissao->execute([$comissao_corretor_id, $_POST['id'], $valor_base, $comissao_percentual, $valor_comissao, $comissao_vencimento]);
                        }
                    } else {
                        // Se os campos de comissão foram limpos, remover comissão existente
                        if (!$comissao_corretor_id && !$comissao_percentual && !$comissao_vencimento) {
                            $stmt_delete = $db->prepare("DELETE FROM comissoes WHERE contrato_aluguel_id = ? AND tipo = 'aluguel' AND status = 'pendente'");
                            $stmt_delete->execute([$_POST['id']]);
                        }
                    }
                    
                    $mensagem = 'Contrato atualizado com sucesso!' . ($comissao_corretor_id ? ' Dados de comissão também atualizados.' : '');
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Gerar número do contrato se não fornecido
                    if (empty($dados['numero_contrato'])) {
                        $dados['numero_contrato'] = 'ALUG-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    }
                    
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO contratos_aluguel (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    // Atualizar status da propriedade para alugado
                    $stmt = $db->prepare("UPDATE propriedades SET status = 'alugado' WHERE id = ?");
                    $stmt->execute([$dados['propriedade_id']]);
                    
                    $contrato_id = $db->lastInsertId();
                    
                    // Criar transação de receita da imobiliária automaticamente
                    $taxa_admin = $dados['taxa_administracao'];
                    $valor_receita = $dados['valor_aluguel'] * ($taxa_admin / 100);
                    $data_venc_receita = date('Y-m-') . str_pad($dados['dia_vencimento'], 2, '0', STR_PAD_LEFT);
                    
                    $stmt_receita = $db->prepare("INSERT INTO transacoes_financeiras (tipo, categoria, descricao, valor, data_vencimento, status, forma_pagamento, contrato_aluguel_id, propriedade_id, cliente_id, usuario_id, observacoes) VALUES ('entrada', 'aluguel', ?, ?, ?, 'pendente', 'transferencia', ?, ?, ?, ?, ?)");
                    $stmt_receita->execute([
                        'Taxa de Administração - ' . $dados['numero_contrato'],
                        $valor_receita,
                        $data_venc_receita,
                        $contrato_id,
                        $dados['propriedade_id'],
                        $dados['cliente_id'],
                        $_SESSION['usuario_id'],
                        "Receita da imobiliária ({$taxa_admin}% sobre R$ " . number_format($dados['valor_aluguel'], 2, ',', '.') . ")"
                    ]);
                    
                    // Criar comissão automaticamente se preenchido
                    if ($comissao_corretor_id && $comissao_percentual && $comissao_vencimento) {
                        $valor_base = $dados['valor_aluguel'];
                        $valor_comissao = $valor_base * ($comissao_percentual / 100);
                        
                        $stmt_comissao = $db->prepare("INSERT INTO comissoes (corretor_id, tipo, contrato_aluguel_id, valor_base, percentual, valor_comissao, data_vencimento, status, observacoes) VALUES (?, 'aluguel', ?, ?, ?, ?, ?, 'pendente', 'Comissão gerada automaticamente')");
                        $stmt_comissao->execute([$comissao_corretor_id, $contrato_id, $valor_base, $comissao_percentual, $valor_comissao, $comissao_vencimento]);
                    }
                    
                    $mensagem = 'Contrato cadastrado com sucesso! Receita da imobiliária lançada automaticamente.' . ($comissao_corretor_id ? ' Comissão do corretor também lançada.' : '');
                    $id = $contrato_id;
                    $acao = 'editar';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar contrato: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                // Buscar propriedade antes de excluir
                $stmt = $db->prepare("SELECT propriedade_id FROM contratos_aluguel WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $contrato = $stmt->fetch();
                
                // Excluir contrato
                $stmt = $db->prepare("DELETE FROM contratos_aluguel WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                // Voltar status da propriedade para disponível
                if ($contrato) {
                    $stmt = $db->prepare("UPDATE propriedades SET status = 'disponivel' WHERE id = ?");
                    $stmt->execute([$contrato['propriedade_id']]);
                }
                
                $mensagem = 'Contrato excluído com sucesso!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir contrato: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$contrato = null;
$comissao_existente = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM contratos_aluguel WHERE id = ?");
    $stmt->execute([$id]);
    $contrato = $stmt->fetch();
    
    if (!$contrato) {
        $erro = 'Contrato não encontrado!';
        $acao = 'listar';
    } else {
        // Buscar comissão relacionada ao contrato
        $stmt_comissao = $db->prepare("SELECT * FROM comissoes WHERE contrato_aluguel_id = ? AND tipo = 'aluguel' LIMIT 1");
        $stmt_comissao->execute([$id]);
        $comissao_existente = $stmt_comissao->fetch();
    }
}

// Listar contratos
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $sql = "SELECT ca.*, c.nome as cliente_nome, p.endereco, p.numero 
            FROM contratos_aluguel ca
            JOIN clientes c ON ca.cliente_id = c.id
            JOIN propriedades p ON ca.propriedade_id = p.id
            WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (ca.numero_contrato LIKE ? OR c.nome LIKE ? OR p.endereco LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($status)) {
        $sql .= " AND ca.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY ca.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $contratos = $stmt->fetchAll();
}

// Buscar dados para o formulário
if ($acao === 'novo' || $acao === 'editar') {
    // Buscar clientes
    $stmt = $db->query("SELECT id, nome FROM clientes WHERE tipo IN ('locatario', 'ambos') ORDER BY nome ASC");
    $clientes = $stmt->fetchAll();
    
    // Buscar corretores
    $stmt = $db->query("SELECT id, nome FROM usuarios WHERE perfil = 'corretor' ORDER BY nome ASC");
    $corretores = $stmt->fetchAll();
    
    // Buscar propriedades disponíveis
    if ($acao === 'novo') {
        $stmt = $db->query("SELECT id, codigo, endereco, numero, bairro FROM propriedades WHERE status = 'disponivel' AND finalidade IN ('aluguel', 'ambos') ORDER BY codigo ASC");
    } else {
        // Se editando, incluir a propriedade do contrato atual
        $stmt = $db->prepare("SELECT id, codigo, endereco, numero, bairro FROM propriedades WHERE (status = 'disponivel' OR id = ?) AND finalidade IN ('aluguel', 'ambos') ORDER BY codigo ASC");
        $stmt->execute([$contrato['propriedade_id']]);
    }
    $propriedades = $stmt->fetchAll();
}

$page_title = 'Contratos de Aluguel';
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
        <h1>Contratos de Aluguel</h1>
        <a href="?acao=novo" class="btn btn-primary">
            <i class="fas fa-plus"></i> Novo Contrato
        </a>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar por número, cliente ou endereço..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <select name="status">
                <option value="">Todos os status</option>
                <option value="ativo" <?php echo $status === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                <option value="finalizado" <?php echo $status === 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                <option value="cancelado" <?php echo $status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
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
                    <th>Número</th>
                    <th>Cliente</th>
                    <th>Propriedade</th>
                    <th>Início</th>
                    <th>Fim</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contratos)): ?>
                    <tr>
                        <td colspan="8" class="text-center">Nenhum contrato encontrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($contratos as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['numero_contrato']); ?></td>
                            <td><?php echo htmlspecialchars($c['cliente_nome']); ?></td>
                            <td><?php echo htmlspecialchars($c['endereco']) . ', ' . htmlspecialchars($c['numero']); ?></td>
                            <td><?php echo formatar_data($c['data_inicio']); ?></td>
                            <td><?php echo formatar_data($c['data_fim']); ?></td>
                            <td><?php echo formatar_dinheiro($c['valor_aluguel']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($c['status']); ?></span></td>
                            <td class="actions">
                                <a href="imprimir_ficha_locatario.php?contrato_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-info" title="Imprimir Ficha" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="?acao=editar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" class="delete-form" data-confirm-message="Tem certeza que deseja excluir este contrato?">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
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
        <h1><?php echo $acao === 'novo' ? 'Novo' : 'Editar'; ?> Contrato de Aluguel</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <?php if (empty($clientes)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> É necessário cadastrar pelo menos um cliente tipo "Locatário" antes de criar contratos.
            <br><a href="clientes.php?acao=novo">Cadastrar Cliente</a>
        </div>
    <?php endif; ?>
    
    <?php if (empty($propriedades)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> Não há propriedades disponíveis para aluguel.
            <br><a href="propriedades.php?acao=novo">Cadastrar Propriedade</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($contrato): ?>
            <input type="hidden" name="id" value="<?php echo $contrato['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados do Contrato</h2>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="numero_contrato">Número do Contrato:</label>
                    <input type="text" id="numero_contrato" name="numero_contrato" 
                           value="<?php echo $contrato['numero_contrato'] ?? ''; ?>"
                           placeholder="Auto-gerado se vazio">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="data_inicio">Data Início: *</label>
                    <input type="text" id="data_inicio" name="data_inicio" required 
                           value="<?php echo formatar_data($contrato['data_inicio'] ?? ''); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="data_fim">Data Fim: *</label>
                    <input type="text" id="data_fim" name="data_fim" required 
                           value="<?php echo formatar_data($contrato['data_fim'] ?? ''); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="cliente_id">Locatário (Cliente): *</label>
                    <select id="cliente_id" name="cliente_id" required>
                        <option value="">Selecione um cliente...</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?php echo $cliente['id']; ?>" 
                                    <?php echo ($contrato['cliente_id'] ?? '') == $cliente['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cliente['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="propriedade_id">Propriedade: *</label>
                    <select id="propriedade_id" name="propriedade_id" required>
                        <option value="">Selecione uma propriedade...</option>
                        <?php foreach ($propriedades as $prop): ?>
                            <option value="<?php echo $prop['id']; ?>" 
                                    <?php echo ($contrato['propriedade_id'] ?? '') == $prop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prop['codigo'] . ' - ' . $prop['endereco'] . ', ' . $prop['numero'] . ' - ' . $prop['bairro']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="status">Status: *</label>
                    <select id="status" name="status" required>
                        <option value="ativo" <?php echo ($contrato['status'] ?? 'ativo') === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                        <option value="finalizado" <?php echo ($contrato['status'] ?? '') === 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                        <option value="cancelado" <?php echo ($contrato['status'] ?? '') === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="duracao_meses">Duração (meses): *</label>
                    <input type="number" id="duracao_meses" name="duracao_meses" required min="1"
                           value="<?php echo $contrato['duracao_meses'] ?? 12; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="dia_vencimento">Dia do Vencimento: *</label>
                    <input type="number" id="dia_vencimento" name="dia_vencimento" required min="1" max="31"
                           value="<?php echo $contrato['dia_vencimento'] ?? 10; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Valores</h2>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="valor_aluguel">Valor do Aluguel: *</label>
                    <input type="text" id="valor_aluguel" name="valor_aluguel" required 
                           value="<?php echo $contrato['valor_aluguel'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="valor_condominio">Valor do Condomínio:</label>
                    <input type="text" id="valor_condominio" name="valor_condominio" 
                           value="<?php echo $contrato['valor_condominio'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="valor_iptu">Valor do IPTU:</label>
                    <input type="text" id="valor_iptu" name="valor_iptu" 
                           value="<?php echo $contrato['valor_iptu'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
            </div>
            
            <div class="form-row">                <div class="form-group col-md-4">
                    <label for="taxa_administracao">Taxa de Administração (%): *</label>
                    <input type="text" id="taxa_administracao" name="taxa_administracao" required
                           value="<?php echo $contrato['taxa_administracao'] ?? '10,00'; ?>"
                           placeholder="10,00">
                    <small style="color: #6b7280; display: block; margin-top: 5px;">Receita da imobiliária (8-12% do aluguel)</small>
                </div>
                
                <div class="form-group col-md-4">
                    <label>Receita Mensal Estimada:</label>
                    <input type="text" id="receita_estimada" readonly 
                           style="background-color: #f3f4f6; font-weight: bold; color: #10b981;"
                           value="R$ 0,00">
                </div>
            </div>
            
            <div class="form-row">                <div class="form-group col-md-6">
                    <label for="reajuste_percentual">Reajuste Anual (%):</label>
                    <input type="text" id="reajuste_percentual" name="reajuste_percentual" 
                           value="<?php echo $contrato['reajuste_percentual'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="tipo_reajuste">Tipo de Reajuste:</label>
                    <select id="tipo_reajuste" name="tipo_reajuste">
                        <option value="anual" <?php echo ($contrato['tipo_reajuste'] ?? 'anual') === 'anual' ? 'selected' : ''; ?>>Anual</option>
                        <option value="semestral" <?php echo ($contrato['tipo_reajuste'] ?? '') === 'semestral' ? 'selected' : ''; ?>>Semestral</option>
                        <option value="mensal" <?php echo ($contrato['tipo_reajuste'] ?? '') === 'mensal' ? 'selected' : ''; ?>>Mensal</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Corretagem</h2>
            <p style="color: #6b7280; font-size: 14px; margin-bottom: 15px;">Preencha os dados abaixo para lançar automaticamente a comissão do corretor</p>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="comissao_corretor_id">Corretor:</label>
                    <select id="comissao_corretor_id" name="comissao_corretor_id">
                        <option value="">Nenhum</option>
                        <?php foreach ($corretores as $corretor): ?>
                            <option value="<?php echo $corretor['id']; ?>" 
                                <?php echo ($comissao_existente && $comissao_existente['corretor_id'] == $corretor['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($corretor['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="comissao_percentual">Percentual (%):</label>
                    <input type="text" id="comissao_percentual" name="comissao_percentual" 
                           placeholder="0,00" 
                           value="<?php echo $comissao_existente ? number_format($comissao_existente['percentual'], 2, ',', '.') : ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="comissao_vencimento">Vencimento da Comissão:</label>
                    <input type="text" id="comissao_vencimento" name="comissao_vencimento" 
                           placeholder="DD/MM/AAAA" 
                           value="<?php echo $comissao_existente && $comissao_existente['data_vencimento'] ? date('d/m/Y', strtotime($comissao_existente['data_vencimento'])) : ''; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Observações</h2>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" rows="4"><?php echo $contrato['observacoes'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Contrato
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
    
    <script>
    // Calcular receita estimada da imobiliária
    function calcularReceitaEstimada() {
        const valorAluguel = parseFloat(document.getElementById('valor_aluguel').value.replace(/\./g, '').replace(',', '.')) || 0;
        const taxaAdmin = parseFloat(document.getElementById('taxa_administracao').value.replace(',', '.')) || 0;
        
        const receitaEstimada = valorAluguel * (taxaAdmin / 100);
        
        document.getElementById('receita_estimada').value = 'R$ ' + receitaEstimada.toFixed(2).replace('.', ',');
    }
    
    document.getElementById('valor_aluguel').addEventListener('blur', calcularReceitaEstimada);
    document.getElementById('taxa_administracao').addEventListener('blur', calcularReceitaEstimada);
    
    // Calcular ao carregar se já houver valores
    window.addEventListener('load', calcularReceitaEstimada);
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
