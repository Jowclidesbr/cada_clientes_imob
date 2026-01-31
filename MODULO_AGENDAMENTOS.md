# 📅 Módulo de Agendamento

## Visão Geral

Sistema completo de agendamento de compromissos para imobiliária, com calendário dinâmico, sistema de alertas e confirmações.

## Funcionalidades

### 1. Tipos de Compromissos

#### 🏠 Visita em Propriedade
- Cliente interessado visita uma propriedade cadastrada
- Pode ser para aluguel ou compra
- Vincula a uma propriedade específica

#### 🏢 Visita na Loja
- Cliente vem até a imobiliária
- Reunião com corretor
- Primeira consulta ou negociação

#### 🤝 Visita Proprietário (Captação)
- Corretor visita proprietário
- Conhecer imóvel para captação
- Possível novo cadastro de venda

### 2. Dashboard com Calendário

#### Recursos do Calendário:
- **Visualizações**: Mês, Semana, Dia, Lista
- **Cores por Tipo**:
  - 🔵 Azul: Visita em Propriedade
  - 🟢 Verde: Visita na Loja
  - 🟡 Amarelo: Visita Proprietário
- **Bordas por Status**:
  - Cinza: Agendado
  - Verde: Confirmado
  - Azul: Realizado
  - Vermelho: Cancelado

#### Painel Lateral:
- Compromissos de hoje
- Botão de confirmação rápida
- Estatísticas dos últimos 30 dias

### 3. Sistema de Alertas

#### Alerta Automático:
- Exibe popup ao acessar o sistema (uma vez por dia)
- Mostra compromissos do dia aguardando confirmação
- Link direto para a agenda

#### Página de Alertas:
- Cards com totais de compromissos
- Lista completa de compromissos de hoje
- Integrado com outros alertas do sistema

### 4. CRUD Completo

#### Criar/Editar Agendamento:
- Formulário inteligente que ajusta campos por tipo
- Auto-preenchimento de dados do cliente
- Seleção de propriedade cadastrada
- Campo livre para endereços não cadastrados

#### Listar Agendamentos:
- Tabela completa com todos os agendamentos
- Filtros e ordenação
- Ações: Editar, Excluir

#### Confirmação:
- Confirmação rápida no dashboard
- Confirmação via calendário
- Registra usuário e data/hora da confirmação

## Como Usar

### Acessar o Módulo

1. No menu lateral, clique em **"Agendamentos"**
2. Você verá o dashboard com o calendário

### Criar Novo Agendamento

1. Clique em **"Novo Agendamento"**
2. Selecione o **tipo de compromisso**
3. Preencha **título** e **data/hora**
4. Escolha um **cliente cadastrado** ou preencha manualmente
5. Para visitas em propriedade, selecione a **propriedade**
6. Adicione **observações** se necessário
7. Clique em **"Salvar"**

### Confirmar Compromisso

#### Opção 1 - Dashboard:
1. Veja a lista "Compromissos de Hoje"
2. Clique no botão **"Confirmar"**

#### Opção 2 - Calendário:
1. Clique no evento no calendário
2. No popup, clique em **"Confirmar"**

### Ver Detalhes

1. Clique em qualquer evento no calendário
2. O popup mostra todas as informações
3. Opções: Editar, Confirmar, Fechar

## Estrutura Técnica

### Arquivos Criados

```
admin/
├── agendamentos.php              # Página principal (Dashboard/Lista/Form)
├── api_agendamentos_hoje.php     # API para alertas automáticos
└── alertas.php                   # Atualizado com alertas de agendamentos

includes/
└── header.php                    # Atualizado com alerta automático

database/
└── agendamentos                  # Nova tabela no banco
```

### Tabela: agendamentos

```sql
id                    # ID único
tipo                  # Tipo de compromisso (ENUM)
titulo                # Título do agendamento
descricao             # Descrição detalhada
data_hora             # Data e hora do compromisso
duracao_minutos       # Duração em minutos

# Relacionamentos
cliente_id            # FK para clientes (opcional)
propriedade_id        # FK para propriedades (opcional)
usuario_id            # FK para usuários (corretor)

# Dados específicos
cliente_nome          # Nome do cliente (se não cadastrado)
cliente_telefone      # Telefone
cliente_email         # Email
endereco_visita       # Endereço da visita

# Status e controle
status                # agendado, confirmado, realizado, cancelado
confirmado_em         # Timestamp da confirmação
confirmado_por        # Usuário que confirmou
alerta_enviado        # Flag de alerta enviado
observacoes           # Observações gerais

# Auditoria
criado_em             # Timestamp criação
atualizado_em         # Timestamp atualização
```

### Bibliotecas Utilizadas

- **FullCalendar 6.1.10**: Calendário interativo
- **SweetAlert2**: Popups modernos
- **Flatpickr**: Date picker (já integrado)
- **Font Awesome**: Ícones

## Fluxo de Trabalho Recomendado

### Para Corretores:

1. **Manhã**: Acesse o sistema e veja os alertas do dia
2. **Confirme** cada compromisso por telefone/WhatsApp
3. **Marque como confirmado** no sistema
4. Após realizar, altere status para **"Realizado"**
5. Adicione **observações** sobre o resultado

### Para Administradores:

1. Monitore a página **"Alertas"**
2. Verifique compromissos não confirmados
3. Analise estatísticas de agendamentos
4. Exporte relatórios (futura implementação)

## Dicas e Boas Práticas

### ✅ Fazer:
- Confirme compromissos com antecedência
- Adicione observações detalhadas após cada visita
- Use títulos descritivos
- Mantenha dados de contato atualizados
- Marque como "Realizado" após completar

### ❌ Evitar:
- Não deixe compromissos sem confirmação
- Não use endereços genéricos
- Não esqueça de informar o cliente
- Não cancele sem registrar o motivo nas observações

## Recursos Futuros (Roadmap)

- [ ] Envio de SMS/WhatsApp automático
- [ ] Notificações por email
- [ ] Lembretes 1 hora antes
- [ ] Integração com Google Calendar
- [ ] Relatórios de taxa de conversão
- [ ] Histórico de visitas por propriedade
- [ ] App mobile para check-in

## Suporte

Para dúvidas ou problemas:
1. Verifique este guia primeiro
2. Consulte a página de **Alertas** para pendências
3. Entre em contato com o administrador do sistema

---

**Desenvolvido em:** Janeiro 2026
**Versão:** 1.0
**Status:** ✅ Produção
