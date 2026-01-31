<?php
// Funções auxiliares do sistema

/**
 * Limpa e valida dados de entrada
 */
function limpar_entrada($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Redireciona para uma URL
 */
function redirecionar($url) {
    header("Location: " . SITE_URL . "/" . $url);
    exit();
}

/**
 * Verifica se o usuário está logado
 */
function verificar_login() {
    if (!isset($_SESSION['usuario_id'])) {
        redirecionar('login.php');
    }
}

/**
 * Verifica se o usuário tem permissão específica
 */
function verificar_permissao($perfil_requerido) {
    verificar_login();
    
    $perfis_hierarquia = ['admin' => 4, 'gerente' => 3, 'corretor' => 2, 'usuario' => 1];
    
    if (!isset($_SESSION['usuario_perfil']) || 
        $perfis_hierarquia[$_SESSION['usuario_perfil']] < $perfis_hierarquia[$perfil_requerido]) {
        redirecionar('admin/dashboard.php?erro=sem_permissao');
    }
}

/**
 * Formata data para exibição (YYYY-MM-DD para DD/MM/YYYY)
 */
function formatar_data($data) {
    if (empty($data) || $data == '0000-00-00') {
        return '';
    }
    return date('d/m/Y', strtotime($data));
}

/**
 * Formata data para banco de dados (DD/MM/YYYY para YYYY-MM-DD)
 */
function formatar_data_bd($data) {
    if (empty($data)) {
        return null;
    }
    $partes = explode('/', $data);
    if (count($partes) == 3) {
        return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
    }
    return $data;
}

/**
 * Formata valor monetário
 */
function formatar_dinheiro($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

/**
 * Formata CPF
 */
function formatar_cpf($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
}

/**
 * Formata CNPJ
 */
function formatar_cnpj($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $cnpj);
}

/**
 * Formata telefone
 */
function formatar_telefone($telefone) {
    $telefone = preg_replace('/[^0-9]/', '', $telefone);
    if (strlen($telefone) == 11) {
        return preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $telefone);
    } elseif (strlen($telefone) == 10) {
        return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $telefone);
    }
    return $telefone;
}

/**
 * Formata CEP
 */
function formatar_cep($cep) {
    $cep = preg_replace('/[^0-9]/', '', $cep);
    return preg_replace('/(\d{5})(\d{3})/', '$1-$2', $cep);
}

/**
 * Gera código aleatório
 */
function gerar_codigo($prefixo = '', $tamanho = 6) {
    $numeros = str_pad(rand(0, pow(10, $tamanho) - 1), $tamanho, '0', STR_PAD_LEFT);
    return $prefixo . $numeros;
}

/**
 * Valida CPF
 */
function validar_cpf($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    // Valida primeiro dígito verificador
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}

/**
 * Envia e-mail
 */
function enviar_email($destinatario, $assunto, $mensagem) {
    require_once __DIR__ . '/../config/database.php';
    
    $db = Database::getInstance()->getConnection();
    
    // Buscar configurações de e-mail
    $stmt = $db->query("SELECT chave, valor FROM configuracoes WHERE chave LIKE 'email_%'");
    $config = [];
    while ($row = $stmt->fetch()) {
        $config[$row['chave']] = $row['valor'];
    }
    
    $metodo = $config['email_metodo'] ?? 'phpmail';
    
    if ($metodo == 'smtp') {
        return enviar_email_smtp($destinatario, $assunto, $mensagem, $config);
    } else {
        return enviar_email_phpmail($destinatario, $assunto, $mensagem, $config);
    }
}

/**
 * Envia e-mail via PHPMail
 */
function enviar_email_phpmail($destinatario, $assunto, $mensagem, $config) {
    $remetente = $config['email_remetente'] ?? 'noreply@example.com';
    $remetente_nome = $config['email_remetente_nome'] ?? 'Sistema Imobiliário';
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$remetente_nome} <{$remetente}>\r\n";
    
    return mail($destinatario, $assunto, $mensagem, $headers);
}

/**
 * Envia e-mail via SMTP (requer PHPMailer)
 */
