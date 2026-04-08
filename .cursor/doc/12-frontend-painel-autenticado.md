# Frontend Painel Autenticado

## Objetivo

Criar a primeira camada operacional do frontend Next.js conectada ao WordPress headless com JWT.

## Estado atual

- Rota de login: `/login`
- Rota de painel: `/painel`
- Sessao armazenada no browser com:
  - `bolao_da_fortuna_token`
  - `bolao_da_fortuna_user`

## Fluxo implementado

1. Usuario faz login com email ou username + senha do WordPress.
2. Frontend chama `POST /wp-json/bolao-da-fortuna/v1/auth/login`.
3. Frontend valida a sessao com `GET /auth/me`.
4. Token e usuario sao salvos no `localStorage`.
5. Usuario e redirecionado para `/painel`.

## Painel atual

### Para qualquer usuario autenticado

- Lista os boloes visiveis para o usuario.
- Carrega o detalhe do bolao selecionado.
- Mostra participantes do bolao.
- Permite logout.

### Para usuarios com gestao global

- Exibe formulario para criar bolao.
- Pode buscar usuarios do WordPress.
- Pode adicionar participante ao bolao com:
  - papel `participant`
  - papel `manager`
  - quantidade de cotas

### Para managers de um bolao especifico

- Se o usuario nao for gestor global mas for `manager` naquele bolao, ele tambem pode gerenciar os participantes desse bolao.

## Arquivos principais

- `frontend/src/app/login/page.tsx`
- `frontend/src/app/painel/page.tsx`
- `frontend/src/app/painel/page.module.css`
- `frontend/src/lib/auth.ts`
- `frontend/src/lib/session.ts`
- `frontend/src/lib/pools.ts`

## Endpoints consumidos pelo frontend

- `POST /auth/login`
- `GET /auth/me`
- `GET /pools`
- `GET /pools/{id}`
- `GET /users/search`
- `GET /pools/{id}/participants`
- `POST /pools`
- `POST /pools/{id}/participants`

## Observacoes importantes

- O backend continua sendo a autoridade final de permissao.
- O frontend apenas melhora a experiencia e espelha as permissoes retornadas.
- O JWT ainda esta em `localStorage`.
- O proximo endurecimento recomendado e migrar para cookie HTTP-only.

## Validacoes realizadas

- `npm run lint` no frontend
- lint PHP no plugin
- validacao das rotas REST no WordPress via WP-CLI
- endpoints novos presentes:
  - `/bolao-da-fortuna/v1/users/search`
  - `/bolao-da-fortuna/v1/pools/(?P<id>\d+)/participants`
