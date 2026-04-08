# Roadmap de Implementacao

## Fase 1 - Fundacao do workspace

Status atual:

- WordPress local existente em `public/`
- Next.js inicializado em `frontend/`
- documentacao operacional criada em `.cursor/doc/`

Entregas desta fase:

- consolidar estrutura compartilhada
- definir convencoes
- registrar arquitetura

## Fase 2 - Backend WordPress plugin

Objetivo:

Criar um plugin customizado para operar como backend headless do sistema.

Entregas sugeridas:

1. scaffold do plugin
2. namespaces e autoload
3. configuracao base de plugin
4. entidades e persistencia
5. endpoints REST iniciais
6. autenticacao JWT

## Fase 3 - Modelo de dados

Entregas sugeridas:

1. modelagem de pools, participations, bets, draws e results
2. definicao de storage e metadados
3. hashes unicos
4. constraints de integridade

## Fase 4 - Integracao com resultados oficiais

Entregas sugeridas:

1. cliente HTTP da Caixa
2. normalizacao de payload
3. persistencia de concursos
4. cron diario
5. sistema de retry

## Fase 5 - Motor matematico

Entregas sugeridas:

1. calculo de estrategia
2. expansao de combinacoes
3. controle de custo
4. minimizacao de sobreposicao
5. geracao de jogos validos

## Fase 6 - Conferencia e premiacao

Entregas sugeridas:

1. comparacao jogo x concurso
2. calculo de acertos
3. classificacao de faixa
4. rateio proporcional por cotas

## Fase 7 - Frontend Next.js

Entregas sugeridas:

1. layout base
2. login
3. dashboard
4. listagem e detalhe de bolao
5. tela de estrategia
6. tela de jogos
7. tela de resultados

## Proximos passos recomendados

Ordem de execucao sugerida:

1. estruturar o plugin WordPress
2. definir o contrato dos endpoints REST
3. ligar autenticacao JWT
4. montar o esqueleto do frontend consumindo mocks
5. conectar frontend aos endpoints reais
6. implementar sincronizacao da Caixa
7. fechar conferencia e premiacao

## Convencoes para futuras automacoes no Cursor

- sempre atualizar estes documentos quando houver mudanca estrutural
- registrar decisoes importantes em arquivos novos dentro de `.cursor/doc/`
- documentar caminhos absolutos quando houver multiplos projetos no mesmo workspace
- evitar instrucoes genericas sem impacto operacional

