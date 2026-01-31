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
                'data_venda' => formatar_data_bd($_POST['data_venda']),
                'valor_venda' => str_replace(['.', ','], ['', '.'], $_POST['valor_venda']),
                'valor_entrada' => !empty($_POST['valor_entrada']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_entrada']) : null,
                'forma_pagamento' => $_POST['forma_pagamento'],
                'numero_parcelas' => $_POST['numero_parcelas'],
                'valor_parcela' => !empty($_POST['valor_parcela']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_parcela']) : null,
                'taxa_comissao' => !empty($_POST['taxa_comissao']) ? str_replace(',', '.', $_POST['taxa_comissao']) : 6.00,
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
                    
                    $sql = "UPDATE contratos_venda SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    $mensagem = 'Contrato atualizado com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Gerar número do contrato se não fornecido
                    if (empty($dados['numero_contrato'])) {
                        $dados['numero_contrato'] = 'VENDA-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    }
                    
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO contratos_venda (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    // Atualizar status da propriedade para vendido
                    $stmt = $db->prepare("UPDATE propriedades SET status = 'vendido' WHERE id = ?");
                    $stmt->execute([$dados['propriedade_id']]);
                    
                    $contrato_id = $db->lastInsertId();
                    
                    // Criar transação de receita da imobiliária automaticamente
                    $taxa_comissao = $dados['taxa_comissao'];
                    $valor_receita = $dados['valor_venda'] * ($taxa_comissao / 100);
                    $data_venc_receita = $dados['data_venda'];
                    
                    $stmt_receita = $db->prepare("INSERT INTO transacoes_financeiras (tipo, categoria, descricao, valor, data_vencimento, status, forma_pagamento, contrato_venda_id, propriedade_id, cliente_id, usuario_id, observacoes) VALUES ('entrada', 'venda', ?, ?, ?, 'pendente', 'transferencia', ?, ?, ?, ?, ?)");
                    $stmt_receita->execute([
                        'Comissão de Venda - ' . $dados['numero_contrato'],
                        $valor_receita,
                        $data_venc_receita,
                        $contrato_id,
                        $dados['propriedade_id'],
                        $dados['cliente_id'],
                        $_SESSION['usuario_id'],
                        "Receita da imobiliária ({$taxa_comissao}% sobre R$ " . number_format($dados['valor_venda'], 2, ',', '.') . ")"
                    ]);
                    
                    // Criar comissão automaticamente se preenchido
                    if ($comissao_corretor_id && $comissao_percentual && $comissao_vencimento) {
                        $valor_base = $dados['valor_venda'];
                        $valor_comissao = $valor_base * ($comissao_percentual / 100);
                        
                        $stmt_comissao = $db->prepare("INSERT INTO comissoes (corretor_id, tipo, contrato_venda_id, valor_base, percentual, valor_comissao, data_vencimento, status, observacoes) VALUES (?, 'venda', ?, ?, ?, ?, ?, 'pendente', 'Comissão gerada automaticamente')");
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
                $stmt = $db->prepare("SELECT propriedade_id FROM contratos_venda WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $contrato = $stmt->fetch();
                
                // Excluir contrato
                $stmt = $db->prepare("DELETE FROM contratos_venda WHERE id = ?");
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
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM contratos_venda WHERE id = ?");
    $stmt->execute([$id]);
    $contrato = $stmt->fetch();
    
    if (!$contrato) {
        $erro = 'Contrato não encontrado!';
        $acao = 'listar';
    }
}

// Listar contratos
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $sql = "SELECT cv.*, c.nome as cliente_nome, p.endereco, p.numero 
            FROM contratos_venda cv
            JOIN clientes c ON cv.cliente_id = c.id
            JOIN propriedades p ON cv.propriedade_id = p.id
            WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (cv.numero_contrato LIKE ? OR c.nome LIKE ? OR p.endereco LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($status)) {
        $sql .= " AND cv.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY cv.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $contratos = $stmt->fetchAll();
}

// Buscar dados para o formulário
if ($acao === 'novo' || $acao === 'editar') {
    // Buscar clientes
    $stmt = $db->query("SELECT id, nome FROM clientes ORDER BY nome ASC");
    $clientes = $stmt->fetchAll();
    
    // Buscar corretores
    $stmt = $db->query("SELECT id, nome FROM usuarios WHERE perfil = 'corretor' ORDER BY nome ASC");
    $corretores = $stmt->fetchAll();
    
    // Buscar propriedades disponíveis
    if ($acao === 'novo') {
        $stmt = $db->query("SELECT id, codigo, endereco, numero, bairro, valor_venda FROM propriedades WHERE status = 'disponivel' AND finalidade IN ('venda', 'ambos') ORDER BY codigo ASC");
    } else {
        // Se editando, incluir a propriedade do contrato atual
        $stmt = $db->prepare("SELECT id, codigo, endereco, numero, bairro, valor_venda FROM propriedades WHERE (status = 'disponivel' OR id = ?) AND finalidade IN ('venda', 'ambos') ORDER BY codigo ASC");
        $stmt->execute([$contrato['propriedade_id']]);
    }
    $propriedades = $stmt->fetchAll();
}

$page_title = 'Contratos de Venda';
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
        <h1>Contratos de Venda</h1>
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
                <option value="concluido" <?php echo $status === 'concluido' ? 'selected' : ''; ?>>Concluído</option>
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
                    <th>Data Venda</th>
                    <th>Valor</th>
                    <th>Forma Pgto</th>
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
                            <td><?php echo formatar_data($c['data_venda']); ?></td>
                            <td><?php echo formatar_dinheiro($c['valor_venda']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($c['forma_pagamento']); ?></span></td>
                            <td><span class="badge"><?php echo ucfirst($c['status']); ?></span></td>
                            <td class="actions">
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
        <h1><?php echo $acao === 'novo' ? 'Novo' : 'Editar'; ?> Contrato de Venda</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <?php if (empty($clientes)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> É necessário cadastrar pelo menos um cliente antes de criar contratos.
            <br><a href="clientes.php?acao=novo">Cadastrar Cliente</a>
        </div>
    <?php endif; ?>
    
    <?php if (empty($propriedades)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> Não há propriedades disponíveis para venda.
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
                    <label for="data_venda">Data da Venda: *</label>
                    <input type="text" id="data_venda" name="data_venda" required 
                           value="<?php echo formatar_data($contrato['data_venda'] ?? ''); ?>"
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="status">Status: *</label>
                    <select id="status" name="status" required>
                        <option value="ativo" <?php echo ($contrato['status'] ?? 'ativo') === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                        <option value="concluido" <?php echo ($contrato['status'] ?? '') === 'concluido' ? 'selected' : ''; ?>>Concluído</option>
                        <option value="cancelado" <?php echo ($contrato['status'] ?? '') === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="cliente_id">Comprador (Cliente): *</label>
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
                                    data-valor="<?php echo $prop['valor_venda']; ?>"
                                    <?php echo ($contrato['propriedade_id'] ?? '') == $prop['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prop['codigo'] . ' - ' . $prop['endereco'] . ', ' . $prop['numero'] . ' - ' . $prop['bairro']); ?>
                                <?php if ($prop['valor_venda']): ?>
                                    (<?php echo formatar_dinheiro($prop['valor_venda']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Valores e Pagamento</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="valor_venda">Valor da Venda: *</label>
                    <input type="text" id="valor_venda" name="valor_venda" required 
                           value="<?php echo $contrato['valor_venda'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="valor_entrada">Valor de Entrada:</label>
                    <input type="text" id="valor_entrada" name="valor_entrada" 
                           value="<?php echo $contrato['valor_entrada'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="forma_pagamento">Forma de Pagamento: *</label>
                    <select id="forma_pagamento" name="forma_pagamento" required>
                        <option value="vista" <?php echo ($contrato['forma_pagamento'] ?? 'vista') === 'vista' ? 'selected' : ''; ?>>À Vista</option>
                        <option value="financiamento" <?php echo ($contrato['forma_pagamento'] ?? '') === 'financiamento' ? 'selected' : ''; ?>>Financiamento</option>
                        <option value="parcelado" <?php echo ($contrato['forma_pagamento'] ?? '') === 'parcelado' ? 'selected' : ''; ?>>Parcelado</option>
                        <option value="misto" <?php echo ($contrato['forma_pagamento'] ?? '') === 'misto' ? 'selected' : ''; ?>>Misto</option>
                    </select>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="numero_parcelas">Número de Parcelas:</label>
                    <input type="number" id="numero_parcelas" name="numero_parcelas" min="1"
                           value="<?php echo $contrato['numero_parcelas'] ?? 1; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="valor_parcela">Valor da Parcela:</label>
                    <input type="text" id="valor_parcela" name="valor_parcela" 
                           value="<?php echo $contrato['valor_parcela'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="taxa_comissao">Taxa de Comissão (%): *</label>
                    <input type="text" id="taxa_comissao" name="taxa_comissao" required
                           value="<?php echo $contrato['taxa_comissao'] ?? '6,00'; ?>"
                           placeholder="6,00">
                    <small style="color: #6b7280; display: block; margin-top: 5px;">Receita da imobiliária (5-6% padrão, 6-10% rural)</small>
                </div>
                
                <div class="form-group col-md-4">
                    <label>Receita Estimada:</label>
                    <input type="text" id="receita_estimada" readonly 
                           style="background-color: #f3f4f6; font-weight: bold; color: #10b981;"
                           value="R$ 0,00">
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
                            <option value="<?php echo $corretor['id']; ?>">
                                <?php echo htmlspecialchars($corretor['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="comissao_percentual">Percentual (%):</label>
                    <input type="text" id="comissao_percentual" name="comissao_percentual" 
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="comissao_vencimento">Vencimento da Comissão:</label>
                    <input type="text" id="comissao_vencimento" name="comissao_vencimento" 
                           placeholder="DD/MM/AAAA">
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
    // Auto-preencher valor da venda ao selecionar propriedade
    document.getElementById('propriedade_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const valorVenda = selectedOption.getAttribute('data-valor');
        if (valorVenda && !document.getElementById('valor_venda').value) {
            document.getElementById('valor_venda').value = parseFloat(valorVenda).toFixed(2).replace('.', ',');
        }
    });
    
    // Calcular valor da parcela automaticamente
    function calcularParcela() {
        const valorVenda = parseFloat(document.getElementById('valor_venda').value.replace(/\./g, '').replace(',', '.')) || 0;
        const valorEntrada = parseFloat(document.getElementById('valor_entrada').value.replace(/\./g, '').replace(',', '.')) || 0;
        const numeroParcelas = parseInt(document.getElementById('numero_parcelas').value) || 1;
        
        const saldo = valorVenda - valorEntrada;
        const valorParcela = saldo / numeroParcelas;
        
        if (valorParcela > 0) {
            document.getElementById('valor_parcela').value = valorParcela.toFixed(2).replace('.', ',');
        }
    }
    
    document.getElementById('valor_venda').addEventListener('blur', calcularParcela);
    document.getElementById('valor_entrada').addEventListener('blur', calcularParcela);
    document.getElementById('numero_parcelas').addEventListener('change', calcularParcela);
    
    // Calcular receita estimada da imobiliária
    function calcularReceitaEstimada() {
        const valorVenda = parseFloat(document.getElementById('valor_venda').value.replace(/\./g, '').replace(',', '.')) || 0;
        const taxaComissao = parseFloat(document.getElementById('taxa_comissao').value.replace(',', '.')) || 0;
        
        const receitaEstimada = valorVenda * (taxaComissao / 100);
        
        document.getElementById('receita_estimada').value = 'R$ ' + receitaEstimada.toFixed(2).replace('.', ',');
    }
    
    document.getElementById('valor_venda').addEventListener('blur', calcularReceitaEstimada);
    document.getElementById('taxa_comissao').addEventListener('blur', calcularReceitaEstimada);
    
    // Calcular ao carregar se já houver valores
    window.addEventListener('load', calcularReceitaEstimada);
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
