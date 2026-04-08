# Deploy e Producao na Hostinger

## Objetivo

Preparar o projeto para sair do ambiente Local e ir para producao com repetibilidade.

## Regra operacional

Tudo que for customizado deve estar em um destes lugares:

- plugin customizado
- tema customizado
- frontend Next.js
- arquivos de ambiente
- documentacao do workspace

Isso evita depender de ajuste manual invisivel no servidor.

## O que precisa ser versionado

- `frontend/`
- `public/wp-content/plugins/bolao-da-fortuna-core/`
- `public/wp-content/themes/bolao-da-fortuna-hub/`
- `.cursor/doc/`
- `README.md`
- `.gitignore`

## O que nao deve ser tratado como codigo de deploy

- `public/wp-admin/`
- `public/wp-includes/`
- `public/wp-content/uploads/`
- `frontend/node_modules/`
- `frontend/.next/`

## Estrategia recomendada para producao

### WordPress

No ambiente de producao, instalar WordPress limpo e subir apenas:

- plugin `bolao-da-fortuna-core`
- tema `bolao-da-fortuna-hub`

### Frontend

Subir o Next.js em uma hospedagem compativel com o modo de deploy escolhido.

Observacao atualizada em 2026-04-08:

- a documentacao oficial da Hostinger hoje indica suporte a apps Node.js em hosting gerenciado para web apps e cloud, alem de VPS para controle total
- a escolha final depende se o frontend ficara SSR, app fullstack ou export estatico
- para operacao mais previsivel, a recomendacao atual e decidir isso apenas depois de fechar o contrato de autenticacao e de rotas entre Next.js e WordPress

## Pontos para validar na Hostinger antes do go-live

- suporte ao modelo de deploy escolhido para Next.js
- acesso SSH e Git
- versao de PHP compativel com o plugin
- cron real do servidor
- politicas de cache e rewrite
- possibilidade de usar variaveis de ambiente

## Configuracoes que precisarao ser replicadas

- URL do frontend
- URL base da API externa da Caixa
- endpoints configurados no plugin
- JWT plugin/configuracao equivalente
- chaves e segredos do WordPress
- dominio e SSL

## Caminho mais seguro para deploy

1. versionar o workspace customizado
2. provisionar WordPress limpo em producao
3. subir plugin e tema por Git ou zip versionado
4. configurar opcoes do plugin
5. validar rotas REST
6. publicar o frontend
7. apontar o frontend para a API de producao
8. configurar cron do servidor
9. rodar smoke tests

## Decisao de hospedagem sugerida

Se o frontend precisar de:

- SSR, server actions, runtime Node persistente ou integracao direta com API protegida: preferir plano Node.js gerenciado ou VPS
- apenas interface exportada e consumo de API WordPress externa: considerar deploy estatico, se a arquitetura permitir

Para este projeto, a tendencia e que um ambiente com Node.js real faca mais sentido, porque a gestao tende a crescer para fluxo autenticado e dashboards administrativos.

## Proximas documentacoes desejadas

- checklist de go-live
- mapa de variaveis de ambiente
- roteiro de rollback

