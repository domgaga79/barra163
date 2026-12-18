# Instalação do Barra 163 na Softhost

Versão 1.1.0: botão **Sair** visível, publicação sem `/public` na URL e layout compacto.

Este pacote ainda precisa ser instalado na sua conta de hospedagem. Não há alteração automática no servidor.

## Se você já instalou a primeira versão

Esta atualização não altera o esquema do banco. Preserve `config/config.php`, o banco e a pasta `storage`. Não execute o instalador novamente.

Envie o pacote atualizado `barra163-softhost-v1.zip` para `/home/bacuridi`. Antes de substituir o código, faça um backup:

```bash
cd /home/bacuridi/barra163
php bin/backup.php
cd /home/bacuridi
backup_barra="/home/bacuridi/barra163-backup-$(date +%Y%m%d-%H%M%S)"
mkdir -m 700 "$backup_barra"
tar -czf "$backup_barra/codigo-anterior.tar.gz" barra163
unzip -o barra163-softhost-v1.zip
```

Se a raiz do subdomínio já aponta para `/home/bacuridi/barra163/public`, a atualização termina aqui. Essa pasta física não precisa aparecer na URL: acesse **https://barra163.bacuridigital.com/**.

Se você usou `bin/publicar.php` para preparar outra raiz, atualize também essa raiz. Exemplo, somente se esse for o caminho real mostrado no cPanel:

```bash
cd /home/bacuridi/barra163
php bin/publicar.php /home/bacuridi/public_html/barra163 --atualizar
```

O comando confere se as entradas existentes pertencem a este projeto, faz um backup dos arquivos públicos em `storage/backups/publicacao_*` e atualiza os recursos. Ele recusa outra aplicação ou uma raiz não reconhecida. Não use `--atualizar` numa pasta que recebeu o projeto completo; nesse caso, configure a raiz do domínio pela opção A abaixo ou prepare uma pasta pública nova pela opção B.

Mantenha `'app_url' => 'https://barra163.bacuridigital.com'` em `config/config.php`, sem `/public`. Atualize a página aberta no navegador para carregar a nova interface. Os dados existentes continuam no mesmo banco.

## 1. Preparar o subdomínio e o PHP

No cPanel, prepare `barra163.bacuridigital.com`, com certificado SSL. Em **Gerenciador de MultiPHP**, selecione para esse domínio uma versão PHP 8.x com suporte, como 8.3 ou 8.4, se disponível no plano.

O código utiliza sintaxe compatível com PHP 7.4, para facilitar a continuidade dos seus sistemas existentes. A validação deste pacote foi feita com PHP 8.3. O PHP 7.4 não é a escolha recomendada para uma instalação nova em produção.

Extensões necessárias: `pdo_mysql`, `mbstring`, `session` e `json`. Não é necessário Node.js, npm ou Composer no servidor. O jQuery já acompanha o pacote e não depende de CDN.

## 2. Enviar a pasta privada

Envie `barra163-softhost-v1.zip` para `/home/bacuridi`, fora da raiz pública. No Terminal do cPanel:

```bash
cd /home/bacuridi
unzip barra163-softhost-v1.zip
```

A pasta principal será `/home/bacuridi/barra163`. Se o nome de usuário da hospedagem for diferente, ajuste todos os caminhos. Não coloque a pasta inteira na raiz do subdomínio.

## 3. Criar o MySQL

Em **Bancos de Dados MySQL / Assistente MySQL**:

1. Crie um banco exclusivo, por exemplo `bacuridi_barra163`.
2. Crie um usuário com senha forte.
3. Vincule esse usuário ao banco com as permissões necessárias à instalação e operação. O instalador precisa criar tabelas; o painel utiliza SELECT, INSERT, UPDATE e DELETE.
4. Anote os nomes completos: o cPanel costuma acrescentar o prefixo do usuário da conta.

Não importe o SQL manualmente nesta etapa. O instalador cria o esquema e o primeiro administrador juntos. Ele recusa bancos com tabelas `b163_` existentes, sem apagar ou sobrescrever dados.

## 4. Preencher a configuração