function enviar_email_smtp($destinatario, $assunto, $mensagem, $config) {
    // Implementação com PHPMailer seria adicionada aqui
    // Por enquanto, retorna false
    return false;
}

/**
 * Faz upload de arquivo
 */
function fazer_upload($arquivo, $pasta = 'geral') {
    if (!isset($arquivo) || $arquivo['error'] != UPLOAD_ERR_OK) {
        return false;
    }
    
    $diretorio = UPLOAD_DIR . $pasta . '/';
    if (!file_exists($diretorio)) {
        mkdir($diretorio, 0777, true);
    }
    
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    $nome_arquivo = uniqid() . '.' . $extensao;
    $caminho_completo = $diretorio . $nome_arquivo;
    
    if (move_uploaded_file($arquivo['tmp_name'], $caminho_completo)) {
        return $pasta . '/' . $nome_arquivo;
    }
    
    return false;
}

/**
 * Remove arquivo
 */
function remover_arquivo($caminho) {
    $caminho_completo = UPLOAD_DIR . $caminho;
    if (file_exists($caminho_completo)) {
        return unlink($caminho_completo);
    }
    return false;
}

/**
 * Registra log de atividade
 */
function registrar_log($acao, $descricao, $tabela = null, $registro_id = null) {
    // Implementação de log pode ser adicionada aqui
    return true;
}

/**
 * Gera HTML para email de cobrança
 */
function gerar_html_cobranca($cobranca) {
    $html = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background-color: #2563eb; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .info-box { background-color: #f3f4f6; border-left: 4px solid #2563eb; padding: 15px; margin: 20px 0; }
            .valores { background-color: #fff; border: 1px solid #e5e7eb; padding: 15px; margin: 20px 0; }
            .total { font-size: 24px; font-weight: bold; color: #2563eb; }
            .footer { background-color: #f9fafb; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Cobrança de Aluguel</h1>
        </div>
        <div class='content'>
            <p>Prezado(a) <strong>" . htmlspecialchars($cobranca['cliente_nome']) . "</strong>,</p>
            <p>Este é um lembrete sobre o vencimento do aluguel do imóvel:</p>
            <div class='info-box'>
                <strong>Imóvel:</strong> " . htmlspecialchars($cobranca['endereco']) . ", " . htmlspecialchars($cobranca['numero']) . "<br>
                <strong>Código:</strong> " . htmlspecialchars($cobranca['propriedade_codigo']) . "<br>
                <strong>Contrato:</strong> " . htmlspecialchars($cobranca['numero_contrato']) . "
            </div>
            <div class='valores'>
                <h3>Valores a Pagar:</h3>
                <table width='100%'>
                    <tr><td>Valor do Aluguel:</td><td align='right'><strong>R$ " . number_format($cobranca['valor_aluguel'], 2, ',', '.') . "</strong></td></tr>";
    
    if ($cobranca['valor_condominio']) {
        $html .= "<tr><td>Condomínio:</td><td align='right'>R$ " . number_format($cobranca['valor_condominio'], 2, ',', '.') . "</td></tr>";
    }
    if ($cobranca['valor_iptu']) {
        $html .= "<tr><td>IPTU:</td><td align='right'>R$ " . number_format($cobranca['valor_iptu'], 2, ',', '.') . "</td></tr>";
    }
    
    $html .= "
                    <tr style='border-top: 2px solid #2563eb;'><td><strong>TOTAL:</strong></td><td align='right' class='total'>R$ " . number_format($cobranca['valor_total'], 2, ',', '.') . "</td></tr>
                </table>
            </div>
            <div class='info-box'>
                <strong>Data de Vencimento:</strong> " . formatar_data($cobranca['data_vencimento']) . "
            </div>
            <p>Por favor, efetue o pagamento até a data de vencimento para evitar multa e juros.</p>
            <p>Atenciosamente,<br><strong>Equipe da Imobiliária</strong></p>
        </div>
        <div class='footer'>Este é um email automático. Por favor, não responda.</div>
    </body>
    </html>";
    
    return $html;
}
