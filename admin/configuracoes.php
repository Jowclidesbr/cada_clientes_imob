<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Verificar se é admin
verificar_permissao('admin');

$db = Database::getInstance()->getConnection();
$mensagem = '';
$erro = '';

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Atualizar configurações
        $configuracoes = [
            'email_metodo' => $_POST['email_metodo'],
            'email_smtp_host' => $_POST['email_smtp_host'],
            'email_smtp_port' => $_POST['email_smtp_port'],
            'email_smtp_usuario' => $_POST['email_smtp_usuario'],
            'email_smtp_senha' => $_POST['email_smtp_senha'],
            'email_smtp_seguranca' => $_POST['email_smtp_seguranca'],
            'email_remetente' => $_POST['email_remetente'],
            'email_remetente_nome' => $_POST['email_remetente_nome'],
            'empresa_nome' => $_POST['empresa_nome'],
            'empresa_endereco' => $_POST['empresa_endereco'],
            'empresa_telefone' => $_POST['empresa_telefone'],
            'empresa_email' => $_POST['empresa_email'],
            'empresa_cnpj' => $_POST['empresa_cnpj']
        ];
        
        $stmt = $db->prepare("UPDATE configuracoes SET valor = ? WHERE chave = ?");
        
        foreach ($configuracoes as $chave => $valor) {
            $stmt->execute([$valor, $chave]);
        }
        
        $mensagem = 'Configurações salvas com sucesso!';
    } catch (PDOException $e) {
        $erro = 'Erro ao salvar configurações: ' . $e->getMessage();
    }
}

// Buscar configurações atuais
$stmt = $db->query("SELECT chave, valor FROM configuracoes");
$config = [];
while ($row = $stmt->fetch()) {
    $config[$row['chave']] = $row['valor'];
}

$page_title = 'Configurações';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo $mensagem; ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error"><?php echo $erro; ?></div>
<?php endif; ?>

<div class="page-header">
    <h1>Configurações do Sistema</h1>
</div>

<form method="POST" class="form-horizontal">
    <div class="form-section">
        <h2>Dados da Empresa</h2>
        
        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="empresa_nome">Nome da Empresa:</label>
                <input type="text" id="empresa_nome" name="empresa_nome" 
                       value="<?php echo htmlspecialchars($config['empresa_nome'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="empresa_endereco">Endereço:</label>
                <input type="text" id="empresa_endereco" name="empresa_endereco" 
                       value="<?php echo htmlspecialchars($config['empresa_endereco'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="empresa_telefone">Telefone:</label>
                <input type="text" id="empresa_telefone" name="empresa_telefone" 
                       value="<?php echo htmlspecialchars($config['empresa_telefone'] ?? ''); ?>">
            </div>
            
            <div class="form-group col-md-4">
                <label for="empresa_email">E-mail:</label>
                <input type="email" id="empresa_email" name="empresa_email" 
                       value="<?php echo htmlspecialchars($config['empresa_email'] ?? ''); ?>">
            </div>
            
            <div class="form-group col-md-4">
                <label for="empresa_cnpj">CNPJ:</label>
                <input type="text" id="empresa_cnpj" name="empresa_cnpj" 
                       value="<?php echo htmlspecialchars($config['empresa_cnpj'] ?? ''); ?>">
            </div>
        </div>
    </div>
    
    <div class="form-section">
        <h2>Configurações de E-mail</h2>
        
        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="email_metodo">Método de Envio:</label>
                <select id="email_metodo" name="email_metodo">
                    <option value="phpmail" <?php echo ($config['email_metodo'] ?? '') === 'phpmail' ? 'selected' : ''; ?>>
                        PHPMail (mail() function)
                    </option>
                    <option value="smtp" <?php echo ($config['email_metodo'] ?? '') === 'smtp' ? 'selected' : ''; ?>>
                        SMTP
                    </option>
                </select>
            </div>
        </div>
        
        <div id="smtp-config" style="<?php echo ($config['email_metodo'] ?? '') !== 'smtp' ? 'display: none;' : ''; ?>">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="email_smtp_host">Servidor SMTP:</label>
                    <input type="text" id="email_smtp_host" name="email_smtp_host" 
                           value="<?php echo htmlspecialchars($config['email_smtp_host'] ?? ''); ?>"
                           placeholder="smtp.exemplo.com">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="email_smtp_port">Porta:</label>
                    <input type="text" id="email_smtp_port" name="email_smtp_port" 
                           value="<?php echo htmlspecialchars($config['email_smtp_port'] ?? '587'); ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <label for="email_smtp_seguranca">Segurança:</label>
                    <select id="email_smtp_seguranca" name="email_smtp_seguranca">
                        <option value="tls" <?php echo ($config['email_smtp_seguranca'] ?? '') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                        <option value="ssl" <?php echo ($config['email_smtp_seguranca'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="email_smtp_usuario">Usuário SMTP:</label>
                    <input type="text" id="email_smtp_usuario" name="email_smtp_usuario" 
                           value="<?php echo htmlspecialchars($config['email_smtp_usuario'] ?? ''); ?>">
                </div>
                
                <div class="form-group col-md-6">
                    <label for="email_smtp_senha">Senha SMTP:</label>
                    <input type="password" id="email_smtp_senha" name="email_smtp_senha" 
                           value="<?php echo htmlspecialchars($config['email_smtp_senha'] ?? ''); ?>">
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="email_remetente">E-mail Remetente:</label>
                <input type="email" id="email_remetente" name="email_remetente" 
                       value="<?php echo htmlspecialchars($config['email_remetente'] ?? ''); ?>">
            </div>
            
            <div class="form-group col-md-6">
                <label for="email_remetente_nome">Nome do Remetente:</label>
                <input type="text" id="email_remetente_nome" name="email_remetente_nome" 
                       value="<?php echo htmlspecialchars($config['email_remetente_nome'] ?? ''); ?>">
            </div>
        </div>
    </div>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Salvar Configurações
        </button>
    </div>
</form>

<script>
document.getElementById('email_metodo').addEventListener('change', function() {
    const smtpConfig = document.getElementById('smtp-config');
    if (this.value === 'smtp') {
        smtpConfig.style.display = 'block';
    } else {
        smtpConfig.style.display = 'none';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
