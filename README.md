# Sistema de Gerenciamento Imobiliário

Sistema completo de gerenciamento para imobiliárias desenvolvido em PHP e MySQL.

## 🚀 Funcionalidades

### Módulos Principais

1. **Sistema de Autenticação**
   - Login multi-usuários
   - Perfis: Admin, Gerente, Corretor e Usuário
   - Controle de sessão e timeout

2. **Cadastro de Clientes**
   - Cadastro completo de locatários e proprietários
   - Dados pessoais, profissionais e bancários
   - Informações do cônjuge
   - Dados de veículos e observações

3. **Cadastro de Propriedades**
   - Apartamentos, casas, terrenos, etc.
   - Informações detalhadas (área, quartos, vagas, etc.)
   - Valores de aluguel, venda, condomínio e IPTU
   - Upload de fotos

4. **Contratos de Aluguel**
   - Gestão completa de contratos
   - Controle de valores e vencimentos
   - Reajustes automáticos

5. **Contratos de Venda**
   - Registro de vendas
   - Controle de parcelas e pagamentos

6. **Controle Financeiro**
   - Transações de entrada e saída
   - Categorias: aluguel, venda, comissão, etc.
   - Relatórios de receitas e despesas
   - Gestão de comissões de corretores

7. **Impressão de Contratos**
   - Ficha do Locatário (formatada conforme modelo padrão)
   - Contrato de Aluguel
   - Contrato de Venda

8. **Configurações do Sistema**
   - Dados da empresa
   - Configuração de envio de e-mail (SMTP/PHPMail)
   - Gestão de usuários

## 📋 Requisitos

- PHP 7.4 ou superior
- MySQL 5.7 ou superior
- Apache ou Nginx
- XAMPP, WAMP, LAMP ou similar

## 🔧 Instalação

### 1. Configurar o Banco de Dados

1. Acesse o phpMyAdmin ou seu cliente MySQL
2. Execute o script SQL localizado em: `database/schema.sql`
3. Isso criará o banco de dados `sistema_imobiliario` com todas as tabelas necessárias

### 2. Configurar a Aplicação

1. Copie os arquivos para a pasta do seu servidor web
   - XAMPP: `/Applications/XAMPP/xamppfiles/htdocs/cada_clientes_imob`
   - Windows: `C:\xampp\htdocs\cada_clientes_imob`

2. Edite o arquivo `config/config.php` e ajuste as configurações:

```php
define('DB_HOST', 'localhost');      // Host do banco de dados
define('DB_NAME', 'sistema_imobiliario'); // Nome do banco
define('DB_USER', 'root');           // Usuário do banco
define('DB_PASS', '');               // Senha do banco

define('SITE_URL', 'http://localhost/cada_clientes_imob'); // URL do sistema
```

### 3. Acessar o Sistema

1. Abra seu navegador e acesse: `http://localhost/cada_clientes_imob`
2. Use as credenciais padrão:
   - **E-mail:** admin@imobiliaria.com
   - **Senha:** admin123

⚠️ **IMPORTANTE:** Altere a senha padrão após o primeiro login!

## 🗂️ Estrutura de Diretórios

```
cada_clientes_imob/
├── admin/                          # Área administrativa
│   ├── dashboard.php              # Dashboard principal
│   ├── clientes.php               # Gestão de clientes
│   ├── propriedades.php           # Gestão de propriedades
│   ├── contratos_aluguel.php      # Contratos de aluguel
│   ├── contratos_venda.php        # Contratos de venda
│   ├── financeiro.php             # Controle financeiro
│   ├── comissoes.php              # Gestão de comissões
│   ├── configuracoes.php          # Configurações do sistema
│   ├── usuarios.php               # Gestão de usuários
│   └── imprimir_ficha_locatario.php  # Impressão de ficha
├── assets/                         # Arquivos estáticos
│   ├── css/
│   │   └── style.css              # Estilos CSS
│   └── js/
│       └── script.js              # JavaScript
├── config/                         # Configurações
│   ├── config.php                 # Configurações gerais
│   └── database.php               # Conexão com banco de dados
├── database/                       # Scripts SQL
│   └── schema.sql                 # Estrutura do banco
├── includes/                       # Arquivos auxiliares
│   ├── auth.php                   # Autenticação
│   ├── functions.php              # Funções auxiliares
│   ├── header.php                 # Cabeçalho
│   └── footer.php                 # Rodapé
├── uploads/                        # Arquivos enviados
├── login.php                       # Página de login
└── logout.php                      # Logout
```

