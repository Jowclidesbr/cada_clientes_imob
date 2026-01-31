<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

// Buscar dados do cliente
$cliente_id = $_GET['cliente_id'] ?? null;
$cliente = null;

if ($cliente_id) {
    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch();
}

// Buscar propriedade se fornecida
$propriedade_id = $_GET['propriedade_id'] ?? null;
$propriedade = null;

if ($propriedade_id) {
    $stmt = $db->prepare("SELECT * FROM propriedades WHERE id = ?");
    $stmt->execute([$propriedade_id]);
    $propriedade = $stmt->fetch();
}

// Buscar configurações da empresa
$stmt = $db->query("SELECT chave, valor FROM configuracoes WHERE chave LIKE 'empresa_%'");
$config = [];
while ($row = $stmt->fetch()) {
    $config[$row['chave']] = $row['valor'];
}

$empresa_nome = $config['empresa_nome'] ?? 'Imobiliária';
$empresa_endereco = $config['empresa_endereco'] ?? '';
$empresa_telefone = $config['empresa_telefone'] ?? '';

// Se vier de um contrato, buscar dados do contrato
$contrato_id = $_GET['contrato_id'] ?? null;
if ($contrato_id) {
    $stmt = $db->prepare("
        SELECT ca.*, c.*, p.endereco as imovel_endereco
        FROM contratos_aluguel ca
        JOIN clientes c ON ca.cliente_id = c.id
        JOIN propriedades p ON ca.propriedade_id = p.id
        WHERE ca.id = ?
    ");
    $stmt->execute([$contrato_id]);
    $contrato = $stmt->fetch();
    
    if ($contrato) {
        $cliente = $contrato;
        $imovel_pretendido = $contrato['imovel_endereco'];
    }
}

// Definir imóvel pretendido
if (!isset($imovel_pretendido) && $propriedade) {
    $imovel_pretendido = $propriedade['endereco'] . ', ' . $propriedade['numero'];
    if ($propriedade['complemento']) {
        $imovel_pretendido .= ' ' . $propriedade['complemento'];
    }
    $imovel_pretendido .= ' - ' . $propriedade['bairro'] . '. ' . $propriedade['cidade'] . ' - ' . $propriedade['estado'];
} elseif (!isset($imovel_pretendido)) {
    $imovel_pretendido = '';
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha do Locatário</title>
    <style>
        @page {
            size: A4;
            margin: 1.5cm;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            max-width: 21cm;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 0 0 10px 0;
            text-transform: uppercase;
        }
        
        .section {
            margin-bottom: 15px;
        }
        
        .field {
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        
        .field label {
            font-weight: normal;
        }
        
        .field-inline {
            display: inline-block;
            min-width: 200px;
        }
        
        .underline {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 100px;
            padding: 0 5px;
        }
        
        .authorization {
            margin-top: 30px;
            text-align: justify;
            font-size: 10pt;
        }
        
        .signature-section {
            margin-top: 50px;
        }
        
        .signature-line {
            border-top: 1px solid #000;
            width: 300px;
            margin: 80px auto 10px;
            text-align: center;
        }
        
        .date-line {
            margin: 30px 0;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .no-print {
                display: none;
            }
        }
        
        .print-buttons {
            position: fixed;
            top: 10px;
            right: 10px;
            background: white;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .btn {
            padding: 8px 15px;
            margin: 0 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
    </style>
</head>
<body>
    <div class="print-buttons no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Imprimir
        </button>
        <a href="<?php echo SITE_URL; ?>/admin/contratos_aluguel.php" class="btn btn-secondary">
            Voltar
        </a>
    </div>

    <div class="header">
        <h1>FICHA DO LOCATÁRIO</h1>
    </div>
    
    <div class="field">
        Imóvel pretendido: <span class="underline" style="min-width: 500px;"><?php echo htmlspecialchars($imovel_pretendido); ?></span>
    </div>
    
    <div class="section">
        <div class="field">
            Nome do locatário: <span class="underline" style="min-width: 400px;"><?php echo strtoupper(htmlspecialchars($cliente['nome'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            Nacionalidade: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['nacionalidade'] ?? '')); ?></span>
            Estado Civil: <span class="underline" style="min-width: 150px;">
                <?php 
                $estado_civil = $cliente['estado_civil'] ?? '';
                echo strtoupper(str_replace('_', ' ', $estado_civil)); 
                ?>
            </span>,
        </div>
        
        <div class="field">
            Profissão: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['profissao'] ?? '')); ?></span>
            RG: <span class="underline" style="min-width: 150px;"><?php echo htmlspecialchars($cliente['rg'] ?? ''); ?></span>,
        </div>
        
        <div class="field">
            CPF: <span class="underline" style="min-width: 180px;"><?php echo formatar_cpf($cliente['cpf'] ?? ''); ?></span>
            Nascimento: <span class="underline" style="min-width: 120px;"><?php echo formatar_data($cliente['data_nascimento'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            TEL: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['telefone'] ?? ''); ?></span>
            CEL: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['celular'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Email: <span class="underline" style="min-width: 400px;"><?php echo strtoupper(htmlspecialchars($cliente['email'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            End resid: <span class="underline" style="min-width: 450px;"><?php echo htmlspecialchars($cliente['endereco_residencial'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Bairro: <span class="underline" style="min-width: 180px;"><?php echo htmlspecialchars($cliente['bairro_residencial'] ?? ''); ?></span>
            Cidade: <span class="underline" style="min-width: 180px;"><?php echo strtoupper(htmlspecialchars($cliente['cidade_residencial'] ?? '')); ?></span>
            Estado: <span class="underline" style="min-width: 40px;"><?php echo strtoupper(htmlspecialchars($cliente['estado_residencial'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            CEP: <span class="underline" style="min-width: 150px;"><?php echo formatar_cep($cliente['cep_residencial'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Empresa onde Trabalha: <span class="underline" style="min-width: 400px;"><?php echo strtoupper(htmlspecialchars($cliente['empresa'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            Tempo serviço: <span class="underline" style="min-width: 300px;"><?php echo htmlspecialchars($cliente['tempo_servico'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Endereço: <span class="underline" style="min-width: 450px;"><?php echo htmlspecialchars($cliente['endereco_comercial'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Cidade: <span class="underline" style="min-width: 250px;"><?php echo strtoupper(htmlspecialchars($cliente['cidade_comercial'] ?? '')); ?></span>
            Estado: <span class="underline" style="min-width: 40px;"><?php echo strtoupper(htmlspecialchars($cliente['estado_comercial'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            Tel.: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['telefone_comercial'] ?? ''); ?></span>
            cel.: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['celular_comercial'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Salário/Retirada: <span class="underline" style="min-width: 200px;"><?php echo $cliente['salario'] ? formatar_dinheiro($cliente['salario']) : ''; ?></span>
        </div>
        
        <div class="field">
            Outras fontes de renda: <span class="underline" style="min-width: 350px;"><?php echo htmlspecialchars($cliente['outras_rendas'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Cliente de Banco desde: <span class="underline" style="min-width: 120px;"><?php echo formatar_data($cliente['cliente_desde'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Banco: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['banco'] ?? '')); ?></span>
            Agência: <span class="underline" style="min-width: 80px;"><?php echo htmlspecialchars($cliente['agencia'] ?? ''); ?></span>
            Nº da conta: <span class="underline" style="min-width: 120px;"><?php echo htmlspecialchars($cliente['conta'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Veículo(s) (Marca/Modelo/Ano) <span class="underline" style="min-width: 350px;"><?php echo htmlspecialchars($cliente['veiculos'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Outras informações que achar pertinentes <span class="underline" style="min-width: 450px;"><?php echo htmlspecialchars($cliente['observacoes'] ?? ''); ?></span>
        </div>
    </div>
    
    <?php if (!empty($cliente['nome_conjuge'])): ?>
    <div class="section" style="margin-top: 30px;">
        <div class="field">
            Nome do cônjuge: <span class="underline" style="min-width: 350px;"><?php echo strtoupper(htmlspecialchars($cliente['nome_conjuge'])); ?></span>
        </div>
        
        <div class="field">
            Nacionalidade: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['nacionalidade_conjuge'] ?? '')); ?></span>
            Estado Civil: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['estado_civil_conjuge'] ?? '')); ?></span>,
        </div>
        
        <div class="field">
            Profissão: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['profissao_conjuge'] ?? '')); ?></span>
            RG: <span class="underline" style="min-width: 150px;"><?php echo htmlspecialchars($cliente['rg_conjuge'] ?? ''); ?></span>,
        </div>
        
        <div class="field">
            CPF: <span class="underline" style="min-width: 180px;"><?php echo formatar_cpf($cliente['cpf_conjuge'] ?? ''); ?></span>
            Nascimento: <span class="underline" style="min-width: 120px;"><?php echo formatar_data($cliente['data_nascimento_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            TEL: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['telefone_conjuge'] ?? ''); ?></span>
            CEL: <span class="underline" style="min-width: 150px;"><?php echo formatar_telefone($cliente['celular_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Email: <span class="underline" style="min-width: 400px;"><?php echo htmlspecialchars($cliente['email_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Empresa onde Trabalha: <span class="underline" style="min-width: 400px;"><?php echo strtoupper(htmlspecialchars($cliente['empresa_conjuge'] ?? '')); ?></span>
        </div>
        
        <div class="field">
            Tempo serviço: <span class="underline" style="min-width: 300px;"><?php echo htmlspecialchars($cliente['tempo_servico_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Salário/Retirada: <span class="underline" style="min-width: 200px;"><?php echo $cliente['salario_conjuge'] ? formatar_dinheiro($cliente['salario_conjuge']) : ''; ?></span>
        </div>
        
        <div class="field">
            Outras fontes de renda: <span class="underline" style="min-width: 350px;"><?php echo htmlspecialchars($cliente['outras_rendas_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Cliente de Banco desde: <span class="underline" style="min-width: 120px;"><?php echo formatar_data($cliente['cliente_desde_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Banco: <span class="underline" style="min-width: 150px;"><?php echo strtoupper(htmlspecialchars($cliente['banco_conjuge'] ?? '')); ?></span>
            Agência: <span class="underline" style="min-width: 80px;"><?php echo htmlspecialchars($cliente['agencia_conjuge'] ?? ''); ?></span>
            Nº da conta: <span class="underline" style="min-width: 120px;"><?php echo htmlspecialchars($cliente['conta_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Veículo(s) (Marca/Modelo/Ano) <span class="underline" style="min-width: 350px;"><?php echo htmlspecialchars($cliente['veiculos_conjuge'] ?? ''); ?></span>
        </div>
        
        <div class="field">
            Outras informações que achar pertinentes <span class="underline" style="min-width: 450px;"><?php echo htmlspecialchars($cliente['observacoes_conjuge'] ?? ''); ?></span>
        </div>
    </div>
    <?php else: ?>
    <div class="section" style="margin-top: 30px;">
        <div class="field">
            Nome do cônjuge: <span class="underline" style="min-width: 350px;">NÃO APLICA</span>
        </div>
        <div class="field">
            Nacionalidade: <span class="underline" style="min-width: 150px;"></span>
            Estado Civil: <span class="underline" style="min-width: 150px;"></span>,
        </div>
        <div class="field">
            Profissão: <span class="underline" style="min-width: 150px;"></span>
            RG: <span class="underline" style="min-width: 150px;"></span>,
        </div>
        <div class="field">
            CPF: <span class="underline" style="min-width: 180px;"></span>
            Nascimento: <span class="underline" style="min-width: 120px;"></span>
        </div>
        <div class="field">
            TEL: <span class="underline" style="min-width: 150px;"></span>
            CEL: <span class="underline" style="min-width: 150px;"></span>
        </div>
        <div class="field">
            Email: <span class="underline" style="min-width: 400px;"></span>
        </div>
        <div class="field">
            End resid: <span class="underline" style="min-width: 450px;"></span>
        </div>
        <div class="field">
            Bairro: <span class="underline" style="min-width: 180px;"></span>
            Cidade: <span class="underline" style="min-width: 180px;"></span>
            Estado: <span class="underline" style="min-width: 40px;"></span>
        </div>
        <div class="field">
            CEP: <span class="underline" style="min-width: 150px;"></span>
        </div>
        <div class="field">
            Empresa onde Trabalha: <span class="underline" style="min-width: 400px;"></span>
        </div>
        <div class="field">
            Tempo serviço: <span class="underline" style="min-width: 300px;"></span>
        </div>
        <div class="field">
            Endereço: <span class="underline" style="min-width: 450px;"></span>
        </div>
        <div class="field">
            Cidade: <span class="underline" style="min-width: 250px;"></span>
            Estado: <span class="underline" style="min-width: 40px;"></span>
            Tel.: <span class="underline" style="min-width: 150px;"></span>
            cel.: <span class="underline" style="min-width: 150px;"></span>
        </div>
        <div class="field">
            Salário/Retirada: <span class="underline" style="min-width: 450px;"></span>
        </div>
        <div class="field">
            Outras fontes de renda: <span class="underline" style="min-width: 350px;"></span>
        </div>
        <div class="field">
            Cliente de Banco desde: <span class="underline" style="min-width: 120px;"></span>
        </div>
        <div class="field">
            Banco: <span class="underline" style="min-width: 150px;"></span>
            Agência: <span class="underline" style="min-width: 80px;"></span>
            Nº da conta: <span class="underline" style="min-width: 120px;"></span>
        </div>
        <div class="field">
            Veículo(s) (Marca/Modelo/Ano) <span class="underline" style="min-width: 350px;"></span>
        </div>
        <div class="field">
            Outras informações que achar pertinentes <span class="underline" style="min-width: 450px;"></span>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="authorization">
        <p>Autorizo a empresa a pesquisar o meu/nosso cadastro nos órgãos de informações, inclusive no SPC (serviço de proteção ao crédito), da Associação Comercial de São Paulo.</p>
        
        <p>Por ser expressão da verdade os dados acima declarados, firmo a presente, ciente que declaração falsa é crime capitulado no artigo 299 do Código Penal.</p>
    </div>
    
    <div class="date-line">
        São Paulo, _____ de _________________ de <?php echo date('Y'); ?>.
    </div>
    
    <div class="signature-section">
        <div style="text-align: center; margin-top: 80px;">
            Locatário
        </div>
        
        <div class="signature-line">
            __________________________________________
        </div>
        
        <div style="margin-top: 30px;">
            De acordo: _____ / _____ / _____ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Conferido: _____ / _____ / _____
        </div>
    </div>

</body>
</html>
