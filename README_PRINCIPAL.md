# 🏢 Sistema de Gerenciamento Imobiliário

Sistema completo de gerenciamento para imobiliárias desenvolvido em PHP com MySQL.

## 📋 Índice

- [Características](#características)
- [Tecnologias](#tecnologias)
- [Instalação](#instalação)
- [Configuração](#configuração)
- [Módulos](#módulos)
- [Documentação](#documentação)
- [Licença](#licença)

## ✨ Características

### Gestão Completa
- 👥 **Cadastro de Clientes** - Locatários e Proprietários com dados completos
- 🏢 **Gestão de Propriedades** - Informações detalhadas dos imóveis
- 📝 **Contratos** - Aluguel e Venda com geração automática
- 💰 **Financeiro** - Controle de transações, comissões e cobranças
- 📅 **Agendamentos** - Sistema completo com calendário
- 📊 **Relatórios** - Análises e relatórios em PDF e Excel

### Interface Moderna
- 🎨 **Design Responsivo** - Funciona em desktop, tablet e mobile
- 🌐 **Menu Superior** - Topbar com perfil e notificações
- 👤 **Sistema de Avatar** - Upload de foto de perfil
- 🔔 **Notificações** - Sistema de alertas em tempo real
- 📱 **Mobile-First** - Otimizado para dispositivos móveis

### Recursos Avançados
- 🔐 **Sistema de Autenticação** - Login seguro com níveis de acesso
- 📧 **Envio de E-mails** - Cobranças e notificações automatizadas
- 📄 **Geração de PDFs** - Relatórios e contratos em PDF
- 📈 **Dashboard** - Estatísticas e gráficos em tempo real
- 🔍 **Busca Avançada** - Filtros e pesquisa em todos os módulos

## 🛠️ Tecnologias

### Backend
- PHP 8.2+
- MySQL 8.0+
- PDO (PHP Data Objects)

### Frontend
- HTML5
- CSS3 (com variáveis CSS)
- JavaScript (ES6+)
- Bootstrap 5
- Font Awesome 6
- SweetAlert2
- Flatpickr
- FullCalendar

### Bibliotecas
- FPDF - Geração de PDFs
- PHPExcel - Exportação para Excel
- PHPMailer - Envio de e-mails

## 📥 Instalação

### Requisitos
- PHP 8.2 ou superior
- MySQL 8.0 ou superior
- Apache 2.4 ou superior
- Extensões PHP: PDO, PDO_MySQL, mbstring, fileinfo

### Passo a Passo

1. **Clone o repositório**
```bash
git clone https://github.com/seu-usuario/cada_clientes_imob.git
cd cada_clientes_imob
```

2. **Configure o banco de dados**
```bash
mysql -u root -p < database/schema.sql
```

3. **Configure o arquivo de configuração**
```bash
cp config/config.example.php config/config.php
```

Edite `config/config.php` com suas credenciais:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_imobiliario');
define('DB_USER', 'root');
define('DB_PASS', 'sua_senha');
define('SITE_URL', 'http://localhost/cada_clientes_imob');
```

4. **Configure permissões**
```bash
chmod -R 755 uploads/
chmod -R 755 logs/
```

5. **Acesse o sistema**
```
URL: http://localhost/cada_clientes_imob/
Usuário: admin@imobiliaria.com
Senha: admin123
```

## ⚙️ Configuração

### E-mail
Configure o envio de e-mails em **Configurações > E-mail**:
- Método: PHP Mail ou SMTP
- Servidor SMTP
- Porta
- Usuário e senha
- Segurança (TLS/SSL)

### Upload de Arquivos
Tamanho máximo de upload configurável em `config/config.php`:
```php
define('MAX_FILE_SIZE', 5242880); // 5MB
```

## 📦 Módulos

### 1. Dashboard
- Estatísticas gerais
- Gráficos de desempenho
- Ações rápidas
- Agendamentos do dia

### 2. Clientes
- Cadastro completo (locatário/proprietário)
- Dados pessoais e profissionais
- Dados bancários
- Informações do cônjuge
- Histórico de contratos

### 3. Propriedades
- Informações detalhadas
- Fotos e documentos
- Status (disponível, ocupado, manutenção)
- Histórico de contratos

### 4. Contratos
#### Aluguel
- Geração automática
- Cálculo de valores
- Vencimentos
- Renovações

#### Venda
- Contratos de compra e venda
- Parcelas
- Documentação

### 5. Financeiro
- Transações (entrada/saída)
- Comissões de corretores
- Cobranças mensais automáticas
- Relatórios financeiros

### 6. Agendamentos
- Calendário interativo
- Tipos de agendamento
- Notificações
- API de agendamentos do dia

### 7. Relatórios
- Dashboard de indicadores
- Relatórios de aluguéis
- Relatórios de vendas
- Performance de corretores
- Financeiro detalhado
- Exportação PDF/Excel

### 8. Perfil do Usuário
- Upload de avatar
- Edição de dados
- Alteração de senha
- Notificações

### 9. Notificações
- Sistema de alertas
- Badge com contador
- Tipos: info, aviso, alerta, sucesso
- Marcação de lida/não lida

### 10. Administração
- Gestão de usuários
- Níveis de acesso (admin, gerente, corretor, usuário)
- Configurações gerais
- Logs do sistema

## 📚 Documentação

Documentação detalhada disponível em:

- [README.md](README.md) - Visão geral do sistema
- [REGRAS_NEGOCIO.md](REGRAS_NEGOCIO.md) - Regras de negócio
- [MODULO_AGENDAMENTOS.md](MODULO_AGENDAMENTOS.md) - Módulo de agendamentos
- [MODULO_RELATORIOS.md](MODULO_RELATORIOS.md) - Sistema de relatórios
- [MENU_SUPERIOR_README.md](MENU_SUPERIOR_README.md) - Menu superior e perfil
- [GUIA_RAPIDO_MENU.md](GUIA_RAPIDO_MENU.md) - Guia rápido do menu

## 🔐 Segurança

### Implementado
- ✅ Senhas com hash bcrypt
- ✅ Prepared statements (SQL injection)
- ✅ Validação de sessão
- ✅ Timeout de sessão
- ✅ Validação de uploads
- ✅ Proteção de diretórios (.htaccess)
- ✅ CSRF tokens (em desenvolvimento)

### Recomendações
- Altere as senhas padrão imediatamente
- Use HTTPS em produção
- Configure backups automáticos
- Mantenha o PHP e MySQL atualizados
- Revise logs regularmente

## 🚀 Deployment

### Ambiente de Produção

1. **Servidor Web**
   - Use HTTPS
   - Configure virtual host
   - Ative compressão gzip
   - Configure cache de arquivos estáticos

2. **Banco de Dados**
   - Configure backups diários
   - Otimize índices
   - Configure replicação (opcional)

3. **PHP**
   - Desative display_errors
   - Configure error_log
   - Otimize opcache
   - Ajuste memory_limit

4. **Segurança**
   - Firewall configurado
   - Fail2ban ativo
   - SSL/TLS válido
   - Permissões de arquivo corretas (644/755)

## 🤝 Contribuindo

Contribuições são bem-vindas! Por favor:

1. Fork o projeto
2. Crie uma branch (`git checkout -b feature/NovaFuncionalidade`)
3. Commit suas mudanças (`git commit -m 'Adiciona nova funcionalidade'`)
4. Push para a branch (`git push origin feature/NovaFuncionalidade`)
5. Abra um Pull Request

## 📝 Changelog

### Versão 2.0 (Janeiro 2026)
- ✨ Novo menu superior com topbar
- ✨ Sistema de avatar para usuários
- ✨ Sistema de notificações em tempo real
- ✨ Página de perfil do usuário
- ✨ Interface responsiva melhorada
- 🐛 Correções de bugs diversos

### Versão 1.0 (Inicial)
- 🎉 Lançamento inicial
- ✅ Módulos principais implementados
- ✅ Sistema de autenticação
- ✅ Dashboard e relatórios

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

## 👥 Autores

- **Desenvolvedor Principal** - Sistema desenvolvido para gerenciamento de imobiliárias

## 🙏 Agradecimentos

- Font Awesome pela biblioteca de ícones
- Bootstrap pela framework CSS
- SweetAlert2 pelos popups modernos
- Flatpickr pelo seletor de datas
- FullCalendar pelo componente de calendário

## 📞 Suporte

Para suporte, abra uma issue no GitHub ou entre em contato através do e-mail.

---

**Sistema de Gerenciamento Imobiliário** - Versão 2.0
