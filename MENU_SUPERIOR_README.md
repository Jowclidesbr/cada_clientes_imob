# Menu Superior com Perfil de Usuário - Documentação

## 📋 Visão Geral

Foi implementado um menu superior (topbar) moderno e profissional com perfil de usuário completo, incluindo:

- ✅ Avatar personalizável do usuário
- ✅ Sistema de notificações em tempo real
- ✅ Dropdown de perfil com informações do usuário
- ✅ Menu responsivo para mobile
- ✅ Badge de notificações não lidas

## 🎨 Características Visuais

### Topbar
- **Posição**: Fixa no topo da página
- **Altura**: 60px
- **Cor de fundo**: Branco com sombra sutil
- **Elementos**:
  - Botão de toggle do sidebar (esquerda)
  - Breadcrumb com ícone home
  - Botão de notificações com badge (direita)
  - Botão de perfil com avatar (direita)

### Avatar
- **Tamanhos**:
  - Pequeno (topbar): 32x32px
  - Grande (dropdown): 50x50px
  - Profile page: 150x150px
- **Fallback**: Placeholder com gradiente roxo e primeira letra do nome
- **Formato**: Circular com borda

### Notificações
- **Badge**: Contador vermelho sobre o ícone do sino
- **Dropdown**: 350px de largura, até 10 notificações recentes
- **Estados**: 
  - Não lida: fundo azul claro (#f0f7ff)
  - Lida: fundo branco
- **Tipos**: info, aviso, alerta, sucesso (com cores específicas)

## 📁 Arquivos Criados/Modificados

### Novos Arquivos
1. **admin/perfil.php** - Página de perfil do usuário
   - Upload de avatar
   - Edição de dados pessoais
   - Alteração de senha
   - Informações da conta

2. **admin/api_notificacoes.php** - API REST para notificações
   - Listar notificações
   - Marcar como lida
   - Marcar todas como lidas

3. **admin/notificacoes.php** - Página completa de notificações
   - Filtros (todas, não lidas, lidas)
   - Marcar como lida
   - Excluir notificação

4. **database/update_perfil_notificacoes.sql** - Script de atualização do BD
   - Adiciona campos avatar e telefone
   - Cria tabela de notificações
   - Insere notificações de exemplo

5. **uploads/avatars/.htaccess** - Proteção de segurança
   - Permite apenas imagens
   - Bloqueia arquivos PHP

### Arquivos Modificados
1. **includes/header.php**
   - Adicionada topbar completa
   - Removido user info da sidebar
   - Adicionados scripts JavaScript para dropdowns
   - Query para buscar dados do usuário e notificações

2. **assets/css/style.css**
   - CSS da topbar e elementos
   - Estilos de dropdown
   - Avatares e badges
   - Notificações
   - Responsividade melhorada

3. **database/schema.sql**
   - Campo `avatar` na tabela usuarios
   - Campo `telefone` na tabela usuarios
   - Tabela completa de notificações

## 🗄️ Estrutura do Banco de Dados

### Tabela: usuarios (campos adicionados)
```sql
avatar VARCHAR(255) DEFAULT NULL
telefone VARCHAR(20)
```

### Tabela: notificacoes (nova)
```sql
id INT AUTO_INCREMENT PRIMARY KEY
usuario_id INT NOT NULL
titulo VARCHAR(200) NOT NULL
mensagem TEXT NOT NULL
tipo ENUM('info', 'aviso', 'alerta', 'sucesso')
icone VARCHAR(50) DEFAULT 'fa-bell'
link VARCHAR(255)
lida TINYINT(1) DEFAULT 0
data_criacao TIMESTAMP
data_leitura DATETIME
```

## 🚀 Como Usar

### 1. Atualizar Banco de Dados
```bash
mysql -u root sistema_imobiliario < database/update_perfil_notificacoes.sql
```

### 2. Acessar Perfil
- Clique no avatar no canto superior direito
- Selecione "Meu Perfil"
- Ou acesse diretamente: `/admin/perfil.php`

### 3. Upload de Avatar
1. Acesse seu perfil
2. Clique em "Escolher Foto"
3. Selecione uma imagem (JPG, PNG ou GIF, máx 5MB)
4. Clique em "Salvar Foto"
5. O avatar aparecerá automaticamente na topbar

### 4. Gerenciar Notificações
- **Ver contador**: Badge vermelho no sino (topbar)
- **Ver últimas**: Clique no sino
- **Ver todas**: Clique em "Ver todas" no dropdown ou acesse `/admin/notificacoes.php`
- **Marcar como lida**: Clique na notificação
- **Marcar todas**: Clique no link no cabeçalho do dropdown

### 5. Criar Notificações (Programaticamente)
```php
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    INSERT INTO notificacoes 
    (usuario_id, titulo, mensagem, tipo, icone, link) 
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $usuario_id,
    'Título da Notificação',
    'Mensagem descritiva',
    'info', // info, aviso, alerta, sucesso
    'fa-bell', // ícone FontAwesome
    '/admin/pagina.php' // link opcional
]);
```

## 📱 Responsividade

### Desktop (> 768px)
- Topbar completa com breadcrumb
- Sidebar visível
- Nome do usuário visível
- Dropdowns alinhados à direita

### Tablet (≤ 768px)
- Breadcrumb oculto
- Nome do usuário oculto (só avatar)
- Sidebar pode ser colapsada
- Dropdowns ajustados

### Mobile (≤ 576px)
- Sidebar em overlay (sobre o conteúdo)
- Dropdowns full width
- Elementos compactos
- Touch-friendly

## 🎯 Recursos Especiais

### 1. Toggle Sidebar
- **Desktop**: Colapsa sidebar mantendo main-content
- **Mobile**: Mostra sidebar como overlay
- **Auto-close**: Fecha ao clicar fora (mobile)

### 2. Dropdown Inteligente
- Fecha ao clicar fora
- Fecha outros ao abrir um novo
- Animação suave (fadeIn)
- Scroll interno quando necessário

### 3. Avatar Dinâmico
- Carrega imagem do banco
- Fallback para placeholder com inicial
- Preview antes de salvar
- Compressão automática (navegador)

### 4. Notificações em Tempo Real
- Busca via AJAX
- Atualiza contador dinamicamente
- Marca como lida automaticamente
- Tempo relativo ("2 horas atrás")

## 🔒 Segurança

### Upload de Avatar
- ✅ Validação de extensão (jpg, jpeg, png, gif)
- ✅ Validação de tamanho (máx 5MB)
- ✅ Nome único gerado (evita sobrescrever)
- ✅ Diretório protegido (.htaccess)
- ✅ Remove arquivo antigo ao atualizar

### API de Notificações
- ✅ Requer autenticação (auth.php)
- ✅ Valida usuario_id na sessão
- ✅ Prepared statements (SQL injection)
- ✅ Apenas notificações do próprio usuário

## 🎨 Customização

### Cores do Tema
Edite as variáveis CSS em `style.css`:
```css
:root {
    --primary-color: #007bff;
    --danger-color: #dc3545;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
}
```

### Ícones de Notificação
Use qualquer ícone do FontAwesome 6:
- `fa-bell` - sino
- `fa-calendar-check` - calendário
- `fa-exclamation-triangle` - alerta
- `fa-check-circle` - sucesso
- etc.

### Tamanho do Avatar
Ajuste as variáveis nos estilos:
```css
.avatar-img { width: 32px; height: 32px; }
.avatar-img-large { width: 50px; height: 50px; }
.avatar-placeholder-profile { width: 150px; height: 150px; }
```

## 🐛 Troubleshooting

### Avatar não aparece
1. Verifique permissões da pasta `uploads/avatars/` (777)
2. Confirme que o arquivo foi salvo corretamente
3. Verifique o caminho no banco de dados
4. Limpe cache do navegador

### Notificações não carregam
1. Verifique console do navegador (F12)
2. Confirme que `api_notificacoes.php` está acessível
3. Verifique se há notificações no banco
4. Confirme autenticação da sessão

### Dropdown não abre
1. Verifique se JavaScript carregou (console)
2. Confirme IDs dos elementos (notificacoesDropdown, perfilDropdown)
3. Limpe cache e recarregue
4. Verifique erros no console

### Responsividade com problemas
1. Teste cada breakpoint (768px, 576px)
2. Verifique se viewport meta tag está presente
3. Force atualização do CSS (Ctrl+F5)
4. Teste em diferentes dispositivos

## 📊 Estatísticas de Implementação

- **Linhas de código PHP**: ~600
- **Linhas de código CSS**: ~450
- **Linhas de JavaScript**: ~150
- **Arquivos criados**: 5
- **Arquivos modificados**: 3
- **Tabelas DB**: 1 nova
- **Campos DB**: 2 novos

## 🎓 Boas Práticas Implementadas

1. ✅ Separation of Concerns (header, API, página)
2. ✅ Mobile-first responsive design
3. ✅ Progressive enhancement
4. ✅ Prepared statements (segurança SQL)
5. ✅ RESTful API pattern
6. ✅ Graceful degradation (fallbacks)
7. ✅ Semantic HTML5
8. ✅ Acessibilidade (títulos, alt text)
9. ✅ Performance (lazy loading de notificações)
10. ✅ UX consistente (animações suaves)

## 🔄 Próximos Passos Sugeridos

1. **Notificações push** - WebSockets ou Server-Sent Events
2. **Upload múltiplo** - Galeria de fotos
3. **Crop de imagem** - Editor in-browser
4. **Notificações por email** - Integrar com sistema de email
5. **Preferências** - Desabilitar tipos de notificação
6. **Dark mode** - Tema escuro alternativo
7. **Badges personalizadas** - Cores por perfil
8. **Histórico de atividades** - Log de ações do usuário

---

**Desenvolvido com ❤️ para Sistema de Gerenciamento Imobiliário**
