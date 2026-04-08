# Bolão da Fortuna

Monorepo do projeto Bolão da Fortuna, com backend WordPress headless, frontend Next.js e documentação centralizada.

## Estrutura

- `frontend/`: aplicação Next.js da área autenticada e do painel headless.
- `public/wp-content/plugins/bolao-da-fortuna-core/`: plugin principal com regras de negócio, API REST, cron, JWT e persistência.
- `public/wp-content/themes/bolao-da-fortuna-hub/`: tema WordPress de apoio institucional e administrativo.
- `docs/`: documentação voltada para pessoas, versionada com o código.
- `.cursor/doc/`: documentação operacional e de contexto para agentes no Cursor.

## Estratégia de repositório

Este projeto começa como `1 monorepo`.

Isso foi escolhido porque:

- frontend e backend ainda estão evoluindo juntos;
- os contratos de API mudam em paralelo com a interface;
- a autenticação, o cron e a documentação precisam andar sincronizados;
- o custo operacional é menor do que separar tudo cedo demais.

No futuro, se houver necessidade real, podemos separar frontend e WordPress em repositórios distintos.

## O que entra no Git

Entram no versionamento apenas os ativos do produto:

- código do frontend;
- plugin customizado;
- tema customizado;
- documentação;
- arquivos de configuração do repositório.

Não entram:

- WordPress core;
- `wp-config.php`;
- uploads, caches e backups;
- artefatos do Next.js;
- arquivos locais do editor ou do sistema operacional.

## Como rodar localmente

### Frontend

1. `cd frontend`
2. `npm install`
3. `npm run dev`

Observação:

- o script `dev` usa `next dev --webpack` para evitar um problema do Turbopack observado neste workspace.

### WordPress

O WordPress roda no LocalWP, usando:

- pasta web: `public/`
- banco local: `localhost:10059`
- database: `local`

## Documentação

Comece por:

- [Visão Geral](C:\Users\paulo\Local%20Sites\bolao-lira-backend\app\docs\visao-geral.md)
- [Arquitetura](C:\Users\paulo\Local%20Sites\bolao-lira-backend\app\docs\arquitetura.md)
- [Repositório e Versionamento](C:\Users\paulo\Local%20Sites\bolao-lira-backend\app\docs\repositorio-e-versionamento.md)
- [Deploy](C:\Users\paulo\Local%20Sites\bolao-lira-backend\app\docs\deploy.md)
