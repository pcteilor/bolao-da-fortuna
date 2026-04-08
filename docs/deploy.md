# Deploy

## Objetivo

Permitir promoção organizada do ambiente local para produção, com hospedagem prevista na Hostinger.

## WordPress

Em produção, devem subir:

- plugin `bolao-da-fortuna-core`
- tema `bolao-da-fortuna-hub`

Não devem subir:

- WordPress core vindo do ambiente LocalWP
- arquivos locais de configuração

## Frontend

O frontend deve ser empacotado e publicado separadamente do WordPress, com variáveis de ambiente próprias.

## Configurações sensíveis

Devem ser configuradas por ambiente:

- URL do frontend;
- URL interna do WordPress;
- CAIXA API Base URL;
- política de SSL;
- TTL do JWT;
- credenciais de banco e servidor.

## Cron

Em produção, usar cron real do servidor.

Não depender apenas do pseudo-cron do WordPress.

## Passos recomendados

1. Versionar o monorepo no GitHub.
2. Publicar WordPress e ativos customizados no ambiente da Hostinger.
3. Publicar o frontend em ambiente Node compatível.
4. Configurar variáveis de ambiente.
5. Validar autenticação, sincronização e permissões.
