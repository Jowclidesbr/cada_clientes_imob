# Regras de Negócio - Sistema Imobiliário

## 1. Taxa de Administração de Aluguéis

### Descrição
A taxa de administração é o percentual cobrado pela imobiliária para gerenciar imóveis alugados. Este valor representa a receita da imobiliária.

### Regras
- **Percentual padrão**: 10% do valor bruto do aluguel mensal
- **Faixa recomendada**: entre 8% e 12% do valor do aluguel
- **Faixa negociável**: pode variar entre 5% e 10% em casos específicos

### Funcionamento no Sistema

#### 1. Cadastro de Contrato de Aluguel
Ao cadastrar um novo contrato de aluguel:
- O usuário define a **Taxa de Administração** (campo obrigatório, padrão 10%)
- O sistema calcula automaticamente a **Receita Mensal Estimada** da imobiliária
- Fórmula: `Receita = Valor Aluguel × (Taxa Administração ÷ 100)`

#### 2. Lançamento Automático de Receita
Quando o contrato é salvo, o sistema:
- Cria automaticamente uma **transação financeira** de entrada (receita)
- **Tipo**: Entrada
- **Categoria**: Aluguel
- **Descrição**: "Taxa de Administração - [Número do Contrato]"
- **Valor**: Calculado com base na taxa definida
- **Data de Vencimento**: Mesmo dia de vencimento do aluguel
- **Status**: Pendente
- **Vínculos**: Contrato de aluguel, propriedade, cliente

#### 3. Exemplo Prático
```
Valor do Aluguel: R$ 2.000,00
Taxa de Administração: 10%
Receita da Imobiliária: R$ 200,00 (lançada automaticamente como transação pendente)
```

Se a taxa for 8%:
```
Valor do Aluguel: R$ 2.000,00
Taxa de Administração: 8%
Receita da Imobiliária: R$ 160,00
```

---

## 2. Comissão de Venda de Imóveis

### Descrição
A comissão imobiliária é o percentual cobrado pela imobiliária na intermediação de venda de imóveis. Este valor representa a receita da imobiliária pela transação.

### Regras
- **Percentual padrão**: 6% do valor total da venda
- **Faixa para imóveis urbanos**: entre 5% e 6%
- **Faixa para imóveis rurais**: entre 6% e 10%
- Percentual acordado entre proprietário e imobiliária
- Comissão devida ao final da negociação

### Funcionamento no Sistema

#### 1. Cadastro de Contrato de Venda
Ao cadastrar um novo contrato de venda:
- O usuário define a **Taxa de Comissão** (campo obrigatório, padrão 6%)
- O sistema calcula automaticamente a **Receita Estimada** da imobiliária
- Fórmula: `Receita = Valor Venda × (Taxa Comissão ÷ 100)`

#### 2. Lançamento Automático de Receita
Quando o contrato é salvo, o sistema:
- Cria automaticamente uma **transação financeira** de entrada (receita)
- **Tipo**: Entrada
- **Categoria**: Venda
- **Descrição**: "Comissão de Venda - [Número do Contrato]"
- **Valor**: Calculado com base na taxa definida
- **Data de Vencimento**: Data da venda
- **Status**: Pendente
- **Vínculos**: Contrato de venda, propriedade, cliente

#### 3. Exemplos Práticos

**Imóvel Urbano:**
```
Valor da Venda: R$ 300.000,00
Taxa de Comissão: 6%
Receita da Imobiliária: R$ 18.000,00 (lançada automaticamente como transação pendente)
```

**Imóvel Rural:**
```
Valor da Venda: R$ 500.000,00
Taxa de Comissão: 8%
Receita da Imobiliária: R$ 40.000,00
```

**Imóvel Urbano com taxa negociada:**
```
Valor da Venda: R$ 250.000,00
Taxa de Comissão: 5%
Receita da Imobiliária: R$ 12.500,00
```

---

## Observações Gerais

### Para Aluguéis e Vendas
1. A receita é lançada com status **"pendente"** e deve ser marcada como paga quando o valor for efetivamente recebido
2. A transação fica vinculada ao contrato para rastreabilidade
3. O campo de observações da transação registra o percentual aplicado e o valor base do cálculo
4. Comissões de corretores são lançadas separadamente e não afetam a receita da imobiliária

### Relatórios Relacionados
- **Dashboard Financeiro**: Exibe a soma das receitas (administração + vendas)
- **Transações Financeiras**: Lista todas as receitas com filtros por categoria
- **Alertas**: Notifica sobre receitas pendentes ou atrasadas

### Melhorias Futuras
- [ ] Geração automática de receitas recorrentes mensais (aluguéis)
- [ ] Histórico de alterações nas taxas
- [ ] Relatório específico de receitas por propriedade
- [ ] Cálculo de projeção anual de receitas
- [ ] Divisão automática de comissão entre imobiliária e corretor
