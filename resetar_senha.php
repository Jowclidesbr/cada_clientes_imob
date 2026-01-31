<?php
/**
 * Script para resetar a senha do administrador
 * Execute este arquivo uma vez para corrigir a senha
 * Depois delete ou renomeie este arquivo por segurança
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Nova senha: admin123
    $nova_senha = 'admin123';
    $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
    
    // Verificar se o usuário admin existe
    $stmt = $db->query("SELECT id FROM usuarios WHERE email = 'admin@imobiliaria.com'");
    $admin = $stmt->fetch();
    
    if ($admin) {
        // Atualizar senha
        $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE email = 'admin@imobiliaria.com'");
        $stmt->execute([$senha_hash]);
        echo "✓ Senha do administrador atualizada com sucesso!<br>";
    } else {
        // Criar usuário admin
        $stmt = $db->prepare("INSERT INTO usuarios (nome, email, senha, perfil, ativo) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Administrador', 'admin@imobiliaria.com', $senha_hash, 'admin', 1]);
        echo "✓ Usuário administrador criado com sucesso!<br>";
    }
    
    echo "<br>";
    echo "<strong>Credenciais de acesso:</strong><br>";
    echo "E-mail: admin@imobiliaria.com<br>";
    echo "Senha: admin123<br>";
    echo "<br>";
    echo "<strong style='color: red;'>IMPORTANTE: Delete ou renomeie este arquivo (resetar_senha.php) após usar!</strong><br>";
    echo "<br>";
    echo "<a href='login.php'>Ir para o Login</a>";
    
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