```bash
cd /home/bacuridi/barra163
cp config/config.example.php config/config.php
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

O último comando gera a chave de instalação. No Gerenciador de Arquivos ou editor do Terminal, preencha `config/config.php`:

```php
<?php
return [
    'app_url' => 'https://barra163.bacuridigital.com',
    'timezone' => 'America/Bahia',
    'debug' => false,
    'session_minutes' => 120,
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'SEU_BANCO_COMPLETO',
        'username' => 'SEU_USUARIO_MYSQL_COMPLETO',
        'password' => 'SUA_SENHA_MYSQL',
    ],
    'install_key' => 'COLE_A_CHAVE_ALEATORIA_GERADA',
];
```

O arquivo é privado. Não envie sua senha por mensagens ou imagens. Se uma senha contiver apóstrofo ou barra invertida, escape o caractere corretamente em PHP.

```bash
chmod 600 config/config.php
chmod 700 storage storage/logs storage/backups
```

O PHP precisa conseguir escrever em `storage`. Não use permissão 777. Se a conta exigir outra permissão por causa do modelo de execução PHP, confirme com o suporte da hospedagem.

## 5. Escolher a raiz pública

### Opção A — raiz pública diretamente na pasta `public`

Se o cPanel permitir, defina a raiz do subdomínio como:

```text
/home/bacuridi/barra163/public
```

O endereço no navegador continua sendo **https://barra163.bacuridigital.com/**. `public` é o nome de uma pasta no servidor, não uma parte obrigatória da URL. Nunca inclua `/public` em `app_url`.

Essa é a estrutura mais simples. `app`, `config`, `database`, `bin` e `storage` ficam fora do domínio.

### Opção B — cPanel exige raiz dentro de `public_html`

Se a raiz do subdomínio for, por exemplo, `/home/bacuridi/public_html/barra163`, use:

```bash
cd /home/bacuridi/barra163
php bin/publicar.php /home/bacuridi/public_html/barra163
```

Use o **caminho real mostrado no cPanel**, mesmo se ele for diferente do exemplo. O comando cria apenas os recursos públicos e pequenas entradas PHP que apontam para o projeto privado. Na primeira publicação ele recusa sobrescrever entradas existentes. Para uma raiz criada anteriormente pelo mesmo projeto, a opção `--atualizar` faz backup antes de atualizar. Uma pequena entrada de compatibilidade faz `/public/` e `/public/index.php` voltarem para a raiz, sem expor arquivos privados.

Se a pasta já tiver site ou sistema, preserve um backup e use uma raiz nova. Não mescle este pacote com `agenda-app`, `condominaria` ou outros projetos.

## 6. Criar seu acesso

Abra:

**https://barra163.bacuridigital.com/install.php**

Informe a chave de instalação, seu nome, e-mail de acesso e uma senha inicial com pelo menos 12 caracteres. A instalação cria o banco sem incluir quartos ou hóspedes fictícios. Depois de instalada, a tela de instalação fica bloqueada.

Alternativa pelo Terminal:

```bash
cd /home/bacuridi/barra163
php bin/install.php
```

Os campos serão pedidos no Terminal. A senha não deve ser passada como argumento na linha de comando. Se o `php` do Terminal tiver versão/extensões diferentes do domínio, use o executável correspondente informado pela Softhost.

## 7. Primeiro uso

1. Entre em `https://barra163.bacuridigital.com/`.
2. Em **Configurações → Dados do hostel**, confirme endereço, WhatsApp e horários reais.
3. Em **Acomodações**, cadastre dormitórios, camas e quartos privativos reais.
4. Em **Equipe**, crie os acessos de recepção e limpeza.
5. Cadastre um hóspede de conferência e faça uma reserva de teste em uma acomodação destinada ao teste.
6. Confira cadastro, conta, pagamento, check-in, checkout e fila de limpeza antes de começar a operação.

## Usar a saída e o layout compacto

- **Sair** fica no topo, inclusive no celular. O menu lateral também contém **Sair do sistema**. Em **Minha conta**, a saída continua disponível.
- A saída encerra a sessão no servidor, limpa os dados exibidos e volta para o login sem recarregar o documento. Para acessar dados novamente, é necessário entrar.
- No computador, o painel usa a altura disponível. Listas de entradas e próximas chegadas rolam internamente quando há muitos registros.
- No celular, o painel prioriza indicadores e entradas/saídas. **Mais da operação** abre próximas chegadas, previsão de ocupação e pendências; **Recolher detalhes** reduz novamente a tela.
- Em celulares menores, tabelas, formulários longos e detalhes expandidos, há rolagem dentro da área de conteúdo para manter todas as informações acessíveis. Nenhum registro é descartado para caber na tela.

