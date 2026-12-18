# Arquitetura do Barra 163

## Decisões do primeiro pacote

Aplicação única para um hostel, com frontend persistente em HTML/CSS/jQuery, API JSON em PHP e banco MySQL/InnoDB. A hospedagem atende cada pedido PHP normalmente; não precisa manter processos Node.js, WebSocket ou workers em execução.

| Camada | Responsabilidade |
| --- | --- |
| `public/index.php` | Documento inicial, tela de entrada, estrutura do painel e metadados |
| `public/assets/app.js` | Navegação, diálogos, formulários, requisições AJAX e atualização das telas |
| `public/api.php` | Rotas permitidas, métodos HTTP, formato JSON, sessão, CSRF e autorização |
| `app/Auth.php` | Login, bloqueio de tentativas, sessão, perfis e validade dos acessos |
| `app/Domain.php` | Validação de dados, disponibilidade, reservas, conta, limpeza e relatórios |
| `app/Database.php` | PDO, consultas preparadas e transações |
| `database/schema.sql` | Tabelas InnoDB, índices e relações |
| `bin/` | Tarefas privadas que podem ser executadas pelo Terminal/cron |

Não há navegação que busque fragmentos PHP e execute scripts arbitrários. A interface recebe JSON, escapa texto antes de inserir HTML e conserva a mesma página durante os módulos. Pedidos de gravação usam POST, validação no servidor e token CSRF.

## Cama e quarto privativo

Uma `unit` é uma unidade vendável. Em dormitórios, cada cama é uma unidade com capacidade 1. Em quartos privativos, o quarto inteiro é uma unidade com capacidade configurável. Uma reserva pode conter várias unidades.

| Exemplo | Quartos | Unidades vendáveis | Pessoas máximas |
| --- | --- | --- | --- |
| Dormitório com seis camas | 1 | 6 | 6 |
| Suíte privativa para casal | 1 | 1 | 2 |
| Grupo com quatro camas | Usa um ou mais quartos | 4 na reserva | Soma da capacidade das unidades |

Por isso, os indicadores de ocupação usam noites de **unidades**, não necessariamente pessoas ou quartos físicos. O painel diferencia ocupação física atual (`in_house`) de previsão de acomodações reservadas.

## Relações do banco

| Tabela | Conteúdo / relação |
| --- | --- |
| `b163_rooms` | Dormitórios e quartos físicos |
| `b163_units` | Camas ou quartos inteiros; pertence a um quarto |
| `b163_guests` | Cadastro das pessoas |
| `b163_reservations` | Responsável, período, origem, situação e versão da reserva |
| `b163_reservation_units` | Unidades da reserva com diária e quantidade de noites preservadas |
| `b163_reservation_guests` | Pessoas vinculadas à reserva/grupo |
| `b163_charges` | Consumos e serviços adicionais |
| `b163_payments` | Recebimentos e devoluções, com chave única de idempotência |
| `b163_expenses` | Despesas pagas do hostel |
| `b163_blocks` | Retirada de uma unidade da disponibilidade durante um período |
| `b163_users` | Pessoas da equipe, perfil, senha e versão de sessão |
| `b163_audit` | Registro de ações sem armazenar senhas ou documentos nos detalhes |
| `b163_settings` | Dados operacionais do hostel |
| `b163_meta` | Versão do esquema e identificação de demonstração |
| `b163_login_attempts` | Controle de tentativas de login |

O prefixo `b163_` evita colisão com nomes genéricos de outros sistemas. Ainda assim, a instalação recomendada usa um banco exclusivo.

## Reserva e disponibilidade

O intervalo é **[entrada, saída)**: a entrada conta e a saída não conta. Uma nova reserva pode começar no dia em que a anterior termina.

Para criar/editar reserva ou bloqueio, o servidor abre uma transação, bloqueia as unidades envolvidas em ordem crescente, confere períodos já registrados e só então grava. Outra requisição para a mesma cama aguarda esse bloqueio e encontra a reserva já confirmada pela primeira transação. O nível de isolamento é READ COMMITTED para as leituras posteriores ao bloqueio.

Reservas pendentes, confirmadas e hospedadas retiram disponibilidade. Canceladas e não comparecidas liberam as unidades. Uma estadia hospedada cuja saída passou continua bloqueando novas vendas até ser encerrada ou prorrogada. O check-in também confere se a estadia anterior saiu de fato.

O campo `version` evita que uma tela antiga sobrescreva alterações de outro operador. Em conflito, a interface pede que a reserva seja aberta novamente.

