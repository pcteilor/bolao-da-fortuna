# Cookie HTTP-only e Proxy Next

## Motivo da mudanca

Nos testes no navegador, o login falhou com erro de `fetch` ao tentar chamar diretamente:

- `https://bolaodafortuna.local/wp-json/bolao-da-fortuna/v1/auth/login`

O frontend estava em:

- `http://localhost:3001`

Esse desenho gerava risco operacional no ambiente local por envolver:

- navegacao cross-origin
- SSL local do WordPress
- CORS no browser

Mesmo com o backend preparado para CORS, o browser ainda podia falhar antes de concluir a chamada.

## Solucao implementada

O navegador nao chama mais o WordPress diretamente.

Agora o fluxo e:

1. Browser chama rota interna do Next.js em `localhost:3001`
2. Next.js chama o WordPress no servidor
3. Next.js grava o JWT em cookie HTTP-only
4. Browser navega usando apenas rotas same-origin do Next

## Rotas internas criadas no Next

- `POST /api/auth/login`
- `GET /api/auth/me`
- `POST /api/auth/logout`
- `GET /api/pools`
- `POST /api/pools`
- `GET /api/pools/{id}`
- `POST /api/pools/{id}`
- `GET /api/pools/{id}/participants`
- `POST /api/pools/{id}/participants`
- `GET /api/users/search`

## Cookie de sessao

- Nome: `bolao_da_fortuna_session`
- Tipo: HTTP-only
- `sameSite=lax`
- `secure=true` apenas em producao
- `path=/`

## Impacto no frontend

- `localStorage` nao e mais usado para guardar token.
- O painel consulta a sessao por `GET /api/auth/me`.
- O logout remove o cookie no proprio Next.

## Impacto esperado nos testes do navegador

### Antes

- O request de login aparecia como `fetch` quebrado.
- Nao havia token em `localStorage`.
- Nao havia cookie de sessao do sistema.

### Agora

- O request de login deve ir para `/api/auth/login` no `localhost:3001`.
- A resposta bem-sucedida deve criar o cookie `bolao_da_fortuna_session`.
- O painel deve carregar via rotas `/api/...` same-origin.

## Observacao para ambiente local

Se o Node do Next tiver dificuldade para acessar o SSL local do WordPress, usar:

- `WORDPRESS_INTERNAL_URL=http://bolaodafortuna.local`

ou manter:

- `WORDPRESS_INTERNAL_URL=https://bolaodafortuna.local`

conforme o ambiente local responder melhor.

No estado atual do projeto, o helper do Next tambem relaxa a validacao TLS apenas em desenvolvimento quando o host termina com `.local`. Isso resolve o erro `DEPTH_ZERO_SELF_SIGNED_CERT` do LocalWP sem afetar producao.

## Validacoes realizadas

- `npm run lint`
- `npm run build`
- build confirmou as rotas dinamicas do App Router:
  - `/api/auth/login`
  - `/api/auth/logout`
  - `/api/auth/me`
  - `/api/pools`
  - `/api/pools/[id]`
  - `/api/pools/[id]/participants`
  - `/api/users/search`

## Observacao sobre o ambiente de desenvolvimento

- O `next dev` com Turbopack apresentou erro de `React Client Manifest` neste workspace.
- O script `dev` foi alterado para `next dev --webpack`.
- Depois dessa mudanca, e necessario reiniciar o servidor de desenvolvimento para o ajuste entrar em vigor.
