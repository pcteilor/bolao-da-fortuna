# Arquitetura do Sistema

## Visao macro

O sistema sera dividido em dois blocos principais.

### Backend: WordPress Headless

Responsavel por:

- persistencia de dados
- regras de negocio
- autenticacao
- exposicao de endpoints REST
- integracao com API da Caixa
- execucao de cron jobs
- conferencias e calculos financeiros

### Frontend: Next.js

Responsavel por:

- interface administrativa e de participantes
- login e sessao
- consumo da API headless
- dashboards
- visualizacao de jogos, resultados e premiacoes

## Principios operacionais

- Toda regra critica deve ser persistida.
- Toda logica de resultado deve trabalhar em dados locais ja armazenados.
- O sistema precisa ser deterministico.
- O sistema precisa ser auditavel.
- O sistema precisa evitar duplicacao.

## Backend proposto no WordPress

Plugin customizado com foco em:

- camada de bootstrap do plugin
- camada de servicos
- camada de repositorios/acesso a dados
- camada de API REST
- camada de cron
- funcoes puras para calculo e estrategia

## Componentes de backend previstos

- registro de entidades do sistema
- endpoints customizados REST
- integracao com JWT
- integracao com ACF Pro para metadados operacionais
- rotinas de sincronizacao com a Caixa
- motor de estrategia matematica
- verificador de resultados
- calculadora de premiacao proporcional

## Frontend proposto no Next.js

Estrutura inicial criada com:

- TypeScript
- App Router
- ESLint
- `src/` habilitado

## Modulos funcionais esperados no frontend

- autenticacao
- dashboard
- gestao de boloes
- estrategia
- jogos
- resultados
- area do participante

## Separacao de responsabilidade entre projetos

O frontend nunca deve replicar regra critica de negocio que perten??a ao backend.

Frontend:

- coleta input
- chama API
- mostra estado
- apresenta relatorios

Backend:

- valida
- persiste
- calcula
- sincroniza
- decide resultado final

