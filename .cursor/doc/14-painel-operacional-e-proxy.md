# Painel operacional e proxy de autenticação

## Objetivo desta entrega

Esta etapa fecha a primeira versão operacional do painel autenticado na branch `codex/painel-operacional`, alinhada ao fluxo:

- `main`: produção
- `development`: integração estável
- `codex/*`: desenvolvimento assistido

## O que foi implementado

### 1. Proteção de rotas no Next.js

- O frontend agora usa `src/proxy.ts` para proteger:
  - `/painel`
  - `/painel/*`
  - `/login`
- Se não houver cookie `bolao_da_fortuna_session`, o acesso ao painel redireciona para `/login`.
- Se houver sessão, `/login` redireciona para `/painel`.

### 2. Fluxo de login com redirecionamento

- A tela de login passou a respeitar o parâmetro `next`.
- Após autenticação bem-sucedida, o usuário volta para o destino pretendido.
- O login continua usando cookie HTTP-only e rotas same-origin em `/api/auth/*`.

### 3. Expansão da API do plugin WordPress

Foram adicionados endpoints por bolão:

- `POST /pools/{id}/strategy`
- `GET /pools/{id}/bets`
- `POST /pools/{id}/bets/generate`
- `GET /pools/{id}/results`
- `POST /pools/{id}/results/check`

O endpoint `GET /results` também passou a devolver contexto de sincronização:

- status
- último sucesso
- último erro
- quantidade importada

### 4. Repositórios ampliados

- `BetRepository`
  - listagem de jogos por bolão e concurso
- `ResultRepository`
  - listagem de resultados por bolão com join em jogos e concursos
- `ParticipantRepository`
  - resumo de cotas, participantes e managers

### 5. Novo painel operacional

`frontend/src/app/painel/page.tsx` agora organiza o trabalho em quatro blocos:

- visão geral do bolão
- estratégia e geração de jogos
- concursos sincronizados e resultados
- participantes e cotas

### 6. Novas rotas internas do Next

Foram criadas rotas proxy para:

- `/api/results`
- `/api/draws/sync`
- `/api/pools/[id]/strategy`
- `/api/pools/[id]/bets`
- `/api/pools/[id]/bets/generate`
- `/api/pools/[id]/results`
- `/api/pools/[id]/results/check`

## Validação feita

- `npm run lint`: ok
- `npm run build`: ok
- `php -l` nos arquivos PHP alterados: ok

## Observações

- A convenção `middleware.ts` foi substituída por `proxy.ts` por causa do Next 16.
- O painel ainda não implementa remoção de participantes.
- A persistência de jogos ainda respeita a unicidade global por `numbers_hash`, então jogos idênticos não entram duas vezes no banco.

## Próximos passos recomendados

- adicionar remoção de participante e edição inline de cotas
- criar visão financeira de premiação por participante
- ligar essa branch a um PR contra `development` quando a validação manual terminar
