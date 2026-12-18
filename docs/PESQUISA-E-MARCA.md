# Pesquisa e referência visual

Pesquisa realizada em 08/10/2026 para o sistema de controle do Hostel Barra 163.

## Estabelecimento identificado

O anúncio consultado identifica **Hostel Barra 163**, na **Rua Barão de Itapoan, 163, Barra, Salvador/BA**. O anúncio e a fotografia orientaram o nome, endereço inicial e referência visual. Os dados operacionais — número de dormitórios, camas, suítes, horários, contatos e tarifas — precisam ser informados pelo responsável pelo hostel.

- [Anúncio no Booking.com](https://www.booking.com/hotel/br/hostel-barra-163-salvador.pt-br.html)
- [Página do estabelecimento no Tripadvisor](https://www.tripadvisor.ie/Hotel_Review-g303272-d34154793-Reviews-Hostel_Barra_163-Salvador_State_of_Bahia.html)
- [Fotografia de referência da fachada](https://cf.bstatic.com/xdata/images/hotel/max1024x768/770638950.jpg?k=e5cddb7157286af8e45a36f5bedb6644664b12441a0b26303dccda3c8a78a604&o=)

Não foram adotados números de quartos/capacidade publicados por agregadores, pois não havia confirmação suficiente para construir o inventário real.

## Marca

Na fotografia, a fachada é amarela e a placa exibe **HOSTEL BARRA 163** em letras brancas sobre preto.

O pacote inclui uma **reprodução tipográfica vetorial dessa identificação**, e não um arquivo oficial obtido do estabelecimento. A tipografia foi convertida em caminhos nos SVGs, evitando dependência de fonte instalada no computador do usuário.

| Arquivo | Uso |
| --- | --- |
| `brand-dark.svg` | Marca vetorial escura, sobre fundo claro |
| `brand-light.svg` | Marca vetorial clara, sobre fundo escuro |
| `icon.svg` | Identificação “163” para a aba do navegador |
| `favicon-32.png` | Favicon PNG |
| `apple-touch-icon.png` | Ícone para dispositivos Apple |
| `icon-512.png` | Ícone PNG maior |
| `og-barra163.png` | Compartilhamento, 1200 × 630 px, com a identificação completa |
| `og-barra163.svg` | Original vetorial do cartão de compartilhamento |
| `fachada.jpg` | Fotografia de referência, utilizada na tela de entrada |

As duas marcas vetoriais mantêm o texto completo. O ícone usa apenas “163” para continuar legível em tamanho pequeno. O OG tem margens amplas, sem cortar a identificação.

Para substituir pela marca oficial, use os mesmos nomes e preserve formato, transparência e proporção apropriados. Na opção de instalação com `bin/publicar.php`, atualize também os recursos estáticos copiados para a raiz pública.

## Funções utilizadas como referência de mercado

A página oficial de software para hostels da Cloudbeds reúne reservas, gestão de camas/quartos, hóspedes, housekeeping, pagamentos, comunicação, canais de venda e relatórios. Esse conjunto orientou as prioridades do primeiro pacote. A página descreve funcionalidades de um fornecedor; não foi usada como prova de ranking estatístico das funções mais utilizadas.

- [Cloudbeds — software de gestão de hostels](https://www.cloudbeds.com/hostels/)
- [Cloudbeds — página em português](https://www.cloudbeds.com/pt-br/hostels/)

As regras do pacote e o modelo de banco são escolhas de implementação próprias, adaptadas à operação de hostel e à hospedagem solicitada.

## Hospedagem e documentação técnica

A Softhost descreve hospedagem Linux com cPanel, PHP, bancos de dados, phpMyAdmin, SSL e tarefas cron. Sua base de conhecimento orienta a seleção da versão PHP pelo Gerenciador de MultiPHP. A existência de recursos no catálogo não confirma quais versões e limites estão habilitados na conta do usuário; confirme no próprio cPanel.

- [Softhost — hospedagem Linux](https://softhost.com.br/responsive/hospedagem-linux.html)
- [Softhost — mudar a versão do PHP](https://softhost.com.br/sistema/index.php/knowledgebase/6/Mudar-a-versao-do-PHP.html)
- [PHP — versões com suporte](https://www.php.net/supported-versions.php)
- [jQuery — documentação de AJAX](https://api.jquery.com/jQuery.ajax/)
- [MySQL — leituras com bloqueio no InnoDB](https://dev.mysql.com/doc/refman/8.0/en/innodb-locking-reads.html)

## Dependências

O único código de interface de terceiros incluído é jQuery 3.7.1, distribuído sob licença MIT, com o cabeçalho original preservado. O lettering dos SVGs foi construído com a fonte DejaVu Sans Bold, convertida em caminhos; nenhum arquivo de fonte foi incorporado. A origem da fotografia está documentada acima.

O frontend não usa imagens, fontes, bibliotecas ou ícones carregados de CDN. WhatsApp abre apenas quando a recepção escolhe essa ação.
