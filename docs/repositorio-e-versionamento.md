# Repositório e Versionamento

## Estratégia atual

Usar um monorepo.

## Motivos

- menor atrito no início do projeto;
- evolução conjunta de backend e frontend;
- mudanças de contrato de API ficam no mesmo histórico;
- documentação única;
- deploy e revisão mais simples.

## O que será versionado

- `frontend/`
- `public/wp-content/plugins/bolao-da-fortuna-core/`
- `public/wp-content/themes/bolao-da-fortuna-hub/`
- `docs/`
- `.cursor/doc/`
- arquivos de configuração do repositório

## O que não será versionado

- WordPress core
- arquivos de ambiente do LocalWP
- banco de dados
- `wp-config.php`
- uploads
- caches
- backups
- builds do Next.js

## Convenção de documentação

### Fonte humana

`docs/`

### Fonte operacional para agente

`.cursor/doc/`

## Evolução futura possível

Se o projeto crescer e os ciclos de deploy se separarem, podemos extrair:

- `bolao-da-fortuna-frontend`
- `bolao-da-fortuna-wordpress`

Até lá, o monorepo é a escolha mais eficiente.
