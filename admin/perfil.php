<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

$page_title = 'Meu Perfil';

$db = Database::getInstance()->getConnection();
$mensagem = '';
$erro = '';

// Processar upload de avatar
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_avatar'])) {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['avatar']['name'];
        $filetype = $_FILES['avatar']['type'];
        $filesize = $_FILES['avatar']['size'];
        
        // Verificar extensão
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $erro = 'Formato de arquivo não permitido. Use JPG, PNG ou GIF.';
        } elseif ($filesize > 5 * 1024 * 1024) { // 5MB
            $erro = 'Arquivo muito grande. Tamanho máximo: 5MB.';
        } else {
            // Criar diretório se não existir
            $upload_dir = __DIR__ . '/../uploads/avatars/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Nome único para o arquivo
            $new_filename = 'avatar_' . $_SESSION['usuario_id'] . '_' . time() . '.' . $ext;
            $destination = $upload_dir . $new_filename;
            
            // Debug: verificar se pode escrever no diretório
            if (!is_writable($upload_dir)) {
                $erro = 'Diretório de upload sem permissão de escrita. Contate o administrador.';
            } elseif (move_uploaded_file($_FILES['avatar']['tmp_name'], $destination)) {
                // Remover avatar antigo se existir
                $stmt = $db->prepare("SELECT avatar FROM usuarios WHERE id = ?");
                $stmt->execute([$_SESSION['usuario_id']]);
                $old_avatar = $stmt->fetchColumn();
                
                if ($old_avatar && file_exists(__DIR__ . '/../' . $old_avatar)) {
                    unlink(__DIR__ . '/../' . $old_avatar);
                }
                
                // Atualizar no banco
                $avatar_path = 'uploads/avatars/' . $new_filename;
                $stmt = $db->prepare("UPDATE usuarios SET avatar = ? WHERE id = ?");
                $stmt->execute([$avatar_path, $_SESSION['usuario_id']]);
                
                $mensagem = 'Avatar atualizado com sucesso!';
            } else {
                $erro = 'Erro ao fazer upload do arquivo. Verifique as permissões do diretório.';
            }
        }
    } elseif (isset($_FILES['avatar'])) {
        // Tratar erros específicos do upload
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido pelo servidor.',
            UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido.',
            UPLOAD_ERR_PARTIAL => 'O arquivo foi enviado parcialmente.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária ausente.',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao escrever o arquivo no disco.',
            UPLOAD_ERR_EXTENSION => 'Uma extensão PHP interrompeu o upload.',
        ];
        $erro = isset($upload_errors[$_FILES['avatar']['error']]) 
            ? $upload_errors[$_FILES['avatar']['error']] 
            : 'Erro desconhecido ao fazer upload.';
    } else {
        $erro = 'Selecione um arquivo para upload.';
    }
}

// Processar remoção de avatar
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remover_avatar'])) {
    // Buscar avatar atual
    $stmt = $db->prepare("SELECT avatar FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $avatar = $stmt->fetchColumn();
    
    if ($avatar && file_exists('../' . $avatar)) {
        unlink('../' . $avatar);
    }
    
    // Remover do banco
    $stmt = $db->prepare("UPDATE usuarios SET avatar = NULL WHERE id = ?");
    if ($stmt->execute([$_SESSION['usuario_id']])) {
        $mensagem = 'Foto removida com sucesso!';
    } else {
        $erro = 'Erro ao remover foto.';
    }
}

// Processar atualização de dados
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_perfil'])) {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $telefone = $_POST['telefone'];
    
    // Verificar se email já existe (exceto o próprio usuário)
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
    $stmt->execute([$email, $_SESSION['usuario_id']]);
    
    if ($stmt->fetch()) {
        $erro = 'Este email já está em uso por outro usuário.';
    } else {
        $stmt = $db->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ? WHERE id = ?");
        if ($stmt->execute([$nome, $email, $telefone, $_SESSION['usuario_id']])) {
            $_SESSION['usuario_nome'] = $nome;
            $mensagem = 'Perfil atualizado com sucesso!';
        } else {
            $erro = 'Erro ao atualizar perfil.';
        }
    }
}

