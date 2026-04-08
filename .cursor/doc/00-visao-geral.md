# Bolao da Fortuna - Visao Geral do Workspace

## Objetivo

Este workspace foi organizado para permitir a gestao simultanea de dois projetos relacionados ao sistema de bolao da Mega-Sena:

- backend headless em WordPress
- frontend em Next.js

O objetivo do produto e construir um sistema deterministico, auditavel e consistente para:

- gerenciar boloes
- registrar participantes e cotas
- calcular estrategias de apostas
- gerar jogos
- buscar resultados oficiais
- conferir apostas automaticamente
- distribuir premiacoes

## Estrutura atual do workspace

Raiz compartilhada:

`C:\Users\paulo\Local Sites\bolao-lira-backend\app`

Projetos dentro da raiz:

- `public/`: instalacao WordPress existente
- `frontend/`: projeto Next.js criado para a interface headless
- `.cursor/doc/`: documentacao operacional para uso do Cursor e dos agentes

## Status atual

No dia 2026-04-08 foi feito:

1. validacao do ambiente WordPress local
2. confirmacao de que o WordPress esta em `public/`
3. criacao do projeto Next.js em `frontend/`
4. criacao da pasta `.cursor/doc/` para registrar arquitetura, regras e plano de execucao

## Stack atual conhecida

- WordPress 6.9.4
- PHP 8.2.29
- MySQL 8.0.35
- nginx
- dominio local: `bolao-lira-backend.local`
- frontend: Next.js com TypeScript, ESLint e App Router

## Decisao importante de organizacao

O frontend nao foi criado dentro de `public/`, e sim em `frontend/`, para evitar mistura entre:

- codigo do WordPress
- codigo do frontend headless
- dependencias Node
- arquivos operacionais do Local

Essa separacao reduz risco de conflito e facilita manutencao no Cursor.

