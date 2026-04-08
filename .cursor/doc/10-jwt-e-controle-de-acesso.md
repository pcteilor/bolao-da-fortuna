# JWT e Controle de Acesso

## Estado atual

- O login do frontend usa o endpoint `POST /wp-json/bolao-da-fortuna/v1/auth/login`.
- A validacao da sessao usa `GET /wp-json/bolao-da-fortuna/v1/auth/me` com `Authorization: Bearer {token}`.
- O plugin autentica o request JWT no WordPress via `determine_current_user`.
- O token JWT e assinado com `wp_salt('auth')` e possui TTL configuravel no plugin.

## Perfis e responsabilidades

### Administrator

- Possui `manage_options`.
- Possui tambem `manage_bolao_da_fortuna`.
- Pode ver e editar todos os boloes.
- Pode rodar sincronizacao manual.
- Pode cadastrar participantes e gestores por bolao.

### Editor

- Recebe `manage_bolao_da_fortuna`.
- Atua como gestor global do sistema.
- Pode ver e editar todos os boloes.

### bolao_da_fortuna_manager

- Role customizada do plugin.
- Possui `read` e `manage_bolao_da_fortuna`.
- Pode operar o sistema como gestor global.

### bolao_da_fortuna_participant

- Role customizada do plugin.
- Possui apenas `read`.
- Nao pode editar boloes globalmente.
- Ve apenas os boloes em que participa.

## Controle por bolao

- Cada bolao salvo em `wp_bolao_da_fortuna_pools` possui `owner_user_id`.
- Ao criar um bolao, o usuario autenticado vira o `owner_user_id`.
- O criador tambem e registrado como participante com `role=manager` em `wp_bolao_da_fortuna_participants`.
- Um participante com `role=manager` dentro do bolao pode editar esse bolao especifico e gerenciar participantes daquele bolao.
- Um participante comum so pode consultar os boloes em que esta vinculado.

## Endpoints relevantes

- `POST /auth/login`
- `GET /auth/me`
- `GET /pools`
- `POST /pools`
- `GET /pools/{id}`
- `POST /pools/{id}`
- `GET /pools/{id}/participants`
- `POST /pools/{id}/participants`

## Resposta de usuario autenticado

O endpoint `/auth/me` retorna:

- `id`
- `name`
- `email`
- `roles`
- `access_level`
- `can_manage`
- `can_manage_all`

## Como usar no frontend

- `can_manage_all=true`: mostrar a interface administrativa completa.
- `can_manage_all=false`: mostrar area do participante e esconder acoes globais.
- Para acoes em um bolao especifico, confiar na API do backend como fonte final de permissao.

## Proxima evolucao recomendada

- Mover o JWT do `localStorage` para cookie HTTP-only usando route handlers do Next.js.
- Criar tela de gestao de participantes por bolao no frontend.
- Exibir matriz de permissao no frontend com base em `can_manage_all` e no payload do bolao.
