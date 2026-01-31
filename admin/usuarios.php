<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Verificar se é admin
verificar_permissao('admin');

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
                'nome' => limpar_entrada($_POST['nome']),
                'email' => limpar_entrada($_POST['email']),
                'perfil' => $_POST['perfil'],
                'ativo' => isset($_POST['ativo']) ? 1 : 0
            ];
            
            try {
                if (!empty($_POST['id'])) {
                    // Atualizar
                    $sql = "UPDATE usuarios SET nome = :nome, email = :email, perfil = :perfil, ativo = :ativo";
                    
                    // Se uma nova senha foi fornecida, atualizar também
                    if (!empty($_POST['senha'])) {
                        $sql .= ", senha = :senha";
                        $dados['senha'] = password_hash($_POST['senha'], PASSWORD_DEFAULT);
                    }
                    
                    $sql .= " WHERE id = :id";
                    $dados['id'] = $_POST['id'];
                    
                    $stmt = $db->prepare($sql);
                    $stmt->execute($dados);
                    
                    $mensagem = 'Usuário atualizado com sucesso!';
                    $id = $_POST['id'];
                    $acao = 'editar';
                } else {
                    // Inserir
                    if (empty($_POST['senha'])) {
                        $erro = 'A senha é obrigatória para novos usuários!';
                    } else {
                        $dados['senha'] = password_hash($_POST['senha'], PASSWORD_DEFAULT);
                        
                        $sql = "INSERT INTO usuarios (nome, email, senha, perfil, ativo) VALUES (:nome, :email, :senha, :perfil, :ativo)";
                        $stmt = $db->prepare($sql);
                        $stmt->execute($dados);
                        
                        $mensagem = 'Usuário cadastrado com sucesso!';
                        $id = $db->lastInsertId();
                        $acao = 'editar';
                    }
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao salvar usuário: ' . $e->getMessage();
            }
        } elseif ($_POST['acao'] === 'excluir') {
            try {
                // Não permitir excluir o próprio usuário
                if ($_POST['id'] == $_SESSION['usuario_id']) {
                    $erro = 'Você não pode excluir seu próprio usuário!';
                } else {
                    $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $mensagem = 'Usuário excluído com sucesso!';
                    $acao = 'listar';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao excluir usuário: ' . $e->getMessage();
            }
        }
    }
}

// Buscar dados para edição
$usuario = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        $erro = 'Usuário não encontrado!';
        $acao = 'listar';
    }
}

// Listar usuários
if ($acao === 'listar') {
    $stmt = $db->query("SELECT * FROM usuarios ORDER BY nome ASC");
    $usuarios = $stmt->fetchAll();
}

$page_title = 'Usuários';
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
        <h1>Usuários</h1>
        <a href="?acao=novo" class="btn btn-primary">
            <i class="fas fa-plus"></i> Novo Usuário
        </a>
    </div>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Perfil</th>
                    <th>Status</th>
                    <th>Data Criação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="7" class="text-center">Nenhum usuário encontrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['nome']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($u['perfil']); ?></span></td>
                            <td>
                                <?php if ($u['ativo']): ?>
                                    <span style="color: green;">● Ativo</span>
                                <?php else: ?>
                                    <span style="color: red;">● Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatar_data($u['data_criacao']); ?></td>
                            <td class="actions">
                                <a href="?acao=editar&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir este usuário?');">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Excluir">
                                            <i class="fas fa-trash"></i>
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

<?php elseif ($acao === 'novo' || $acao === 'editar'): ?>
    <div class="page-header">
        <h1><?php echo $acao === 'novo' ? 'Novo' : 'Editar'; ?> Usuário</h1>
        <a href="?acao=listar" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    
    <form method="POST" class="form-horizontal">
        <input type="hidden" name="acao" value="salvar">
        <?php if ($usuario): ?>
            <input type="hidden" name="id" value="<?php echo $usuario['id']; ?>">
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Dados do Usuário</h2>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="nome">Nome Completo: *</label>
                    <input type="text" id="nome" name="nome" required 
                           value="<?php echo $usuario['nome'] ?? ''; ?>">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="email">E-mail: *</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo $usuario['email'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="senha">Senha: <?php echo $usuario ? '' : '*'; ?></label>
                    <input type="password" id="senha" name="senha" 
                           <?php echo $usuario ? '' : 'required'; ?>
                           placeholder="<?php echo $usuario ? 'Deixe em branco para manter a senha atual' : ''; ?>">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="perfil">Perfil: *</label>
                    <select id="perfil" name="perfil" required>
                        <option value="usuario" <?php echo ($usuario['perfil'] ?? '') === 'usuario' ? 'selected' : ''; ?>>Usuário</option>
                        <option value="corretor" <?php echo ($usuario['perfil'] ?? '') === 'corretor' ? 'selected' : ''; ?>>Corretor</option>
                        <option value="gerente" <?php echo ($usuario['perfil'] ?? '') === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                        <option value="admin" <?php echo ($usuario['perfil'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-12">
                    <label>
                        <input type="checkbox" name="ativo" value="1" 
                               <?php echo ($usuario['ativo'] ?? 1) ? 'checked' : ''; ?>>
                        Usuário Ativo
                    </label>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Usuário
            </button>
            <a href="?acao=listar" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
