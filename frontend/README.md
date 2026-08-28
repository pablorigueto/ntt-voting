# Frontend Next.js

Interface desacoplada do sistema de votacao, construída com Next.js App Router,
React e TypeScript estrito. O navegador nunca recebe bearer ou refresh tokens do
Drupal.

## Execucao local

Na raiz do monorepo:

```bash
cp frontend/.env.example frontend/.env.local
openssl rand -base64 48
lando rebuild -y
lando drush nttdata-voting:oauth-setup
```

Grave o valor gerado em `SESSION_SECRET` no `.env.local`, que e ignorado pelo
Git. A aplicacao fica disponível em
`https://frontend.nttdata-voting.lndo.site`.

## Fronteira de seguranca

- Server Components fazem somente leituras autenticadas diretamente no Drupal.
- Route Handlers BFF coordenam login, callback, logout e voto.
- O `proxy.ts` rejeita cedo cookies ausentes/invalidos; Server Components ainda
  conferem a existencia autoritativa da sessao no store.
- OAuth2 Authorization Code usa PKCE S256 e consumer publico, sem client secret.
- Access e refresh tokens ficam no Redis e somente o identificador opaco da
  sessao e enviado ao navegador.
- O cookie `__Host-nttdata-session` e assinado, `HttpOnly`, `Secure`,
  `SameSite=Lax` e restrito ao path `/`.
- Mutacoes validam a origem exata e o voto encaminha uma `Idempotency-Key`.
- Contratos de entrada e saida sao validados com Zod antes de chegar a UI.
- CSP de imagens e derivada da origem Drupal configurada, sem liberar IPs
  privados ao otimizador em producao.

Redis e o store normal. O store de memoria e restrito a cenarios de teste em
loopback. Os testes E2E tambem usam Redis real, com namespace exclusivo por
execucao e teardown que remove somente as chaves desse namespace.

## Rotas

```text
/login
/questions
/questions/{uuid}
/api/auth/login
/api/auth/callback/drupal
/api/auth/logout
/api/v1/questions/{uuid}/votes
```

A UI possui estados de carregamento, skeleton, lista vazia, erro e sucesso,
feedback por `aria-live`, foco visivel, controles nativos de radio e layout
responsivo.

## Qualidade

```bash
lando npm run lint
lando npm run typecheck
lando npm run test
lando npm run build
lando npm run test:e2e
lando npm audit
```

Vitest e Testing Library cobrem componentes, PKCE, mensagens e fronteira
server-only. O primeiro `lando start` (ou `lando rebuild -y`) executa `npm ci`,
libera o Next.js somente depois da instalacao e provisiona o Chromium headless
com suas dependencias no servico Node. Playwright executa o caminho critico em
Chromium desktop e Pixel 7,
incluindo login, voto, resultado, erro, bloqueio de duplo envio e auditoria Axe.

O E2E sobe um Drupal deterministico apenas para o contrato externo. O smoke test
da integracao real deve continuar usando as URLs HTTPS do Lando.

`allowScripts` aprova somente o postinstall pinado de `unrs-resolver` 1.12.2;
`npm approve-scripts --allow-scripts-pending` deve permanecer vazio.
