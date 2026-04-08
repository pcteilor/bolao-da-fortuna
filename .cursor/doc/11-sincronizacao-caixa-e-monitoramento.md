# Sincronizacao CAIXA e Monitoramento

## Estado validado em 2026-04-08

- Dominio local: `https://bolaodafortuna.local`
- API da CAIXA configurada no plugin.
- A sincronizacao manual via cron foi executada com sucesso.
- O concurso `2993` foi importado para `wp_bolao_da_fortuna_draws`.

## Ajuste de SSL no ambiente local

- O endpoint da CAIXA respondeu com erro SSL no LocalWP.
- O plugin agora possui a configuracao `caixa_verify_ssl`.
- Em ambiente local, pode ficar `0`.
- Em producao, deve ser `1`.

## Modos de sincronizacao suportados

- `smart`
- `daily`
- `twice_daily`
- `every_six_hours`
- `manual`

## Regra do modo inteligente

- Busca o payload mais recente da CAIXA.
- Le `dataProximoConcurso`.
- Assume o horario oficial padrao da Mega-Sena como 21:00.
- Agenda a sincronizacao para `dataProximoConcurso + offset`.
- O offset e configuravel em `smart_sync_offset_minutes`.
- Valor recomendado atual: `90`.

## Onde ver o status

### WordPress

- Menu principal `Bolao da Fortuna`
- Widget no painel principal do WordPress

### Banco

- Tabela `wp_bolao_da_fortuna_sync_logs`
- Tabela `wp_bolao_da_fortuna_draws`

## Comandos uteis no LocalWP

### Rodar sincronizacao

```powershell
wp cron event run bolao_da_fortuna_sync_draws
```

### Listar eventos de cron

```powershell
wp cron event list
```

### Ver ultimos logs

```sql
SELECT id, trigger_source, status, imported_count, started_at, completed_at, message
FROM wp_bolao_da_fortuna_sync_logs
ORDER BY id DESC
LIMIT 10;
```

### Ver ultimos concursos importados

```sql
SELECT contest_number, draw_date, accumulated
FROM wp_bolao_da_fortuna_draws
ORDER BY contest_number DESC
LIMIT 10;
```

## Leitura operacional dos logs

- `success`: sincronizacao concluida e dados persistidos.
- `error`: falha de rede, SSL, parsing ou persistencia.
- `skipped`: configuracao obrigatoria ausente.

## Replicacao em producao

- Configurar a mesma `CAIXA API Base URL`.
- Manter `caixa_verify_ssl=1`.
- Configurar cron real do servidor na Hostinger ou job equivalente.
- Nao depender apenas do pseudo-cron do WordPress em producao.
