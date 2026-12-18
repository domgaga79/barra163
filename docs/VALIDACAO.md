# Validação local do Barra 163

## Atualização v1.1.0 — 08/10/2026

PHP 8.3.6, MariaDB 10.11, jQuery local e Chrome Headless. Teste realizado em uma raiz pública preparada por `bin/publicar.php`, separada da pasta privada. Nenhuma conta Softhost foi acessada ou modificada.

- Publicação inicial aceita em raiz nova; execução repetida sem a opção de atualização recusada.
- Atualização de raiz conhecida aceita, com backup público criado e arquivo adicional preservado.
- Uma entrada alterada para representar outro projeto provocou recusa da atualização; o arquivo permaneceu intacto.
- Recursos privados não foram copiados para a raiz pública.
- Acesso pela raiz `/` e redirecionamento HTTP 302 de `/public/` e `/public/index.php` para `/` conferidos.
- Sair pela conta, pelo menu do celular e pelo topo conferido; após sair, API protegida respondeu HTTP 401.
- Conteúdo e nome foram limpos da interface após sair. Novo login, atualização do navegador e permanência fora do sistema após a saída conferidos.
- Navegação por painel, mapa, hóspedes, limpeza, financeiro, relatórios e configurações preservou o mesmo documento.
- “Mais da operação” abre próximas chegadas e pendências no celular; “Recolher detalhes” fecha novamente.
- Botão Sair permaneceu dentro da tela e não houve overflow horizontal da página nos seis tamanhos abaixo.
- Nenhum erro JavaScript foi registrado. Sintaxe PHP e JavaScript conferida.

| Tela | Rolagem da página | Área de conteúdo |
| --- | --- | --- |
| 1366 × 768 | Sem rolagem | Sem rolagem no painel principal |
| 1440 × 900 | Sem rolagem | Sem rolagem no painel principal |
| 1024 × 768 | Sem rolagem | Sem rolagem no painel principal |
| 390 × 844 | Sem rolagem | Sem rolagem no painel principal |
| 360 × 640 | Sem rolagem | Rolagem interna para acessar todo o conteúdo |
| 320 × 568 | Sem rolagem | Rolagem interna para acessar todo o conteúdo |

As listas de entradas e próximas chegadas no computador podem rolar internamente, mesmo quando o painel principal cabe por inteiro. Em telas menores, listas longas, formulários e detalhes expandidos, a rolagem da área de conteúdo mantém todos os registros acessíveis. A altura também depende da quantidade de dados e do tamanho de fonte/zoom escolhido pela pessoa.

As capturas atuais estão em `docs/previas/`. Elas mostram Fernando Bastista Souza, conforme solicitado, sobre dados fictícios de demonstração. A identidade exibida foi ajustada apenas no contexto das capturas; a instalação de produção utiliza os acessos reais criados pelo administrador.

O servidor Apache/Softhost, SSL e cPanel ainda precisam ser conferidos após a instalação real. O teste local utilizou o servidor PHP e validou as entradas públicas, o redirecionamento PHP e a interface; ele não executou um servidor Apache. As regras de negócio e o esquema do banco não foram alterados nesta atualização. A validação inicial está registrada abaixo.

## Validação inicial v1.0.0

Validação local em 08/10/2026, com banco e dados fictícios separados da operação. Nenhum servidor Softhost ou banco de produção foi alterado.

## Ambiente

- PHP 8.3.6, PDO/MySQL e mbstring.
- MariaDB 10.11, com tabelas InnoDB e sintaxe destinada a MySQL/MariaDB.
- jQuery 3.7.1 incluído localmente.
- Navegador Chromium/Chrome Headless, com tela desktop 1440 × 1000 e tela mobile 390 × 844.

## Verificações realizadas

| Grupo | Resultado |
| --- | --- |
| Sintaxe | 18 arquivos PHP e JavaScript principal verificados |
| Regras de negócio | 32 verificações passaram |
| Concorrência | Duas requisições independentes para a mesma cama: uma aceita, outra recusada com conflito 409 |
| Sessão e CSRF | Acesso sem login recusado; token inválido recusado; senha provisória bloqueia operação até troca |
| Perfis | Limpeza acessa acomodações e não acessa hóspedes, reservas, financeiro, usuários, auditoria ou pagamentos |
| Interface | Login, criação de reserva, consumo, dois pagamentos parciais e fechamento do saldo testados pelo navegador |
| Navegação | Objeto de controle conservado no documento durante a troca dos módulos; não ocorreu recarregamento da página |
| Responsividade | Painel e mapa testados em 390 px; corrigido overflow da grade do painel; rolagem horizontal fica dentro do mapa/tabelas |
| Impressão | Ficha/conta autenticada aberta e conferida visualmente |
| Exportação | CSV financeiro autenticado gerado, com números monetários positivos/negativos preservados |
| Backup | Backup SQL gerado e importado em banco novo; 17 reservas da demonstração recuperadas |
| Metadados | Endereço absoluto do sistema, ícone, ícone Apple e OG conferidos com a URL de produção escolhida |
| Imagem OG | PNG 1200 × 630 conferido; identificação completa dentro das margens |

As regras verificadas incluem datas inválidas, capacidade, cama versus quarto privativo, conflitos, entrada no dia da saída anterior, bloqueios, limpeza, documentos e acompanhantes no check-in, transferência para cama limpa, pagamentos acima do saldo, devolução acima do recebido, reenvio de pagamento, edição desatualizada, checkout quitado e geração de tarefa de limpeza.

As capturas da versão inicial foram substituídas pelas capturas atuais em `docs/previas/`. Nomes, quartos, tarifas e documentos mostrados são fictícios. As capturas foram feitas com animações reduzidas para registrar o estado final das telas; os efeitos continuam habilitados no produto quando o navegador não pede redução de movimento.

## Conferência necessária no servidor real

O pacote ainda precisa ser instalado e conferido na conta Softhost: raiz pública, versão/extensões PHP do domínio e do Terminal, permissões de `storage`, acesso ao MySQL, SSL e tarefa cron. Não houve teste no servidor real nem numa instância Oracle MySQL durante esta entrega; a execução de banco foi validada no MariaDB compatível.

Booking/Airbnb/Hostelworld, gateway de pagamento, SMTP, plataformas oficiais e envio automático de WhatsApp não foram integrados ou apresentados como funcionando. O escopo entregue está descrito no README.

Os scripts `tests/integration.php` e `tests/concurrency-worker.php` são destinados a banco descartável com nome iniciado por `test_`; recusam banco operacional. Os detalhes de estrutura e instalação estão em `INSTALAR.md`.