## 👥 Perfis de Usuário

### Admin
- Acesso total ao sistema
- Gerenciamento de usuários
- Configurações do sistema

### Gerente
- Acesso aos módulos principais
- Não pode alterar configurações do sistema
- Não pode gerenciar usuários

### Corretor
- Cadastro de clientes e propriedades
- Visualização de contratos
- Gestão de suas comissões

### Usuário
- Acesso básico de leitura
- Visualização de informações

## 📄 Módulo de Impressão

### Ficha do Locatário

O sistema inclui um módulo completo de impressão da **Ficha do Locatário** conforme padrão do mercado imobiliário brasileiro.

**Como usar:**

1. Acesse **Clientes** no menu
2. Cadastre ou edite um cliente
3. Clique em **Imprimir Ficha**
4. A ficha será gerada em formato A4 pronto para impressão

**Informações incluídas:**
- Dados pessoais completos
- Endereço residencial
- Dados profissionais e empresariais
- Informações bancárias
- Dados do cônjuge (quando aplicável)
- Veículos
- Autorização para pesquisa de cadastro (SPC)
- Área de assinatura

## ⚙️ Configuração de E-mail

Para enviar e-mails pelo sistema:

1. Acesse **Configurações** no menu (requer perfil Admin)
2. Configure o método de envio:
   
   **PHPMail (padrão):**
   - Usa a função mail() do PHP
   - Requer servidor SMTP configurado no servidor

   **SMTP:**
   - Servidor SMTP: smtp.exemplo.com
   - Porta: 587 (TLS) ou 465 (SSL)
   - Usuário e senha SMTP
   - Segurança: TLS ou SSL

3. Defina o e-mail remetente
4. Salve as configurações

## 🔒 Segurança

- Senhas criptografadas com password_hash() do PHP
- Proteção contra SQL Injection usando PDO com prepared statements
- Validação e sanitização de dados de entrada
- Controle de sessão com timeout
- Verificação de permissões por perfil

## 🛠️ Manutenção

### Backup do Banco de Dados

Recomenda-se fazer backup regular do banco de dados:

```bash
mysqldump -u root -p sistema_imobiliario > backup_$(date +%Y%m%d).sql
```

### Atualização de Senha Admin

Se você esquecer a senha do admin, execute no MySQL:

```sql
UPDATE usuarios 
SET senha = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE email = 'admin@imobiliaria.com';
```

Isso resetará a senha para: `admin123`

## 📝 Customização

### Adicionar Novo Usuário

1. Acesse o menu **Usuários** (perfil Admin)
2. Clique em **Novo Usuário**
3. Preencha os dados e selecione o perfil
4. O novo usuário poderá fazer login com o e-mail e senha cadastrados

### Alterar Logo e Dados da Empresa

1. Acesse **Configurações**
2. Preencha os dados da sua imobiliária
3. Esses dados aparecerão nos contratos e documentos

## 🐛 Solução de Problemas

### Erro de Conexão com Banco de Dados

Verifique:
- Se o MySQL está rodando
- Se o banco de dados foi criado
- Se as credenciais em `config/config.php` estão corretas

### Página em Branco

- Ative a exibição de erros no PHP:
  - Edite `php.ini` e defina: `display_errors = On`
- Verifique os logs de erro do Apache/PHP

### Problemas com Upload

- Verifique as permissões da pasta `uploads/`
- No Linux/Mac: `chmod 777 uploads/`
- Verifique as configurações de upload no `php.ini`

## 📞 Suporte

Para suporte e dúvidas sobre o sistema, consulte a documentação ou entre em contato com o desenvolvedor.

## 📜 Licença

Este sistema foi desenvolvido para uso em imobiliárias. Todos os direitos reservados.

## 🔄 Versão

**Versão:** 1.0.0  
**Data:** Janeiro 2026  
**PHP:** 7.4+  
**MySQL:** 5.7+

---

**Desenvolvido com ❤️ para facilitar a gestão de imobiliárias**
