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
            // Dados pessoais
            $dados = [
                'nome' => limpar_entrada($_POST['nome']),
                'cpf' => limpar_entrada($_POST['cpf']),
                'rg' => limpar_entrada($_POST['rg']),
                'data_nascimento' => formatar_data_bd($_POST['data_nascimento']),
                'nacionalidade' => limpar_entrada($_POST['nacionalidade']),
                'estado_civil' => $_POST['estado_civil'],
                'profissao' => limpar_entrada($_POST['profissao']),
                'email' => limpar_entrada($_POST['email']),
                'telefone' => limpar_entrada($_POST['telefone']),
                'celular' => limpar_entrada($_POST['celular']),
                
                // Endereço residencial
                'endereco_residencial' => limpar_entrada($_POST['endereco_residencial']),
                'bairro_residencial' => limpar_entrada($_POST['bairro_residencial']),
                'cidade_residencial' => limpar_entrada($_POST['cidade_residencial']),
                'estado_residencial' => limpar_entrada($_POST['estado_residencial']),
                'cep_residencial' => limpar_entrada($_POST['cep_residencial']),
                
                // Dados profissionais
                'empresa' => limpar_entrada($_POST['empresa']),
                'tempo_servico' => limpar_entrada($_POST['tempo_servico']),
                'endereco_comercial' => limpar_entrada($_POST['endereco_comercial']),
                'cidade_comercial' => limpar_entrada($_POST['cidade_comercial']),
                'estado_comercial' => limpar_entrada($_POST['estado_comercial']),
                'telefone_comercial' => limpar_entrada($_POST['telefone_comercial']),
                'celular_comercial' => limpar_entrada($_POST['celular_comercial']),
                'salario' => str_replace(['.', ','], ['', '.'], $_POST['salario']),
                'outras_rendas' => limpar_entrada($_POST['outras_rendas']),
                
                // Dados bancários
                'banco' => limpar_entrada($_POST['banco']),
                'agencia' => limpar_entrada($_POST['agencia']),
                'conta' => limpar_entrada($_POST['conta']),
                'cliente_desde' => formatar_data_bd($_POST['cliente_desde']),
                
                // Veículos
                'veiculos' => limpar_entrada($_POST['veiculos']),
                'observacoes' => limpar_entrada($_POST['observacoes']),
                
                // Dados do cônjuge
                'nome_conjuge' => limpar_entrada($_POST['nome_conjuge']),
                'cpf_conjuge' => limpar_entrada($_POST['cpf_conjuge']),
                'rg_conjuge' => limpar_entrada($_POST['rg_conjuge']),
                'data_nascimento_conjuge' => formatar_data_bd($_POST['data_nascimento_conjuge']),
                'nacionalidade_conjuge' => limpar_entrada($_POST['nacionalidade_conjuge']),
                'estado_civil_conjuge' => limpar_entrada($_POST['estado_civil_conjuge']),
                'profissao_conjuge' => limpar_entrada($_POST['profissao_conjuge']),
                'email_conjuge' => limpar_entrada($_POST['email_conjuge']),
                'telefone_conjuge' => limpar_entrada($_POST['telefone_conjuge']),
                'celular_conjuge' => limpar_entrada($_POST['celular_conjuge']),
                'endereco_conjuge' => limpar_entrada($_POST['endereco_conjuge']),
                'bairro_conjuge' => limpar_entrada($_POST['bairro_conjuge']),
                'cidade_conjuge' => limpar_entrada($_POST['cidade_conjuge']),
                'estado_conjuge' => limpar_entrada($_POST['estado_conjuge']),
                'cep_conjuge' => limpar_entrada($_POST['cep_conjuge']),
                'empresa_conjuge' => limpar_entrada($_POST['empresa_conjuge']),
                'tempo_servico_conjuge' => limpar_entrada($_POST['tempo_servico_conjuge']),
                'endereco_comercial_conjuge' => limpar_entrada($_POST['endereco_comercial_conjuge']),
                'cidade_comercial_conjuge' => limpar_entrada($_POST['cidade_comercial_conjuge']),
                'estado_comercial_conjuge' => limpar_entrada($_POST['estado_comercial_conjuge']),
                'telefone_comercial_conjuge' => limpar_entrada($_POST['telefone_comercial_conjuge']),
                'celular_comercial_conjuge' => limpar_entrada($_POST['celular_comercial_conjuge']),
                'salario_conjuge' => !empty($_POST['salario_conjuge']) ? str_replace(['.', ','], ['', '.'], $_POST['salario_conjuge']) : null,
                'outras_rendas_conjuge' => limpar_entrada($_POST['outras_rendas_conjuge']),
                'banco_conjuge' => limpar_entrada($_POST['banco_conjuge']),
                'agencia_conjuge' => limpar_entrada($_POST['agencia_conjuge']),
                'conta_conjuge' => limpar_entrada($_POST['conta_conjuge']),
                'cliente_desde_conjuge' => formatar_data_bd($_POST['cliente_desde_conjuge']),
                'veiculos_conjuge' => limpar_entrada($_POST['veiculos_conjuge']),
                'observacoes_conjuge' => limpar_entrada($_POST['observacoes_conjuge']),
                
                'tipo' => $_POST['tipo'],
                'usuario_id' => $_SESSION['usuario_id']
            ];
            
            try {
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $campos = [];
                    foreach ($dados as $campo => $valor) {
                        $campos[] = "$campo = :$campo";
                    }
                    
                    $sql = "UPDATE clientes SET " . implode(', ', $campos) . " WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute(array_merge($dados, ['id' => $_POST['id']]));
                    
                    $mensagem = 'Cliente atualizado com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Inserir
                    $campos = array_keys($dados);
                    $placeholders = array_map(function($campo) { return ":$campo"; }, $campos);
                    
                    $sql = "INSERT INTO clientes (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    $mensagem = 'Cliente cadastrado com sucesso!';
                    $id = $db->lastInsertId();
                    $acao = 'editar';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar cliente: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                $stmt = $db->prepare("DELETE FROM clientes WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensagem = 'Cliente excluído com sucesso!';
                $acao = 'listar';
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir cliente: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$cliente = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    
    if (!$cliente) {
        $erro = 'Cliente não encontrado!';
        $acao = 'listar';
    }
}

// Listar clientes
if ($acao === 'listar') {
    $filtro = $_GET['filtro'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    
    $sql = "SELECT * FROM clientes WHERE 1=1";
    $params = [];
    
    if (!empty($filtro)) {
        $sql .= " AND (nome LIKE ? OR cpf LIKE ? OR email LIKE ?)";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
        $params[] = "%$filtro%";
    }
    
    if (!empty($tipo)) {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    
    $sql .= " ORDER BY nome ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll();
}

$page_title = 'Clientes';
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
        <h1>Clientes</h1>
        <a href="?acao=novo" class="btn btn-primary">
            <i class="fas fa-plus"></i> Novo Cliente
        </a>
    </div>
    
    <div class="filters">
        <form method="GET" class="filter-form">
            <input type="hidden" name="acao" value="listar">
            <input type="text" name="filtro" placeholder="Buscar por nome, CPF ou e-mail..." 
                   value="<?php echo htmlspecialchars($filtro); ?>">
            <select name="tipo">
                <option value="">Todos os tipos</option>
                <option value="locatario" <?php echo $tipo === 'locatario' ? 'selected' : ''; ?>>Locatário</option>
                <option value="proprietario" <?php echo $tipo === 'proprietario' ? 'selected' : ''; ?>>Proprietário</option>
                <option value="ambos" <?php echo $tipo === 'ambos' ? 'selected' : ''; ?>>Ambos</option>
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
                    <th>ID</th>
                    <th>Nome</th>
                    <th>CPF</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Tipo</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clientes)): ?>
                    <tr>
                        <td colspan="7" class="text-center">Nenhum cliente encontrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clientes as $c): ?>
                        <tr>
                            <td><?php echo $c['id']; ?></td>
                            <td><?php echo htmlspecialchars($c['nome']); ?></td>
                            <td><?php echo formatar_cpf($c['cpf']); ?></td>
                            <td><?php echo formatar_telefone($c['celular']); ?></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($c['tipo']); ?></span></td>
                            <td class="actions">
                                <a href="?acao=editar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir este cliente?');">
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
        <h1><?php echo $acao === 'novo' ? 'Novo' : 'Editar'; ?> Cliente</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($cliente): ?>
            <input type="hidden" name="id" value="<?php echo $cliente['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados Pessoais</h2>
            
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="nome">Nome Completo: *</label>
                    <input type="text" id="nome" name="nome" required 
                           value="<?php echo $cliente['nome'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="tipo">Tipo: *</label>
                    <select id="tipo" name="tipo" required>
                        <option value="locatario" <?php echo ($cliente['tipo'] ?? '') === 'locatario' ? 'selected' : ''; ?>>Locatário</option>
                        <option value="proprietario" <?php echo ($cliente['tipo'] ?? '') === 'proprietario' ? 'selected' : ''; ?>>Proprietário</option>
                        <option value="ambos" <?php echo ($cliente['tipo'] ?? '') === 'ambos' ? 'selected' : ''; ?>>Ambos</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cpf">CPF: *</label>
                    <input type="text" id="cpf" name="cpf" required 
                           value="<?php echo $cliente['cpf'] ?? ''; ?>" 
                           placeholder="000.000.000-00">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="rg">RG:</label>
                    <input type="text" id="rg" name="rg" 
                           value="<?php echo $cliente['rg'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="data_nascimento">Data de Nascimento:</label>
                    <input type="text" id="data_nascimento" name="data_nascimento" 
                           value="<?php echo formatar_data($cliente['data_nascimento'] ?? ''); ?>" 
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="nacionalidade">Nacionalidade:</label>
                    <input type="text" id="nacionalidade" name="nacionalidade" 
                           value="<?php echo $cliente['nacionalidade'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="estado_civil">Estado Civil:</label>
                    <select id="estado_civil" name="estado_civil">
                        <option value="solteiro" <?php echo ($cliente['estado_civil'] ?? '') === 'solteiro' ? 'selected' : ''; ?>>Solteiro(a)</option>
                        <option value="casado" <?php echo ($cliente['estado_civil'] ?? '') === 'casado' ? 'selected' : ''; ?>>Casado(a)</option>
                        <option value="divorciado" <?php echo ($cliente['estado_civil'] ?? '') === 'divorciado' ? 'selected' : ''; ?>>Divorciado(a)</option>
                        <option value="viuvo" <?php echo ($cliente['estado_civil'] ?? '') === 'viuvo' ? 'selected' : ''; ?>>Viúvo(a)</option>
                        <option value="uniao_estavel" <?php echo ($cliente['estado_civil'] ?? '') === 'uniao_estavel' ? 'selected' : ''; ?>>União Estável</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <label for="profissao">Profissão:</label>
                    <input type="text" id="profissao" name="profissao" 
                           value="<?php echo $cliente['profissao'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" 
                           value="<?php echo $cliente['telefone'] ?? ''; ?>" 
                           placeholder="(00) 0000-0000">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="celular">Celular:</label>
                    <input type="text" id="celular" name="celular" 
                           value="<?php echo $cliente['celular'] ?? ''; ?>" 
                           placeholder="(00) 00000-0000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo $cliente['email'] ?? ''; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Endereço Residencial</h2>
            
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="endereco_residencial">Endereço:</label>
                    <input type="text" id="endereco_residencial" name="endereco_residencial" 
                           value="<?php echo $cliente['endereco_residencial'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="bairro_residencial">Bairro:</label>
                    <input type="text" id="bairro_residencial" name="bairro_residencial" 
                           value="<?php echo $cliente['bairro_residencial'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-5">
                    <label for="cidade_residencial">Cidade:</label>
                    <input type="text" id="cidade_residencial" name="cidade_residencial" 
                           value="<?php echo $cliente['cidade_residencial'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="estado_residencial">Estado:</label>
                    <input type="text" id="estado_residencial" name="estado_residencial" 
                           value="<?php echo $cliente['estado_residencial'] ?? ''; ?>" 
                           maxlength="2" placeholder="SP">
                </div>
                
                <div class="form-group col-md-5">
                    <label for="cep_residencial">CEP:</label>
                    <input type="text" id="cep_residencial" name="cep_residencial" 
                           value="<?php echo $cliente['cep_residencial'] ?? ''; ?>" 
                           placeholder="00000-000">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Dados Profissionais</h2>
            
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="empresa">Empresa onde Trabalha:</label>
                    <input type="text" id="empresa" name="empresa" 
                           value="<?php echo $cliente['empresa'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="tempo_servico">Tempo de Serviço:</label>
                    <input type="text" id="tempo_servico" name="tempo_servico" 
                           value="<?php echo $cliente['tempo_servico'] ?? ''; ?>" 
                           placeholder="Ex: 2 anos">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="endereco_comercial">Endereço Comercial:</label>
                    <input type="text" id="endereco_comercial" name="endereco_comercial" 
                           value="<?php echo $cliente['endereco_comercial'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-5">
                    <label for="cidade_comercial">Cidade:</label>
                    <input type="text" id="cidade_comercial" name="cidade_comercial" 
                           value="<?php echo $cliente['cidade_comercial'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="estado_comercial">Estado:</label>
                    <input type="text" id="estado_comercial" name="estado_comercial" 
                           value="<?php echo $cliente['estado_comercial'] ?? ''; ?>" 
                           maxlength="2" placeholder="SP">
                </div>
                
                <div class="form-group col-md-5">
                    <label for="telefone_comercial">Telefone Comercial:</label>
                    <input type="text" id="telefone_comercial" name="telefone_comercial" 
                           value="<?php echo $cliente['telefone_comercial'] ?? ''; ?>" 
                           placeholder="(00) 0000-0000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="celular_comercial">Celular Comercial:</label>
                    <input type="text" id="celular_comercial" name="celular_comercial" 
                           value="<?php echo $cliente['celular_comercial'] ?? ''; ?>" 
                           placeholder="(00) 00000-0000">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="salario">Salário/Retirada:</label>
                    <input type="text" id="salario" name="salario" 
                           value="<?php echo $cliente['salario'] ?? ''; ?>" 
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="outras_rendas">Outras Fontes de Renda:</label>
                    <input type="text" id="outras_rendas" name="outras_rendas" 
                           value="<?php echo $cliente['outras_rendas'] ?? ''; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Dados Bancários</h2>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="banco">Banco:</label>
                    <input type="text" id="banco" name="banco" 
                           value="<?php echo $cliente['banco'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="agencia">Agência:</label>
                    <input type="text" id="agencia" name="agencia" 
                           value="<?php echo $cliente['agencia'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="conta">Conta:</label>
                    <input type="text" id="conta" name="conta" 
                           value="<?php echo $cliente['conta'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="cliente_desde">Cliente Desde:</label>
                    <input type="text" id="cliente_desde" name="cliente_desde" 
                           value="<?php echo formatar_data($cliente['cliente_desde'] ?? ''); ?>" 
                           placeholder="DD/MM/AAAA">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Veículos e Observações</h2>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="veiculos">Veículos (Marca/Modelo/Ano):</label>
                    <input type="text" id="veiculos" name="veiculos" 
                           value="<?php echo $cliente['veiculos'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" rows="3"><?php echo $cliente['observacoes'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Dados do Cônjuge (Opcional)</h2>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="nome_conjuge">Nome do Cônjuge:</label>
                    <input type="text" id="nome_conjuge" name="nome_conjuge" 
                           value="<?php echo $cliente['nome_conjuge'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cpf_conjuge">CPF:</label>
                    <input type="text" id="cpf_conjuge" name="cpf_conjuge" 
                           value="<?php echo $cliente['cpf_conjuge'] ?? ''; ?>" 
                           placeholder="000.000.000-00">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="rg_conjuge">RG:</label>
                    <input type="text" id="rg_conjuge" name="rg_conjuge" 
                           value="<?php echo $cliente['rg_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="data_nascimento_conjuge">Data de Nascimento:</label>
                    <input type="text" id="data_nascimento_conjuge" name="data_nascimento_conjuge" 
                           value="<?php echo formatar_data($cliente['data_nascimento_conjuge'] ?? ''); ?>" 
                           placeholder="DD/MM/AAAA">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="nacionalidade_conjuge">Nacionalidade:</label>
                    <input type="text" id="nacionalidade_conjuge" name="nacionalidade_conjuge" 
                           value="<?php echo $cliente['nacionalidade_conjuge'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="estado_civil_conjuge">Estado Civil:</label>
                    <input type="text" id="estado_civil_conjuge" name="estado_civil_conjuge" 
                           value="<?php echo $cliente['estado_civil_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="profissao_conjuge">Profissão:</label>
                    <input type="text" id="profissao_conjuge" name="profissao_conjuge" 
                           value="<?php echo $cliente['profissao_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="telefone_conjuge">Telefone:</label>
                    <input type="text" id="telefone_conjuge" name="telefone_conjuge" 
                           value="<?php echo $cliente['telefone_conjuge'] ?? ''; ?>" 
                           placeholder="(00) 0000-0000">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="celular_conjuge">Celular:</label>
                    <input type="text" id="celular_conjuge" name="celular_conjuge" 
                           value="<?php echo $cliente['celular_conjuge'] ?? ''; ?>" 
                           placeholder="(00) 00000-0000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="email_conjuge">E-mail:</label>
                    <input type="email" id="email_conjuge" name="email_conjuge" 
                           value="<?php echo $cliente['email_conjuge'] ?? ''; ?>">
                </div>
            </div>
            
            <!-- Endereço, dados profissionais e bancários do cônjuge seguem a mesma estrutura -->
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="empresa_conjuge">Empresa onde Trabalha:</label>
                    <input type="text" id="empresa_conjuge" name="empresa_conjuge" 
                           value="<?php echo $cliente['empresa_conjuge'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="tempo_servico_conjuge">Tempo de Serviço:</label>
                    <input type="text" id="tempo_servico_conjuge" name="tempo_servico_conjuge" 
                           value="<?php echo $cliente['tempo_servico_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="salario_conjuge">Salário/Retirada:</label>
                    <input type="text" id="salario_conjuge" name="salario_conjuge" 
                           value="<?php echo $cliente['salario_conjuge'] ?? ''; ?>" 
                           placeholder="0,00">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="outras_rendas_conjuge">Outras Fontes de Renda:</label>
                    <input type="text" id="outras_rendas_conjuge" name="outras_rendas_conjuge" 
                           value="<?php echo $cliente['outras_rendas_conjuge'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="banco_conjuge">Banco:</label>
                    <input type="text" id="banco_conjuge" name="banco_conjuge" 
                           value="<?php echo $cliente['banco_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <label for="agencia_conjuge">Agência:</label>
                    <input type="text" id="agencia_conjuge" name="agencia_conjuge" 
                           value="<?php echo $cliente['agencia_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="conta_conjuge">Conta:</label>
                    <input type="text" id="conta_conjuge" name="conta_conjuge" 
                           value="<?php echo $cliente['conta_conjuge'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="cliente_desde_conjuge">Cliente Desde:</label>
                    <input type="text" id="cliente_desde_conjuge" name="cliente_desde_conjuge" 
                           value="<?php echo formatar_data($cliente['cliente_desde_conjuge'] ?? ''); ?>" 
                           placeholder="DD/MM/AAAA">
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Cliente
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
