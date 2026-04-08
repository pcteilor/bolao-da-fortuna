# Visão Geral

O Bolão da Fortuna é um sistema de gestão de bolões da Mega-Sena com backend WordPress headless e frontend Next.js.

## Objetivo

Centralizar:

- gestão de bolões;
- participantes e cotas;
- geração de jogos;
- sincronização de concursos da CAIXA;
- conferência de resultados;
- distribuição de premiação;
- auditoria operacional.

## Componentes principais

### WordPress

Responsável por:

- persistência;
- autenticação;
- regras de negócio;
- cron;
- API REST;
- painel administrativo.

### Next.js

Responsável por:

- experiência do usuário;
- login e sessão no frontend;
- consumo da API;
- operação headless do sistema.

## Estado atual

Já existem:

- plugin customizado do backend;
- tema WordPress do projeto;
- integração inicial com CAIXA;
- JWT no backend;
- proxy de autenticação no Next.js com cookie HTTP-only;
- painel autenticado inicial para bolões e participantes.
