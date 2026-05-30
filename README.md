# Cobrify

Cobrify é um sistema para gestão de clientes, acordos e metas mensais.

A proposta do projeto é ajudar profissionais que lidam com uma carteira de clientes a acompanhar valores negociados, pagamentos recebidos, pendências e o avanço da meta do mês em um único painel.

## Sobre o projeto

O Cobrify nasceu para resolver um problema simples: organizar clientes, acordos e metas financeiras sem depender de planilhas soltas ou controles manuais confusos.

Com ele, o usuário consegue cadastrar seus clientes, registrar acordos, acompanhar valores pagos e entender rapidamente como está o desempenho financeiro do mês.

## O que o Cobrify permite fazer

- Gerenciar uma carteira de clientes
- Cadastrar dados de contato e endereço dos clientes
- Registrar acordos vinculados a clientes
- Definir metas mensais
- Acompanhar o avanço da meta do mês
- Visualizar valores negociados, pagos e pendentes
- Identificar acordos que precisam de atenção
- Filtrar informações por mês, ano, cliente, meta e status
- Consultar detalhes de metas, clientes e acordos

## Principais áreas do sistema

### Resumo

A tela de resumo mostra uma visão geral do mês selecionado.

Ela permite acompanhar:

- Total negociado
- Total pago
- Total pendente
- Porcentagem da meta alcançada
- Acordos que precisam de atenção

Essa tela funciona como o painel principal para entender rapidamente a situação financeira do mês.

### Metas

A área de metas permite cadastrar e acompanhar metas mensais.

Cada usuário pode ter uma meta por mês e ano. A partir dos acordos vinculados, o sistema calcula o progresso da meta.

### Clientes

A área de clientes permite manter uma carteira organizada com dados como:

- Nome
- Razão social
- CNPJ
- Site
- E-mail
- Telefone
- Contrato
- Endereço

O sistema também possui apoio ao preenchimento de endereço por CEP.

### Acordos

A área de acordos permite registrar os valores negociados com cada cliente e acompanhar o andamento da negociação e do pagamento.

Cada acordo possui status, vencimento, valor negociado, valor pago e vínculo com uma meta mensal.

## Como o dinheiro é tratado

O Cobrify foi pensado para evitar erros comuns com valores financeiros.

Na interface, o usuário vê e digita valores em reais, como:

```txt
R$ 10,99
R$ 250,95
R$ 1.000,00
````

Internamente, o sistema armazena esses valores em centavos para manter precisão nos cálculos.

## Para quem o Cobrify foi pensado

O sistema pode ser usado por profissionais que precisam acompanhar clientes e recebimentos, como:

- Advogados
- Consultores
- Prestadores de serviço
- Profissionais autônomos
- Pequenas operações comerciais

A ideia principal é permitir que cada usuário tenha sua própria carteira de clientes, suas próprias metas e seu próprio acompanhamento financeiro.

## Estado atual

O Cobrify já cobre o fluxo principal do MVP:

1. cadastrar clientes;
2. cadastrar metas mensais;
3. cadastrar acordos;
4. acompanhar valores pagos, pendentes e negociados;
5. visualizar um resumo do mês;
6. controlar dados por usuário autenticado.

## Próximos passos

Algumas evoluções possíveis para o projeto:

- Melhorar os gráficos do resumo
- Criar fechamento automático de metas mensais
- Atualizar status de acordos vencidos automaticamente
- Criar relatórios
- Adicionar notificações de vencimento
- Melhorar a análise histórica entre meses