## 8. Ícone e OG com endereço completo

| Recurso | Caminho de produção preparado |
| --- | --- |
| Sistema / `og:url` | `https://barra163.bacuridigital.com/` |
| Marca vetorial escura | `https://barra163.bacuridigital.com/assets/brand-dark.svg` |
| Ícone SVG | `https://barra163.bacuridigital.com/assets/icon.svg` |
| Favicon PNG | `https://barra163.bacuridigital.com/assets/favicon-32.png` |
| Ícone Apple | `https://barra163.bacuridigital.com/assets/apple-touch-icon.png` |
| Imagem OG | `https://barra163.bacuridigital.com/assets/og-barra163.png` |

O OG tem 1200 × 630 px e a marca completa fica dentro de uma área segura, com margem ampla. A página inicial e o OG não exigem login; os dados da operação exigem. Metadados privados não são colocados na imagem de compartilhamento.

As tags são geradas a partir de `app_url`. Se mudar o domínio ou instalar numa subpasta, altere esse campo para o endereço completo sem barra final. O compartilhamento pode manter uma imagem antiga por causa do cache do aplicativo; após trocar o OG, use nome de arquivo/versionamento novo e atualize as tags.

## 9. Backup e recuperação

Backup manual:

```bash
cd /home/bacuridi/barra163
php bin/backup.php
```

O arquivo SQL fica em `storage/backups`, fora da web. Para automatizar diariamente, configure em **Tarefas Cron** do cPanel, usando o executável PHP correto e os caminhos reais:

```cron
15 3 * * * /CAMINHO/DO/PHP /home/bacuridi/barra163/bin/backup.php >> /home/bacuridi/barra163/storage/logs/backup-cron.log 2>&1
```

O comando de backup gera um arquivo novo a cada execução. Não há exclusão automática de versões antigas. Baixe cópias para um local seguro fora da hospedagem e acompanhe o espaço ocupado.

Para restaurar, crie um **banco novo e vazio**, importe o SQL pelo phpMyAdmin e aponte uma configuração de teste para ele. O arquivo não contém `DROP TABLE`; não foi projetado para sobrescrever um banco em uso. Confira os dados antes de trocar a configuração da operação.

Recuperação do acesso administrativo pelo Terminal:

```bash
cd /home/bacuridi/barra163
php bin/reset-password.php
```

Ele pede o e-mail e cria uma senha provisória, encerrando as outras sessões da conta. A pessoa deverá trocá-la ao entrar.

## 10. Diagnóstico rápido

| Sintoma | Conferência |
| --- | --- |
| “Configuração ausente” | O arquivo `config/config.php` está na pasta privada correta? |
| Referência de erro ao entrar | Confira `storage/logs/app.log`; valide usuário, senha, banco e extensões PHP |
| Falha na sessão | Confira permissão de escrita em `storage`; o sistema cria `storage/sessions` |
| Erro 403 em todos os arquivos | A raiz aponta para `public` ou para a pasta preparada por `publicar.php`? O `.htaccess` público foi enviado? |
| URL mostra `/public` | Corrija a raiz do subdomínio pela seção 5 e mantenha `app_url` sem `/public` |
| Interface ainda antiga | Recarregue a página; se a raiz foi preparada com `publicar.php`, execute a atualização dos recursos públicos |
| Ícone/OG não abre | Abra o URL do recurso diretamente; valide `app_url` e o envio de `assets` |
| Sessão não permanece | Use HTTPS e o domínio exatamente igual ao configurado em `app_url` |
| Reserva recusada | Confira conflito de datas, bloqueio, status da estadia anterior ou edição de outro operador |
| Checkout recusado | Confira saldo e eventual crédito/devolução antes de encerrar |
| Instalador recusa tabelas | O banco já tem uma instalação ou ficou parcialmente preparado; preserve os dados e use um banco novo para tentar novamente |

## Demonstração separada

Para uma demonstração, use um banco **diferente**, com nome terminado em `_demo`, instale nele e execute `php bin/demo.php`. O script recusa bancos de operação e sistemas que já têm hóspedes/quartos. Todos os nomes, quantidades e valores da demonstração são fictícios.

Referência técnica da raiz do domínio: [Mapeamento de URLs no Apache](https://httpd.apache.org/docs/2.4/urlmapping.html).
