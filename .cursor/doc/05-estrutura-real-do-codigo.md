# Estrutura Real do Codigo

## Workspace principal

`C:\Users\paulo\Local Sites\bolao-lira-backend\app`

## Backend WordPress customizado

Plugin criado em:

`public/wp-content/plugins/bolao-da-fortuna-core`

### Responsabilidades atuais do plugin

- criar tabelas customizadas na ativacao
- registrar role de participante
- expor rotas REST iniciais
- registrar configuracoes do projeto no admin
- agendar cron recorrente
- manter servicos separados para estrategia, geracao e conferencia

### Rotas REST atuais

- `GET /wp-json/bolao-da-fortuna/v1/health`
- `GET /wp-json/bolao-da-fortuna/v1/results`
- `POST /wp-json/bolao-da-fortuna/v1/strategy`
- `POST /wp-json/bolao-da-fortuna/v1/generate-bets`
- `POST /wp-json/bolao-da-fortuna/v1/check-results`

## Tema WordPress

Tema criado em:

`public/wp-content/themes/bolao-da-fortuna-hub`

### Papel do tema

- dar uma base visual propria ao site WordPress
- servir como shell institucional e operacional
- coexistir com a abordagem headless sem acoplar regra de negocio no tema

## Frontend Next.js

Projeto em:

`frontend`

### Ajustes aplicados

- remocao do boilerplate do create-next-app
- criacao de uma landing operacional do projeto
- criacao de `src/lib/site-config.ts`
- criacao de `.env.example`

## Observacao importante

O plugin e o tema sao o caminho principal para replicar customizacoes em producao. Evitar editar o core do WordPress ou fazer ajuste manual irrepetivel.

