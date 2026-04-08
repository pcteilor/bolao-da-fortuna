# Integracoes e Automacoes

## Integracao com a Caixa

A integracao com a Caixa deve obedecer a uma regra central:

Nunca depender da API em tempo real para a logica critica do sistema.

Fluxo correto:

1. buscar os dados externos
2. normalizar
3. salvar localmente
4. executar a logica em cima do banco local

## Endpoints externos mapeados

- `/api/megasena`
- `/api/megasena/{contest}`
- `/api/home/ultimos-resultados`

## Persistencia obrigatoria da resposta externa

Sempre armazenar:

- dezenas oficiais
- data do concurso
- status de acumulado
- premiacoes
- json bruto de resposta

## Cron job principal

Objetivo:

- sincronizar concursos
- registrar novos resultados
- acionar conferencia automatica

Frequencia desejada:

- execucao diaria
- retry a cada 6 horas em caso de falha

Fluxo esperado:

1. consultar o endpoint principal da Mega-Sena
2. identificar concursos ainda nao persistidos
3. buscar o detalhe de cada concurso novo
4. salvar localmente
5. marcar como processado
6. rodar conferencia dos jogos impactados

## Integridade da sincronizacao

- nao duplicar concursos
- rejeitar payload sem 6 dezenas validas
- registrar erros de integracao
- manter rastreabilidade da ultima execucao

## Autenticacao

Fluxo previsto:

1. `POST /jwt-auth/v1/token`
2. recebimento do token JWT
3. armazenamento seguro no frontend
4. envio do token em `Authorization: Bearer {token}`

Perfis previstos:

- admin
- participante

## Endpoints REST planejados

- `GET /results`
- `POST /strategy`
- `POST /generate-bets`
- `POST /check-results`

Provavel expansao:

- autenticacao e sessao
- pools
- participants
- draws
- admin dashboard

## Observacao para o Cursor

Sempre que for implementar automacao, tratar:

- idempotencia
- logging
- retries
- persistencia de estado
- leitura local antes de recalcular qualquer coisa