// Processar alteração de senha
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['alterar_senha'])) {
    $senha_atual = $_POST['senha_atual'];
    $senha_nova = $_POST['senha_nova'];
    $senha_confirma = $_POST['senha_confirma'];
    
    // Verificar senha atual
    $stmt = $db->prepare("SELECT senha FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $senha_hash = $stmt->fetchColumn();
    
    if (!password_verify($senha_atual, $senha_hash)) {
        $erro = 'Senha atual incorreta.';
    } elseif (strlen($senha_nova) < 6) {
        $erro = 'A nova senha deve ter no mínimo 6 caracteres.';
    } elseif ($senha_nova !== $senha_confirma) {
        $erro = 'As senhas não conferem.';
    } else {
        $novo_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        if ($stmt->execute([$novo_hash, $_SESSION['usuario_id']])) {
            $mensagem = 'Senha alterada com sucesso!';
        } else {
            $erro = 'Erro ao alterar senha.';
        }
    }
}

// Buscar dados do usuário
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user"></i> Meu Perfil</h1>
</div>

<?php if ($mensagem): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $mensagem; ?>
    </div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?>
    </div>
<?php endif; ?>

<div class="perfil-container">
    <!-- Avatar Section -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-camera"></i> Foto de Perfil</h2>
        </div>
        <div class="card-body">
            <div class="avatar-section">
                <div class="avatar-preview">
                    <?php if ($usuario['avatar']): ?>
                        <img src="<?php echo SITE_URL . '/' . $usuario['avatar']; ?>" alt="Avatar" id="avatarPreview">
                    <?php else: ?>
                        <div class="avatar-placeholder-profile" id="avatarPreview">
                            <?php echo strtoupper(substr($usuario['nome'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="avatar-upload">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="upload-btn-wrapper">
                            <button type="button" class="btn btn-primary" onclick="document.getElementById('avatarInput').click()">
                                <i class="fas fa-upload"></i> Escolher Foto
                            </button>
                            <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display: none;" onchange="previewAvatar(this)">
                        </div>
                        <p class="text-muted">JPG, PNG ou GIF. Máximo 5MB.</p>
                        <button type="submit" name="upload_avatar" class="btn btn-success" id="uploadBtn" style="display: none;">
                            <i class="fas fa-check"></i> Salvar Foto
                        </button>
                    </form>
                    
                    <?php if ($usuario['avatar']): ?>
                        <form method="POST" style="margin-top: 10px;">
                            <button type="submit" name="remover_avatar" class="btn btn-danger btn-sm" onclick="return confirm('Deseja remover a foto de perfil?')">
                                <i class="fas fa-trash"></i> Remover Foto
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Dados Pessoais -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-user-edit"></i> Dados Pessoais</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group" style="flex: 2;">
                        <label>Nome Completo *</label>
                        <input type="text" name="nome" class="form-control" value="<?php echo htmlspecialchars($usuario['nome']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Perfil</label>
                        <input type="text" class="form-control" value="<?php echo ucfirst($usuario['perfil']); ?>" disabled>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Telefone</label>
                        <input type="text" name="telefone" class="form-control" value="<?php echo htmlspecialchars($usuario['telefone']); ?>">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="atualizar_perfil" class="btn btn-primary">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Alterar Senha -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-lock"></i> Alterar Senha</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label>Senha Atual *</label>
                    <input type="password" name="senha_atual" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Nova Senha *</label>
                        <input type="password" name="senha_nova" class="form-control" minlength="6" required>
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>
                    <div class="form-group">
                        <label>Confirmar Nova Senha *</label>
                        <input type="password" name="senha_confirma" class="form-control" minlength="6" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="alterar_senha" class="btn btn-warning">
                        <i class="fas fa-key"></i> Alterar Senha
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Informações da Conta -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-info-circle"></i> Informações da Conta</h2>
        </div>
        <div class="card-body">
            <div class="info-row">
                <span class="info-label">Data de Cadastro:</span>
                <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($usuario['data_criacao'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Última Atualização:</span>
                <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($usuario['data_atualizacao'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span class="info-value">
                    <?php if ($usuario['ativo']): ?>
                        <span class="badge badge-success">Ativo</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Inativo</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
</div>

<style>
.perfil-container {
    max-width: 900px;
    margin: 0 auto;
}

.avatar-section {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.avatar-preview {
    flex-shrink: 0;
}

.avatar-preview img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #e9ecef;
}

.avatar-placeholder-profile {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 60px;
    border: 4px solid #e9ecef;
}

.avatar-upload {
    flex: 1;
    min-width: 250px;
}

.upload-btn-wrapper {
    margin-bottom: 10px;
}

.text-muted {
    color: #6c757d;
    font-size: 13px;
    margin: 10px 0;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e9ecef;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: var(--secondary-color);
}

.info-value {
    color: var(--dark-color);
}

.badge-success {
    background: var(--success-color);
}

.badge-danger {
    background: var(--danger-color);
}
</style>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('avatarPreview');
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #e9ecef;">';
            document.getElementById('uploadBtn').style.display = 'inline-block';
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
