# Storage: CPT vs Tabelas Customizadas

## Resposta curta

Neste momento, o storage critico do sistema esta sendo feito no plugin `bolao-da-fortuna-core` por tabelas customizadas do banco.

Nao esta sendo feito no tema.

Tambem nao esta sendo feito por Custom Post Types neste primeiro desenho.

## Onde isso esta implementado

Plugin:

`public/wp-content/plugins/bolao-da-fortuna-core`

Arquivos principais:

- `src/Infrastructure/Database/Tables.php`
- `src/Infrastructure/Database/Schema.php`
- `src/Infrastructure/Database/SchemaManager.php`

## Tabelas atuais

- `wp_bolao_da_fortuna_pools`
- `wp_bolao_da_fortuna_participants`
- `wp_bolao_da_fortuna_bets`
- `wp_bolao_da_fortuna_draws`
- `wp_bolao_da_fortuna_results`
- `wp_bolao_da_fortuna_sync_logs`

## Por que nao usei CPT agora

Porque os dados principais do sistema tem perfil transacional e auditavel:

- jogos com hash unico
- resultados por interseccao
- logs de sincronizacao
- consultas futuras de rateio e cobertura

Para isso, tabelas customizadas sao mais adequadas do que guardar tudo em:

- `wp_posts`
- `wp_postmeta`

## Quando CPT ainda pode fazer sentido

Se voce quiser uma camada editorial ou administrativa mais amigavel dentro do wp-admin, podemos depois adicionar CPT para:

- pools
- draws

Mas mantendo a fonte de verdade financeira e matematica nas tabelas customizadas.

## Como verificar hoje

### Pelo banco

Rodar:

`SHOW TABLES LIKE 'wp_bolao_da_fortuna_%';`

### Pela API

Abrir:

`/wp-json/bolao-da-fortuna/v1/health`

### Pelo codigo

Inspecionar o plugin e procurar por:

- `Schema`
- `Tables`
- `DrawRepository`
- `BetRepository`

