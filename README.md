# Hostel Barra 163 — gestão v1.1.0

[![PHP - sintaxe](https://github.com/domgaga79/barra163/actions/workflows/php-lint.yml/badge.svg)](https://github.com/domgaga79/barra163/actions/workflows/php-lint.yml)


> **Escopo do GitHub:** importação parcial. As instruções históricas de instalação precisam ser conferidas com os arquivos publicados. Consulte [MIGRACAO.md](MIGRACAO.md) antes de instalar; há dois arquivos em revisão e os dados iniciais ainda precisam ser validados.

[Catálogo de sistemas Bacuri Digital](https://github.com/domgaga79/bacuri-sistemas)

Sistema de controle em PHP, MySQL e jQuery, preparado para a hospedagem Linux/cPanel da Softhost. O painel carrega dados via AJAX: menus, formulários e mudanças de status não recarregam o documento.

Endereço escolhido: **https://barra163.bacuridigital.com**. O endereço é configurável; entregar este pacote não cria o subdomínio nem publica o sistema.

## Telas do sistema

Capturas da versão 1.1.0 em homologação local (08/10/2026), com dados fictícios. Não representam o banco de produção. Consulte a [validação histórica](docs/VALIDACAO.md).

### Painel e reservas

| Painel de ocupação | Mapa de reservas |
|---|---|
| ![Painel de ocupação](docs/previas/02-painel-desktop.png) | ![Mapa de reservas](docs/previas/03-mapa-desktop.png) |

### Operação e financeiro

| Nova reserva | Gestão de limpeza |
|---|---|
| ![Nova reserva](docs/previas/04-reserva-desktop.png) | ![Gestão de limpeza](docs/previas/07-limpeza-desktop.png) |

| Financeiro | Painel responsivo |
|---|---|
| ![Financeiro](docs/previas/08-financeiro-desktop.png) | <img src="docs/previas/11-painel-mobile.png" width="220" alt="Painel em dispositivo móvel"> |

[Ver demais capturas](docs/previas/).

## Comece aqui

1. Leia **INSTALAR.md**.
2. Crie um banco exclusivo no cPanel.
3. Preencha `config/config.php` usando `config/config.example.php`.
4. Configure a raiz pública e abra `/install.php` com sua chave de instalação.
5. Entre com o acesso que você criou e cadastre os quartos e camas reais.

Nenhuma senha de produção vem predefinida. A instalação não insere nomes, tarifas ou capacidade fictícia na operação.

## Funcionalidades entregues

| Área | Disponível nesta versão |
| --- | --- |
| Painel | Ocupação física atual, chegadas, saídas em atraso, recebimentos do dia, previsão de 7 dias, limpeza e saldo a receber |
| Inventário | Dormitórios mistos/femininos/masculinos vendidos por cama; quartos privativos vendidos inteiros; capacidade e diária padrão |
| Reservas | Criação, edição, prorrogação, transferência de acomodação, origem manual, grupos, desconto, observações e mapa de 14 dias |
| Disponibilidade | Verificação no servidor, bloqueios por período e recusa de reservas simultâneas para a mesma unidade |
| Hóspedes | Cadastro, documento, nascimento, nacionalidade, contato, observações, busca e paginação |
| Estadia | Confirmação, check-in, checkout, cancelamento, não comparecimento e vínculo de acompanhantes |
| Conta | Diárias, consumos, pagamentos parciais, devoluções e prevenção de pagamento duplicado |
| Limpeza | Filas “a limpar”, “em limpeza” e “pronta”; observações por unidade; checkout cria pendência automaticamente |
| Caixa | Recebimentos registrados, devoluções, despesas pagas e saldo do período |
| Comunicação | Abre WhatsApp com os dados da reserva; a recepção revisa e envia a mensagem |
| Documentos | Ficha e conta para imprimir ou salvar como PDF pelo navegador |
| Relatórios | Ocupação reservada por noite, diária média prevista, origem das reservas, caixa e CSV |
| Equipe | Administração, recepção e limpeza; troca obrigatória de senha provisória; recuperação por administrador/CLI |
| Acesso | Sair visível no topo e no menu, encerramento da sessão e retorno ao login sem recarregar |
| Controle | Histórico de ações, proteção CSRF, sessão privada, consultas preparadas e controle de edição concorrente |
| Visual | Layout compacto na altura da janela, rolagem interna nas listas, detalhes expansíveis no celular, responsivo, transições, animação de indicadores, ícones locais e OG PNG 1200 × 630 |
| Operação | Instalador web/CLI, preparação e atualização de raiz pública sem `/public` na URL, backup dos arquivos públicos e backup consistente por CLI para agendar no cron |

## Limites desta versão

- Booking.com, Hostelworld e Airbnb são **origens registradas manualmente**. A sincronização de tarifas, disponibilidade e reservas exige integração oficial ou um channel manager contratado.
- Pix, cartão e transferência são **registros feitos pela recepção**. Não há gateway, cobrança, confirmação bancária ou conciliação automática.
- O WhatsApp abre uma conversa preparada. Não há envio automático, fila de mensagens ou integração com a API do WhatsApp.
- Não há motor público de reservas, pré-check-in público, documentos fiscais, ligação com plataformas oficiais de registro de hóspedes, cobrança de multa automática ou contas a pagar futuras.
- A ficha impressa é um documento interno. Ela não substitui formulários ou obrigações oficiais do estabelecimento.
- A recuperação de senha acontece pela administração ou pelo script privado. Recuperação pública por e-mail depende da próxima etapa com SMTP configurado.
- Reservas pendentes seguram a disponibilidade até confirmação ou cancelamento manual. Tarifas sazonais são informadas na própria reserva; não existe calendário automático de regras de preço.
- O tipo “feminino/masculino” identifica o dormitório. A distribuição de hóspedes entre camas e a conferência dessas regras são feitas pela recepção; não há atribuição individual de pessoa por cama no grupo.
- A ocupação histórica utiliza a capacidade atualmente ativa. Fechamentos históricos com inventário variável demandam histórico diário de inventário numa próxima versão.

As extensões acima estão detalhadas em `docs/ARQUITETURA-E-PROXIMAS-ETAPAS.md`.

## Marca e fontes

A identificação visual foi reproduzida em vetor a partir da placa da fachada encontrada na pesquisa. Não foi encontrado um arquivo oficial independente de logotipo. O PNG da fachada tem sua origem registrada em `docs/PESQUISA-E-MARCA.md`.

## Arquivos principais

| Pasta | Finalidade |
| --- | --- |
| `app/` | Autenticação, validação, regras do hostel, banco e instalação |
| `config/` | Configuração privada; somente o exemplo acompanha o pacote |
| `database/` | Esquema inicial MySQL/InnoDB |
| `public/` | Entradas PHP e recursos que o navegador pode acessar |
| `bin/` | Instalação, backup, recuperação, publicação de arquivos e demonstração |
| `storage/` | Sessões, logs e backups privados |
| `docs/` | Guia de operação, pesquisa, arquitetura e validação |
| `tests/` | Testes de regras de negócio e concorrência em banco descartável |

Requisitos e procedimento detalhado: **INSTALAR.md**.

## Validação automatizada

O workflow [PHP lint](.github/workflows/php-lint.yml) verifica a sintaxe dos arquivos PHP versionados com PHP 8.4. Não executa o sistema, não acessa bancos e não faz deploy. A validação funcional e a compatibilidade com o ambiente de hospedagem são etapas separadas.


<!-- BACURI-COPYRIGHT-BEGIN -->

## Direitos autorais e licenciamento

**Copyright (c) 2026 Bacuri Digital - Iuri Abreu Garcia.**

Todos os direitos reservados sobre o codigo
proprietario de titularidade de seus autores.

O uso comercial do codigo proprietario depende
de autorizacao expressa ou licenciamento.

Consulte [Direitos autorais](COPYRIGHT.md).

Licencas de terceiros e direitos anteriormente
concedidos permanecem respeitados.

**Contratacao e demonstracoes:**
https://bacuridigital.com

<!-- BACURI-COPYRIGHT-END -->
