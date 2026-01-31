<?php
/**
 * Script de Geração Automática de Cobranças de Aluguel
 * 
 * Este script deve ser executado diariamente via cron
 * Exemplo de configuração crontab:
 * 0 6 * * * /usr/bin/php /caminho/para/cron_cobrancas.php
 */

// Definir como script de linha de comando
if (php_sapi_name() !== 'cli') {
    die('Este script deve ser executado via linha de comando (CLI)');
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

echo "[" . date('Y-m-d H:i:s') . "] Iniciando geração de cobranças...\n";

try {
    $db = Database::getInstance()->getConnection();
    
    // Data de hoje
    $hoje = date('Y-m-d');
    $mes_atual = date('Y-m');
    $mes_proximo = date('Y-m', strtotime('+1 month'));
    
    // Buscar contratos ativos
    $stmt = $db->query("SELECT ca.*, c.nome as cliente_nome, c.email as cliente_email, 
                        p.endereco, p.numero, p.codigo as propriedade_codigo
                        FROM contratos_aluguel ca
                        JOIN clientes c ON ca.cliente_id = c.id
                        JOIN propriedades p ON ca.propriedade_id = p.id
                        WHERE ca.status = 'ativo'");
    $contratos = $stmt->fetchAll();
    
    $total_geradas = 0;
    $total_emails = 0;
    $erros = [];
    
    foreach ($contratos as $contrato) {
        // Calcular data de vencimento do próximo mês
        $dia_vencimento = $contrato['dia_vencimento'];
        $data_vencimento = date('Y-m-', strtotime('first day of next month')) . str_pad($dia_vencimento, 2, '0', STR_PAD_LEFT);
        
        // Verificar se falta 10 dias ou menos para o vencimento
        $dias_para_vencimento = (strtotime($data_vencimento) - strtotime($hoje)) / 86400;
        
        if ($dias_para_vencimento <= 10 && $dias_para_vencimento >= 0) {
            // Verificar se já existe cobrança para este mês
            $stmt_check = $db->prepare("SELECT id, status, data_envio_email FROM cobrancas_aluguel 
                                        WHERE contrato_aluguel_id = ? AND mes_referencia = ?");
            $stmt_check->execute([$contrato['id'], $mes_proximo]);
            $cobranca_existente = $stmt_check->fetch();
            
            if (!$cobranca_existente) {
                // Calcular valores
                $valor_total = $contrato['valor_aluguel'];
                if ($contrato['valor_condominio']) $valor_total += $contrato['valor_condominio'];
                if ($contrato['valor_iptu']) $valor_total += $contrato['valor_iptu'];
                
                // Criar nova cobrança
                $stmt_insert = $db->prepare("INSERT INTO cobrancas_aluguel 
                    (contrato_aluguel_id, cliente_id, propriedade_id, mes_referencia, data_vencimento, 
                     valor_aluguel, valor_condominio, valor_iptu, valor_total, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente')");
                
                $stmt_insert->execute([
                    $contrato['id'],
                    $contrato['cliente_id'],
                    $contrato['propriedade_id'],
                    $mes_proximo,
                    $data_vencimento,
                    $contrato['valor_aluguel'],
                    $contrato['valor_condominio'],
                    $contrato['valor_iptu'],
                    $valor_total
                ]);
                
                $cobranca_id = $db->lastInsertId();
                $total_geradas++;
                
                echo "  → Cobrança gerada: Contrato {$contrato['numero_contrato']} - Cliente: {$contrato['cliente_nome']}\n";
                
                // Enviar email
                if (!empty($contrato['cliente_email'])) {
                    $enviado = enviar_email_cobranca($contrato, $data_vencimento, $valor_total, $cobranca_id, $db);
                    if ($enviado) {
                        $total_emails++;
                        echo "    ✓ Email enviado para {$contrato['cliente_email']}\n";
                    } else {
                        $erros[] = "Erro ao enviar email para {$contrato['cliente_nome']}";
                        echo "    ✗ Erro ao enviar email\n";
                    }
                } else {
                    $erros[] = "Cliente {$contrato['cliente_nome']} não possui email cadastrado";
                    echo "    ⚠ Cliente sem email cadastrado\n";
                }
            } elseif ($cobranca_existente['status'] === 'pendente' && empty($cobranca_existente['data_envio_email'])) {
                // Cobrança existe mas email não foi enviado
                if (!empty($contrato['cliente_email'])) {
                    $enviado = enviar_email_cobranca($contrato, $data_vencimento, $valor_total, $cobranca_existente['id'], $db);
                    if ($enviado) {
                        $total_emails++;
                        echo "  → Email de cobrança reenviado: {$contrato['numero_contrato']} - {$contrato['cliente_nome']}\n";
                    }
                }
            }
        }
    }
    
    echo "\n[" . date('Y-m-d H:i:s') . "] Processo finalizado:\n";
    echo "  - Cobranças geradas: $total_geradas\n";
    echo "  - Emails enviados: $total_emails\n";
    
    if (!empty($erros)) {
        echo "\nErros encontrados:\n";
        foreach ($erros as $erro) {
            echo "  - $erro\n";
        }
    }
    
} catch (Exception $e) {
    echo "[ERRO] " . $e->getMessage() . "\n";
    exit(1);
}

/**
 * Função para enviar email de cobrança
 */
function enviar_email_cobranca($contrato, $data_vencimento, $valor_total, $cobranca_id, $db) {
    global $hoje;
    
    $assunto = "Cobrança de Aluguel - Vencimento " . date('d/m/Y', strtotime($data_vencimento));
    
    $mensagem = "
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
            <p>Prezado(a) <strong>" . htmlspecialchars($contrato['cliente_nome']) . "</strong>,</p>
            
            <p>Este é um lembrete sobre o vencimento do aluguel do imóvel:</p>
            
            <div class='info-box'>
                <strong>Imóvel:</strong> " . htmlspecialchars($contrato['endereco']) . ", " . htmlspecialchars($contrato['numero']) . "<br>
                <strong>Código:</strong> " . htmlspecialchars($contrato['propriedade_codigo']) . "<br>
                <strong>Contrato:</strong> " . htmlspecialchars($contrato['numero_contrato']) . "
            </div>
            
            <div class='valores'>
                <h3>Valores a Pagar:</h3>
                <table width='100%'>
                    <tr>
                        <td>Valor do Aluguel:</td>
                        <td align='right'><strong>R$ " . number_format($contrato['valor_aluguel'], 2, ',', '.') . "</strong></td>
                    </tr>";
    
    if ($contrato['valor_condominio']) {
        $mensagem .= "
                    <tr>
                        <td>Condomínio:</td>
                        <td align='right'>R$ " . number_format($contrato['valor_condominio'], 2, ',', '.') . "</td>
                    </tr>";
    }
    
    if ($contrato['valor_iptu']) {
        $mensagem .= "
                    <tr>
                        <td>IPTU:</td>
                        <td align='right'>R$ " . number_format($contrato['valor_iptu'], 2, ',', '.') . "</td>
                    </tr>";
    }
    
    $mensagem .= "
                    <tr style='border-top: 2px solid #2563eb;'>
                        <td><strong>TOTAL:</strong></td>
                        <td align='right' class='total'>R$ " . number_format($valor_total, 2, ',', '.') . "</td>
                    </tr>
                </table>
            </div>
            
            <div class='info-box'>
                <strong>Data de Vencimento:</strong> " . date('d/m/Y', strtotime($data_vencimento)) . "<br>
                <strong>Dias até o vencimento:</strong> " . round((strtotime($data_vencimento) - strtotime($hoje)) / 86400) . " dias
            </div>
            
            <p>Por favor, efetue o pagamento até a data de vencimento para evitar multa e juros.</p>
            
            <p>Em caso de dúvidas, entre em contato conosco.</p>
            
            <p>Atenciosamente,<br>
            <strong>Equipe da Imobiliária</strong></p>
        </div>
        
        <div class='footer'>
            Este é um email automático. Por favor, não responda.
        </div>
    </body>
    </html>
    ";
    
    // Tentar enviar email
    $enviado = enviar_email($contrato['cliente_email'], $assunto, $mensagem);
    
    if ($enviado) {
        // Atualizar status da cobrança
        $stmt_update = $db->prepare("UPDATE cobrancas_aluguel 
                                     SET status = 'enviada', data_envio_email = NOW() 
                                     WHERE id = ?");
        $stmt_update->execute([$cobranca_id]);
    }
    
    return $enviado;
}
