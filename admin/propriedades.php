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
                'proprietario_id' => $_POST['proprietario_id'],
                'codigo' => limpar_entrada($_POST['codigo']),
                'tipo' => $_POST['tipo'],
                'finalidade' => $_POST['finalidade'],
                'status' => $_POST['status'],
                'endereco' => limpar_entrada($_POST['endereco']),
                'numero' => limpar_entrada($_POST['numero']),
                'complemento' => limpar_entrada($_POST['complemento']),
                'bairro' => limpar_entrada($_POST['bairro']),
                'cidade' => limpar_entrada($_POST['cidade']),
                'estado' => limpar_entrada($_POST['estado']),
                'cep' => limpar_entrada($_POST['cep']),
                'area_total' => !empty($_POST['area_total']) ? str_replace(',', '.', $_POST['area_total']) : null,
                'area_construida' => !empty($_POST['area_construida']) ? str_replace(',', '.', $_POST['area_construida']) : null,
                'quartos' => $_POST['quartos'] ?? 0,
                'suites' => $_POST['suites'] ?? 0,
                'banheiros' => $_POST['banheiros'] ?? 0,
                'vagas_garagem' => $_POST['vagas_garagem'] ?? 0,
                'andar' => limpar_entrada($_POST['andar']),
                'valor_venda' => !empty($_POST['valor_venda']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_venda']) : null,
                'valor_aluguel' => !empty($_POST['valor_aluguel']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_aluguel']) : null,
                'valor_condominio' => !empty($_POST['valor_condominio']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_condominio']) : null,
                'valor_iptu' => !empty($_POST['valor_iptu']) ? str_replace(['.', ','], ['', '.'], $_POST['valor_iptu']) : null,
                'descricao' => limpar_entrada($_POST['descricao']),
                'observacoes' => limpar_entrada($_POST['observacoes']),
                'usuario_id' => $_SESSION['usuario_id']
            ];
            
            try {
                // Verificar se o proprietário existe na tabela proprietarios
                $stmt = $db->prepare("SELECT id FROM proprietarios WHERE id = ?");
                $stmt->execute([$dados['proprietario_id']]);
                $proprietario_existe = $stmt->fetch();
                
                // Se não existe, verificar se é um cliente e criar o registro de proprietário
                if (!$proprietario_existe) {
                    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
                    $stmt->execute([$dados['proprietario_id']]);
                    $cliente = $stmt->fetch();
                    
                    if ($cliente) {
                        // Criar registro de proprietário a partir do cliente
                        $stmt = $db->prepare("
                            INSERT INTO proprietarios (cliente_id, tipo_pessoa, nome_razao_social, cpf_cnpj, 
                                                      rg_ie, email, telefone, celular, endereco, bairro, 
                                                      cidade, estado, cep, banco, agencia, conta)
                            VALUES (?, 'fisica', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $cliente['id'],
                            $cliente['nome'],
                            $cliente['cpf'],
                            $cliente['rg'],
                            $cliente['email'],
                            $cliente['telefone'],
                            $cliente['celular'],
                            $cliente['endereco_residencial'],
                            $cliente['bairro_residencial'],
                            $cliente['cidade_residencial'],
                            $cliente['estado_residencial'],
                            $cliente['cep_residencial'],
                            $cliente['banco'],
                            $cliente['agencia'],
                            $cliente['conta']
                        ]);
                        
                        // Atualizar o proprietario_id para o ID recém criado
                        $dados['proprietario_id'] = $db->lastInsertId();
                    } else {
                        throw new Exception('Proprietário não encontrado!');
                    }
                }
                
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $campos = [];
                    foreach ($dados as $campo => $valor) {
                        $campos[] = "$campo = :$campo";
                    }
                    
                    $sql = "UPDATE propriedades SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    $mensagem = 'Propriedade atualizada com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Gerar código se não fornecido
                    if (empty($dados['codigo'])) {
                        $dados['codigo'] = gerar_codigo('PROP', 6);
                    }
                    
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO propriedades (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    $mensagem = 'Propriedade cadastrada com sucesso!';
                    $id = $db->lastInsertId();
                    $acao = 'editar';
                }
            } catch (Exception $e) {
                $erro = 'Erro ao salvar propriedade: ' . $e->getMessage();
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar propriedade: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                $stmt = $db->prepare("DELETE FROM propriedades WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensagem = 'Propriedade excluída com sucesso!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir propriedade: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$propriedade = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM propriedades WHERE id = ?");
    $stmt->execute([$id]);
    $propriedade = $stmt->fetch();
    
    if (!$propriedade) {
        $erro = 'Propriedade não encontrada!';
        $acao = 'listar';
    }
}

// Listar propriedades
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $sql = "SELECT p.*, pr.nome_razao_social as proprietario_nome 
            FROM propriedades p 
            LEFT JOIN proprietarios pr ON p.proprietario_id = pr.id 
            WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (p.codigo LIKE ? OR p.endereco LIKE ? OR p.bairro LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($tipo)) {
        $sql .= " AND p.tipo = ?";
        $params[] = $tipo;
    }
    
    if (!empty($status)) {
        $sql .= " AND p.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY p.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $propriedades = $stmt->fetchAll();
}

// Buscar proprietários para o select (apenas se for novo ou editar)
$proprietarios = [];
if ($acao === 'novo' || $acao === 'editar') {
    // Primeiro buscar da tabela proprietarios
    $stmt = $db->query("SELECT id, nome_razao_social, cliente_id FROM proprietarios ORDER BY nome_razao_social ASC");
    $proprietarios_tabela = $stmt->fetchAll();

    // Depois buscar clientes tipo proprietário que ainda não estão na tabela proprietarios
    $ids_existentes = array_filter(array_column($proprietarios_tabela, 'cliente_id'));
    
    $sql = "SELECT id, nome FROM clientes WHERE tipo IN ('proprietario', 'ambos')";
    if (!empty($ids_existentes)) {
        $placeholders = implode(',', array_fill(0, count($ids_existentes), '?'));
        $sql .= " AND id NOT IN ($placeholders)";
    }
    $sql .= " ORDER BY nome ASC";

    $stmt = $db->prepare($sql);
    if (!empty($ids_existentes)) {
        $stmt->execute($ids_existentes);
    } else {
        $stmt->execute();
    }
    $clientes_proprietarios = $stmt->fetchAll();

    // Combinar ambos para o select
    $proprietarios = array_merge(
        array_map(function($p) { return ['id' => $p['id'], 'nome' => $p['nome_razao_social'], 'tipo' => 'proprietario']; }, $proprietarios_tabela),
        array_map(function($c) { return ['id' => $c['id'], 'nome' => $c['nome'], 'tipo' => 'cliente']; }, $clientes_proprietarios)
    );
}

$page_title = 'Propriedades';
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
        <h1>Propriedades</h1>
        <a href="?acao=novo" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nova Propriedade
        </a>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar por código, endereço ou bairro..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <select name="tipo">
                <option value="">Todos os tipos</option>
                <option value="apartamento" <?php echo $tipo === 'apartamento' ? 'selected' : ''; ?>>Apartamento</option>
                <option value="casa" <?php echo $tipo === 'casa' ? 'selected' : ''; ?>>Casa</option>
                <option value="comercial" <?php echo $tipo === 'comercial' ? 'selected' : ''; ?>>Comercial</option>
                <option value="terreno" <?php echo $tipo === 'terreno' ? 'selected' : ''; ?>>Terreno</option>
                <option value="chacara" <?php echo $tipo === 'chacara' ? 'selected' : ''; ?>>Chácara</option>
                <option value="sitio" <?php echo $tipo === 'sitio' ? 'selected' : ''; ?>>Sítio</option>
                <option value="outros" <?php echo $tipo === 'outros' ? 'selected' : ''; ?>>Outros</option>
            </select>
            <select name="status">
                <option value="">Todos os status</option>
                <option value="disponivel" <?php echo $status === 'disponivel' ? 'selected' : ''; ?>>Disponível</option>
                <option value="alugado" <?php echo $status === 'alugado' ? 'selected' : ''; ?>>Alugado</option>
                <option value="vendido" <?php echo $status === 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                <option value="reservado" <?php echo $status === 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                <option value="manutencao" <?php echo $status === 'manutencao' ? 'selected' : ''; ?>>Manutenção</option>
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
                    <th>Código</th>
                    <th>Tipo</th>
                    <th>Endereço</th>
                    <th>Bairro</th>
                    <th>Proprietário</th>
                    <th>Status</th>
                    <th>Valor Aluguel</th>
                    <th>Valor Venda</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($propriedades)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Nenhuma propriedade encontrada.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($propriedades as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['codigo']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($p['tipo']); ?></span></td>
                            <td><?php echo htmlspecialchars($p['endereco']) . ', ' . htmlspecialchars($p['numero']); ?></td>
                            <td><?php echo htmlspecialchars($p['bairro']); ?></td>
                            <td><?php echo htmlspecialchars($p['proprietario_nome']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($p['status']); ?></span></td>
                            <td><?php echo $p['valor_aluguel'] ? formatar_dinheiro($p['valor_aluguel']) : '-'; ?></td>
                            <td><?php echo $p['valor_venda'] ? formatar_dinheiro($p['valor_venda']) : '-'; ?></td>
                            <td class="actions">
                                <a href="?acao=editar&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir esta propriedade?');">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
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
        <h1><?php echo $acao === 'novo' ? 'Nova' : 'Editar'; ?> Propriedade</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <?php if (empty($proprietarios)): ?>
        <div class="alert alert-warning">
            <strong>Atenção!</strong> É necessário cadastrar pelo menos um cliente com tipo "Proprietário" antes de cadastrar propriedades.
            <br><a href="clientes.php?acao=novo">Cadastrar Cliente/Proprietário</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($propriedade): ?>
            <input type="hidden" name="id" value="<?php echo $propriedade['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados Básicos</h2>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="codigo">Código:</label>
                    <input type="text" id="codigo" name="codigo" 
                           value="<?php echo $propriedade['codigo'] ?? ''; ?>"
                           placeholder="Auto-gerado se vazio">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="tipo">Tipo: *</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Selecione...</option>
                        <option value="apartamento" <?php echo ($propriedade['tipo'] ?? '') === 'apartamento' ? 'selected' : ''; ?>>Apartamento</option>
                        <option value="casa" <?php echo ($propriedade['tipo'] ?? '') === 'casa' ? 'selected' : ''; ?>>Casa</option>
                        <option value="comercial" <?php echo ($propriedade['tipo'] ?? '') === 'comercial' ? 'selected' : ''; ?>>Comercial</option>
                        <option value="terreno" <?php echo ($propriedade['tipo'] ?? '') === 'terreno' ? 'selected' : ''; ?>>Terreno</option>
                        <option value="chacara" <?php echo ($propriedade['tipo'] ?? '') === 'chacara' ? 'selected' : ''; ?>>Chácara</option>
                        <option value="sitio" <?php echo ($propriedade['tipo'] ?? '') === 'sitio' ? 'selected' : ''; ?>>Sítio</option>
                        <option value="outros" <?php echo ($propriedade['tipo'] ?? '') === 'outros' ? 'selected' : ''; ?>>Outros</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="finalidade">Finalidade: *</label>
                    <select id="finalidade" name="finalidade" required>
                        <option value="aluguel" <?php echo ($propriedade['finalidade'] ?? '') === 'aluguel' ? 'selected' : ''; ?>>Aluguel</option>
                        <option value="venda" <?php echo ($propriedade['finalidade'] ?? '') === 'venda' ? 'selected' : ''; ?>>Venda</option>
                        <option value="ambos" <?php echo ($propriedade['finalidade'] ?? '') === 'ambos' ? 'selected' : ''; ?>>Ambos</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="status">Status: *</label>
                    <select id="status" name="status" required>
                        <option value="disponivel" <?php echo ($propriedade['status'] ?? 'disponivel') === 'disponivel' ? 'selected' : ''; ?>>Disponível</option>
                        <option value="alugado" <?php echo ($propriedade['status'] ?? '') === 'alugado' ? 'selected' : ''; ?>>Alugado</option>
                        <option value="vendido" <?php echo ($propriedade['status'] ?? '') === 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                        <option value="reservado" <?php echo ($propriedade['status'] ?? '') === 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                        <option value="manutencao" <?php echo ($propriedade['status'] ?? '') === 'manutencao' ? 'selected' : ''; ?>>Manutenção</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="proprietario_id">Proprietário: *</label>
                    <select id="proprietario_id" name="proprietario_id" required>
                        <option value="">Selecione um proprietário...</option>
                        <?php if (!empty($proprietarios)): ?>
                            <?php foreach ($proprietarios as $prop): ?>
                                <option value="<?php echo $prop['id']; ?>" 
                                        <?php echo ($propriedade['proprietario_id'] ?? '') == $prop['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($prop['nome']); ?>
                                    <?php if ($prop['tipo'] === 'cliente'): ?> (Cliente)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php if (empty($proprietarios)): ?>
                        <small style="color: #dc3545;">Nenhum proprietário encontrado. <a href="clientes.php?acao=novo">Cadastrar Cliente/Proprietário</a></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Endereço</h2>
            
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="endereco">Endereço: *</label>
                    <input type="text" id="endereco" name="endereco" required 
                           value="<?php echo $propriedade['endereco'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="numero">Número:</label>
                    <input type="text" id="numero" name="numero" 
                           value="<?php echo $propriedade['numero'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="andar">Andar/AP:</label>
                    <input type="text" id="andar" name="andar" 
                           value="<?php echo $propriedade['andar'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="complemento">Complemento:</label>
                    <input type="text" id="complemento" name="complemento" 
                           value="<?php echo $propriedade['complemento'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="bairro">Bairro: *</label>
                    <input type="text" id="bairro" name="bairro" required 
                           value="<?php echo $propriedade['bairro'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="cep">CEP:</label>
                    <input type="text" id="cep" name="cep" 
                           value="<?php echo $propriedade['cep'] ?? ''; ?>"
                           placeholder="00000-000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="cidade">Cidade: *</label>
                    <input type="text" id="cidade" name="cidade" required 
                           value="<?php echo $propriedade['cidade'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="estado">Estado: *</label>
                    <input type="text" id="estado" name="estado" required 
                           value="<?php echo $propriedade['estado'] ?? ''; ?>"
                           maxlength="2" placeholder="SP">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Características</h2>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="area_total">Área Total (m²):</label>
                    <input type="text" id="area_total" name="area_total" 
                           value="<?php echo $propriedade['area_total'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="area_construida">Área Construída (m²):</label>
                    <input type="text" id="area_construida" name="area_construida" 
                           value="<?php echo $propriedade['area_construida'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="quartos">Quartos:</label>
                    <input type="number" id="quartos" name="quartos" min="0"
                           value="<?php echo $propriedade['quartos'] ?? 0; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="suites">Suítes:</label>
                    <input type="number" id="suites" name="suites" min="0"
                           value="<?php echo $propriedade['suites'] ?? 0; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="banheiros">Banheiros:</label>
                    <input type="number" id="banheiros" name="banheiros" min="0"
                           value="<?php echo $propriedade['banheiros'] ?? 0; ?>">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="vagas_garagem">Vagas Garagem:</label>
                    <input type="number" id="vagas_garagem" name="vagas_garagem" min="0"
                           value="<?php echo $propriedade['vagas_garagem'] ?? 0; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Valores</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="valor_aluguel">Valor Aluguel:</label>
                    <input type="text" id="valor_aluguel" name="valor_aluguel" 
                           value="<?php echo $propriedade['valor_aluguel'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="valor_venda">Valor Venda:</label>
                    <input type="text" id="valor_venda" name="valor_venda" 
                           value="<?php echo $propriedade['valor_venda'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="valor_condominio">Valor Condomínio:</label>
                    <input type="text" id="valor_condominio" name="valor_condominio" 
                           value="<?php echo $propriedade['valor_condominio'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="valor_iptu">Valor IPTU:</label>
                    <input type="text" id="valor_iptu" name="valor_iptu" 
                           value="<?php echo $propriedade['valor_iptu'] ?? ''; ?>"
                           placeholder="0,00">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Descrição e Observações</h2>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" rows="4"><?php echo $propriedade['descricao'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" rows="3"><?php echo $propriedade['observacoes'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Propriedade
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