```mermaid
flowchart TD
    P["Pendente"] --> C["Confirmada"]
    C --> H["Hospedado"]
    H --> E["Encerrada"]
    P --> X["Cancelada"]
    C --> X
    P --> N["Não compareceu"]
    C --> N
```

Check-in exige documento do responsável, pessoas vinculadas em número igual à ocupação, disponibilidade e limpeza pronta. Checkout exige saldo zero e envia as acomodações para “a limpar”. A transferência de uma estadia em andamento exige a nova acomodação limpa e marca as camas deixadas como pendentes de limpeza.

## Conta e caixa

Valores monetários entram na API como inteiros em centavos. Diárias preservam a tarifa da reserva, mesmo se a diária padrão da acomodação mudar depois.

```text
Total da conta = diárias + consumos − desconto
Recebido líquido = recebimentos − devoluções
Saldo da conta = total − recebido líquido
Caixa do período = recebimentos − devoluções − despesas pagas
```

Pagamentos possuem chave única de idempotência: reenvios iguais devolvem o lançamento já realizado. O mesmo identificador com valor/operação diferente é recusado. A recepção não pode receber acima do saldo nem devolver acima do recebido. Pagamentos de contas encerradas são bloqueados para preservar o fechamento.

Contas de reservas canceladas mantêm os valores originais como histórico; não são mais apresentadas como contas abertas a receber. A recepção confere e registra devoluções. Não existe regra automática de multa/retenção nesta versão.

Datas de estadia e despesas pagas são datas locais. Timestamps de transações e auditoria são gravados em UTC e convertidos para America/Bahia na apresentação e exportação.

## Perfis

| Ação | Administração | Recepção | Limpeza |
| --- | --- | --- | --- |
| Ver painel, hóspedes e reservas | Sim | Sim | Não |
| Criar/editar reserva, conta e pagamento | Sim | Sim | Não |
| Bloquear/liberar acomodação | Sim | Sim | Não |
| Ver caixa e exportar movimentos | Sim | Sim | Não |
| Registrar despesa | Sim | Não | Não |
| Ver e atualizar limpeza | Sim | Sim | Sim |
| Criar quartos, ajustar diárias e equipe | Sim | Não | Não |
| Ver relatórios e histórico de ações | Sim | Não | Não |
| Trocar a própria senha | Sim | Sim | Sim |

As restrições são verificadas na API e não dependem de esconder botões. Senhas provisórias exigem troca antes de operar. Redefinição e mudanças de acesso invalidam sessões anteriores.

## Atualização das telas

Após cada gravação, o módulo e o detalhe da reserva são atualizados via AJAX. Painel, mapa e limpeza conferem dados a cada 60 segundos quando a aba está visível, sem formulário aberto. Em edição, a interface preserva os valores preenchidos; versões desatualizadas são conferidas no servidor.

Não há operação offline: uma confirmação só é apresentada após resposta de gravação do servidor.

## Implantação e evolução

Configuração, sessões e backups permanecem fora da raiz pública. O instalador não sobrescreve tabelas existentes. O backup usa uma leitura consistente e pode ser agendado no cron, com restauração em banco novo.

Uma atualização futura deve preservar `config.php`, dados e histórico, criar migrations versionadas e fazer backup antes de alterar esquema. O instalador v1 não é um atualizador; não deve ser executado novamente sobre a instalação em uso.

Prioridades propostas para a próxima etapa:

1. Confirmar inventário, tarifas, horários, políticas e marca oficial do hostel.
2. Motor público de disponibilidade e pedidos de reserva, com regras de sinal/cancelamento.
3. Pré-check-in, documentos de todos os hóspedes e atribuição de pessoa a cama.
4. Integração oficial de canais ou channel manager, incluindo importação, comissão, sincronização e reconciliação de reservas.
5. SMTP e recuperação pública de senha com token temporário; automações de confirmação/lembrete conforme políticas do hostel.
6. Gateway de pagamento/Pix, validação de webhooks e conciliação.
7. Calendário de tarifas e temporadas, restrição de permanência, descontos e comissões por canal.
8. Fechamento de caixa por turno, contas a pagar, ajustes financeiros auditáveis e fluxo fiscal próprio.
9. Histórico diário de inventário e relatórios de ocupação efetivamente realizada.
10. Integrações oficiais de registro de hóspedes conforme requisitos e credenciais do estabelecimento.

Essas prioridades são uma proposta de evolução. Nenhuma integração externa aparece como ativa no pacote inicial.
