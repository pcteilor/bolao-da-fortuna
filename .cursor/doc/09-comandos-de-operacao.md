# Comandos de Operacao

## Rodar sincronizacao manualmente

### Pelo admin do WordPress

Abrir:

- `Configuracoes > Bolao da Fortuna`

Usar o botao:

- `Rodar sincronizacao agora`

### Pela API REST

`POST /wp-json/bolao-da-fortuna/v1/sync-draws`

Observacao:

- requer permissao administrativa

### Pelo WP-CLI

No shell do Local:

`wp cron event run bolao_da_fortuna_sync_draws`

## Ver cron jobs agendados

### Via WP-CLI

`wp cron event list`

Para filtrar:

`wp cron event list --fields=hook,next_run_relative,next_run --format=table`

Procure pelo hook:

`bolao_da_fortuna_sync_draws`

## Ver proxima execucao agendada

### Pelo admin

Em `Configuracoes > Bolao da Fortuna` agora aparece:

- hook do cron
- proxima execucao agendada
- ultimo status
- ultimo erro
- quantidade importada

## Ver sucesso ou falha do cron

### Pelo admin

Na mesma tela ha o quadro:

- `Historico das sincronizacoes`

Cada linha mostra:

- origem
- status
- quantidade importada
- inicio
- fim
- mensagem

### Pelo banco

Consultar a tabela:

`wp_bolao_da_fortuna_sync_logs`

### Pela option do WordPress

As ultimas informacoes resumidas ficam em:

- `bolao_da_fortuna_settings[last_sync_status]`
- `bolao_da_fortuna_settings[last_sync_attempt_at]`
- `bolao_da_fortuna_settings[last_sync_success_at]`
- `bolao_da_fortuna_settings[last_sync_error_message]`
- `bolao_da_fortuna_settings[last_sync_imported]`

## Baixar dados da Caixa

Importante:

O plugin so baixa dados se `caixa_api_base_url` estiver configurada em:

- `Configuracoes > Bolao da Fortuna`

Sem isso, a execucao sera registrada como `skipped`.

## Observacao operacional

O tema `bolao-da-fortuna-hub` nao persiste jogos, concursos ou resultados.

Toda regra de negocio e persistencia ficam no plugin `bolao-da-fortuna-core`.

