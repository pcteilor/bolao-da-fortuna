# Operacao Local e WP-CLI

## Objetivo

Registrar como o ambiente Local foi operado para que o Cursor consiga repetir tarefas administrativas com menos tentativa e erro.

## Site Local mapeado

- nome no Local: `bolao-lira-backend`
- id interno do site: `QKPBpRSMR`
- caminho web: `C:\Users\paulo\Local Sites\bolao-lira-backend\app\public`

## Observacao importante

Rodar PHP puro apontando apenas para `wp-load.php` nao foi o fluxo mais confiavel neste ambiente.

O caminho que funcionou melhor foi reproduzir o shell do Local com:

- `PHPRC`
- `MYSQL_HOME`
- `WP_CLI_CONFIG_PATH`
- PATH com PHP, MySQL, WP-CLI e Composer do Local

## Binarios confirmados

- PHP: `C:\Users\paulo\AppData\Roaming\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe`
- WP-CLI wrapper: `C:\Users\paulo\AppData\Local\Programs\Local\resources\extraResources\bin\wp-cli\win32\wp.bat`
- MySQL: `C:\Users\paulo\AppData\Roaming\Local\lightning-services\mysql-8.0.35+4\bin\win64\bin`

## Comandos que funcionaram

### Verificar WP-CLI

Executado com as variaveis do Local carregadas:

`wp --info`

### Ativar plugin

`wp plugin activate bolao-da-fortuna-core`

### Ativar tema

`wp theme activate bolao-da-fortuna-hub`

## Validacoes feitas

- lint do frontend passou
- lint PHP do plugin e do tema passou
- plugin foi ativado com sucesso
- tema foi ativado com sucesso
- endpoint `https://bolao-lira-backend.local/wp-json/bolao-da-fortuna/v1/health` respondeu corretamente
- tabelas customizadas foram confirmadas diretamente no MySQL local

## Aviso observado

Durante comandos de WP-CLI apareceu warning de `php_imagick.dll` ausente no ambiente Local.

Estado atual:

- warning nao bloqueou ativacao
- warning nao bloqueou a API customizada
- vale revisar depois, mas nao e um impedimento imediato para seguir com backend e frontend

