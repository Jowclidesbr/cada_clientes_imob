# 🚀 Guia Rápido - Menu Superior com Perfil

## ✅ Instalação Concluída

Todas as funcionalidades foram implementadas com sucesso!

## 📋 O que foi implementado?

### 1. **Menu Superior (Topbar)**
- Barra fixa no topo com botão de menu, breadcrumb e perfil
- Design moderno e responsivo
- Compatível com desktop, tablet e mobile

### 2. **Sistema de Avatar**
- Upload de foto de perfil (JPG, PNG, GIF - máx 5MB)
- Preview antes de salvar
- Placeholder automático com inicial do nome
- Avatar aparece na topbar e no menu de perfil

### 3. **Sistema de Notificações**
- Badge com contador de notificações não lidas
- Dropdown com últimas 10 notificações
- Página completa de gerenciamento
- Tipos: info, aviso, alerta, sucesso

### 4. **Página de Perfil**
- Gerenciamento de avatar
- Edição de dados pessoais
- Alteração de senha
- Informações da conta

## 🎯 Como Testar

1. **Acesse o sistema**: http://localhost/cada_clientes_imob/
2. **Faça login** com suas credenciais
3. **Observe a nova topbar** no topo da página
4. **Clique no avatar** (canto superior direito) para ver o menu
5. **Acesse "Meu Perfil"** para fazer upload de avatar
6. **Clique no sino** para ver notificações

## 📸 Funcionalidades Principais

### Upload de Avatar
```
1. Clique no avatar → "Meu Perfil"
2. Clique em "Escolher Foto"
3. Selecione uma imagem
4. Clique em "Salvar Foto"
5. Pronto! Avatar atualizado
```

### Gerenciar Notificações
```
1. Clique no sino (topbar)
2. Veja as últimas notificações
3. Clique em uma notificação para marcar como lida
4. Clique em "Ver todas" para gerenciar
```

### Menu do Usuário
```
1. Clique no avatar/nome (topbar)
2. Veja informações do perfil
3. Acesse:
   - Meu Perfil
   - Configurações
   - Notificações
   - Sair
```

## 📁 Arquivos Importantes

### Novos Arquivos
- `admin/perfil.php` - Página de perfil do usuário
- `admin/api_notificacoes.php` - API de notificações
- `admin/notificacoes.php` - Gerenciamento de notificações
- `database/update_perfil_notificacoes.sql` - Script de BD
- `uploads/avatars/` - Diretório de avatars

### Arquivos Modificados
- `includes/header.php` - Topbar e menu superior
- `assets/css/style.css` - Estilos da topbar
- `database/schema.sql` - Schema atualizado

## 🔧 Verificações

✅ Banco de dados atualizado
✅ Tabela `notificacoes` criada
✅ Campos `avatar` e `telefone` adicionados
✅ Diretório `uploads/avatars/` criado
✅ Notificações de exemplo inseridas
✅ Todos os arquivos validados sem erros

## 🎨 Recursos Visuais

### Desktop
- Topbar completa com todos os elementos
- Sidebar visível permanentemente
- Dropdowns alinhados à direita
- Nome do usuário visível

### Mobile
- Menu hamburguer para sidebar
- Elementos compactos
- Dropdowns full width
- Touch-friendly

## 📱 Responsividade

O sistema se adapta automaticamente a:
- **Desktop**: > 768px - Interface completa
- **Tablet**: ≤ 768px - Interface compacta
- **Mobile**: ≤ 576px - Interface mobile otimizada

## 🔐 Segurança

✅ Validação de tipos de arquivo
✅ Limite de tamanho (5MB)
✅ Proteção contra SQL injection
✅ Autenticação em todas as páginas
✅ Diretório protegido (.htaccess)

## 🎓 Dicas de Uso

### Para Administradores
- Acesse perfil de qualquer página via topbar
- Gerencie notificações em tempo real
- Personalize avatar para identificação rápida

### Para Desenvolvedores
- Use a API de notificações para criar alertas
- Personalize cores no CSS (variáveis CSS)
- Adicione novos tipos de notificação conforme necessário

## 📊 Criar Notificações

Exemplo de código para criar notificações:

```php
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    INSERT INTO notificacoes 
    (usuario_id, titulo, mensagem, tipo, icone, link) 
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    1, // ID do usuário
    'Novo Contrato',
    'Um novo contrato foi cadastrado e precisa de aprovação.',
    'aviso', // info, aviso, alerta, sucesso
    'fa-file-contract',
    '/admin/contratos_aluguel.php'
]);
```

## 🆘 Suporte

### Problemas Comuns

**Avatar não aparece?**
- Verifique permissões da pasta `uploads/avatars/` (755 ou 777)
- Limpe o cache do navegador
- Verifique o console do navegador para erros

**Notificações não carregam?**
- Verifique se as notificações existem no banco
- Abra o console do navegador (F12)
- Confirme que `api_notificacoes.php` está acessível

**Menu não abre em mobile?**
- Limpe o cache do navegador
- Teste em modo anônimo
- Verifique erros no console

## 🎉 Pronto para Usar!

O sistema está completamente funcional e pronto para uso. 

Aproveite as novas funcionalidades!

---

**Sistema de Gerenciamento Imobiliário**
*Versão 2.0 - Menu Superior com Perfil*
