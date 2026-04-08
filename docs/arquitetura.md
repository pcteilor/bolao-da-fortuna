# Arquitetura

## Monorepo

O repositório mantém frontend, plugin, tema e documentação no mesmo lugar.

## Árvore principal

- `frontend/`
- `public/wp-content/plugins/bolao-da-fortuna-core/`
- `public/wp-content/themes/bolao-da-fortuna-hub/`
- `docs/`
- `.cursor/doc/`

## Backend

O plugin `bolao-da-fortuna-core` concentra:

- tabelas customizadas;
- endpoints REST;
- cron e sincronização de concursos;
- autenticação JWT;
- validações de permissão;
- logs de sincronização.

## Frontend

O frontend usa:

- App Router;
- rotas internas `/api/*` como proxy;
- cookie HTTP-only para sessão;
- chamadas same-origin entre browser e Next.js;
- chamadas server-to-server entre Next.js e WordPress.

## Tema

O tema `bolao-da-fortuna-hub` não concentra regra crítica.

Ele existe para:

- branding do projeto no WordPress;
- apoio visual/admin;
- organização institucional do site.

## Documentação

### `docs/`

Documentação para pessoas, onboarding e manutenção do projeto.

### `.cursor/doc/`

Documentação operacional para agentes e continuidade de contexto no Cursor.
