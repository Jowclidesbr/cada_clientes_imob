# Módulo de Relatórios e Análises

## 📊 Visão Geral

O módulo de Relatórios foi desenvolvido para fornecer análises completas e profissionais sobre todos os aspectos do negócio imobiliário, com gráficos dinâmicos e interativos.

## 🎯 Funcionalidades Implementadas

### 1. Dashboard Geral
- **Cartões de Resumo**: Exibição de métricas principais (receitas, despesas, saldo, aluguéis ativos, etc.)
- **Gráfico Receitas x Despesas**: Evolução mensal com linha de saldo acumulado
- **Distribuição de Receitas**: Gráfico de pizza mostrando categorias
- **Status dos Contratos**: Visualização do estado atual de todos os contratos
- **Top 10 Propriedades**: Imóveis mais rentáveis do período

### 2. Relatório Financeiro Completo
- **Fluxo de Caixa Diário**: Entradas e saídas dia a dia com saldo acumulado
- **Receitas por Categoria**: Análise detalhada das fontes de receita
- **Despesas por Categoria**: Controle de gastos por tipo
- **Evolução Financeira**: Comparativo dos últimos 12 meses
- **Tabela de Transações**: Lista detalhada das últimas 50 transações

### 3. Relatório de Contratos de Aluguel
- **Métricas de Aluguéis**: Contratos ativos, receita potencial, inadimplência
- **Receitas Mensais**: Evolução dos pagamentos recebidos
- **Status das Cobranças**: Distribuição entre pagas, pendentes, atrasadas
- **Novos Contratos**: Tendência de crescimento
- **Distribuição por Valor**: Faixas de preço dos aluguéis
- **Top 10 Imóveis**: Propriedades com maior receita

### 4. Relatório de Contratos de Vendas
- **Performance de Vendas**: Volume, ticket médio, conversão
- **Evolução Mensal**: Quantidade e valor de vendas
- **Formas de Pagamento**: À vista, financiamento, parcelado
- **Faixas de Valor**: Distribuição das vendas por preço
- **Comissões por Corretor**: Ranking dos melhores vendedores
- **Tempo de Fechamento**: Análise do ciclo de venda

### 5. Relatório de Performance
- **Ranking de Corretores**: Performance individual detalhada
- **Performance por Tipo de Imóvel**: Vendas e aluguéis por categoria
- **Taxa de Ocupação**: Status dos imóveis (alugados, vendidos, disponíveis)
- **Sazonalidade**: Identificação dos melhores meses
- **Funil de Vendas**: Conversão de propostas
- **Métricas de Tempo**: Velocidade de fechamento

## 🎨 Recursos Visuais

### Gráficos Dinâmicos
- **Chart.js 4.4.0**: Biblioteca profissional de gráficos
- **Tipos de Gráficos**:
  - Barras (vertical e horizontal)
  - Linhas (com área preenchida)
  - Pizza (Pie Chart)
  - Rosca (Doughnut)
  - Combinados (barras + linhas)

### Design Profissional
- Cards de resumo coloridos e informativos
- Layout responsivo e adaptável
- Cores temáticas consistentes
- Ícones Font Awesome
- Animações suaves

### Filtros Avançados
- **Períodos pré-definidos**:
  - Hoje
  - Últimos 7 dias
  - Mês atual
  - Mês anterior
  - Ano atual
  - Personalizado (data início e fim)

## 📤 Funcionalidades de Exportação

### 1. Impressão
- Botão de impressão otimizada
- Layout adaptado para papel
- Remoção de elementos não necessários

### 2. Exportar PDF
- Geração de relatório em PDF
- Preservação de gráficos e formatação

### 3. Enviar por E-mail
- Envio direto do relatório
- Solicitação de e-mail de destino
- Feedback de sucesso/erro

### 4. Exportar Excel
- Download em formato planilha
- Dados estruturados para análise

## 💡 Destaques Técnicos

### Código Limpo e Organizado
- Separação em arquivos por tipo de relatório
- Queries SQL otimizadas
- Código PHP modular
- JavaScript bem estruturado

### Performance
- Queries preparadas com PDO
- Cache de dados quando apropriado
- Carregamento assíncrono de gráficos
- Loading overlay durante processamento

### Segurança
- Proteção contra SQL Injection
- Validação de inputs
- Escape de outputs
- Autenticação requerida

## 📱 Responsividade

- Layout adaptável para desktop, tablet e mobile
- Gráficos responsivos
- Tabelas com scroll horizontal
- Cards que se reorganizam automaticamente

## 🎯 Gráficos Implementados

### Dashboard Geral
1. Receitas x Despesas (barras + linha)
2. Receitas por Categoria (rosca)
3. Status dos Contratos (pizza)
4. Top 10 Propriedades (barras horizontais)

### Financeiro
1. Fluxo de Caixa Diário (barras + linha)
2. Receitas por Categoria (rosca)
3. Despesas por Categoria (rosca)
4. Evolução Anual (linhas)

### Aluguéis
1. Receitas Mensais (barras + linha)
2. Status das Cobranças (rosca)
3. Novos Contratos (linha)
4. Distribuição por Valor (barras)
5. Top Imóveis (barras horizontais)

### Vendas
1. Evolução de Vendas (barras + linha)
2. Status dos Contratos (pizza)
3. Formas de Pagamento (rosca)
4. Faixas de Valor (barras)
5. Top Corretores (barras horizontais)
6. Tempo de Fechamento (rosca)

### Performance
1. Ranking de Corretores (barras horizontais)
2. Vendas por Tipo (rosca)
3. Aluguéis por Tipo (rosca)
4. Taxa de Ocupação (barras empilhadas)
5. Sazonalidade (linha)
6. Funil de Vendas (barras)

## 🚀 Como Usar

1. Acesse **Relatórios e Análises** no menu lateral
2. Escolha o tipo de relatório desejado
3. Selecione o período de análise
4. Visualize os gráficos e métricas
5. Use os botões para imprimir ou exportar

## 📊 Métricas Calculadas

- Taxa de Inadimplência
- Taxa de Conversão
- Ticket Médio
- ROI por Tipo de Imóvel
- Taxa de Ocupação
- Tempo Médio de Fechamento
- Sazonalidade
- Performance Individual

## 🎨 Cores do Sistema

- **Sucesso/Positivo**: Verde (#10b981)
- **Erro/Negativo**: Vermelho (#ef4444)
- **Aviso**: Laranja (#f59e0b)
- **Informação**: Azul (#3b82f6)
- **Neutro**: Roxo (#8b5cf6)

## 📈 Sugestões de Uso

1. **Reuniões Gerenciais**: Use o Dashboard Geral para visão executiva
2. **Planejamento Financeiro**: Analise o Relatório Financeiro mensal
3. **Gestão de Inadimplência**: Monitore o Relatório de Aluguéis
4. **Incentivo à Equipe**: Compartilhe o Relatório de Performance
5. **Análise de Mercado**: Use a Sazonalidade para planejar campanhas

---

**Desenvolvido com**: PHP, Chart.js, Font Awesome, CSS3
**Status**: ✅ Completo e funcional
