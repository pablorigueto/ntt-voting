# ADR 0008: BFF Next.js e sessao opaca

- Status: aceito
- Data: 26/08/2026

## Contexto

O frontend precisa autenticar usuarios Drupal por OAuth2 e votar na API sem
expor bearer ou refresh tokens ao JavaScript do navegador. Server Components e
Route Handlers tambem executam em processos que podem escalar horizontalmente,
portanto uma sessao mantida apenas em memoria nao e suficiente.

## Decisao

- O Next.js App Router atua como BFF. Leituras ocorrem em Server Components e
  mutacoes em Route Handlers da mesma origem.
- Login usa Authorization Code com PKCE S256. O consumer e publico e nao possui
  client secret.
- Tokens OAuth ficam em um registro de sessao no Redis. O navegador recebe
  somente um identificador aleatorio assinado em cookie `__Host-`, HttpOnly,
  Secure e SameSite=Lax.
- A transacao curta de OAuth, incluindo verifier e state, usa JWE autenticado e
  expira em dez minutos.
- O access token e renovado no servidor com o refresh token. Uma resposta 401
  permite uma unica renovacao forcada antes de propagar a falha.
- Route Handlers de mutacao exigem `Origin` exatamente igual a `APP_URL`.
- O Proxy valida antecipadamente a assinatura/expiracao do cookie nas rotas de
  perguntas. Server Components repetem a checagem contra o Redis, que permanece
  autoritativo para revogacao.
- O browser cria uma chave de idempotencia por tentativa de voto, reutiliza a
  chave em retry equivalente e bloqueia envios duplicados imediatamente por ref.
- Dados do Drupal sao validados com Zod. URLs de imagem geradas pelo host interno
  sao projetadas para o host publico antes da renderizacao; remote patterns e
  CSP sao derivados dessa origem configurada.
- Stores de memoria/arquivo sao aceitos somente em nao producao ou loopback; o
  Redis e obrigatorio para o ambiente normal.

## Consequencias

- XSS nao consegue ler tokens nem o cookie da sessao.
- CSRF de mutacoes e reduzido pelo cookie SameSite e pela validacao de origem.
- Reinicios e varios processos Next compartilham a mesma sessao via Redis.
- O BFF adiciona estado operacional e exige expiracao/rotacao disciplinada.
- O frontend continua sem autoridade sobre unicidade, permissao ou visibilidade;
  o Drupal permanece como fonte de verdade.

## Evidencias

- Testes unitarios/componentes para PKCE, contratos, feedback e duplo envio.
- Playwright em desktop e mobile com storage web vazio, cookie protegido, Axe e
  uma unica chamada de voto apos duplo clique.
- Smoke real no Lando com login Drupal, consentimento, callback, sessao Redis,
  listagem, detalhe, voto 201, resultado e logout 303.
- Lint, TypeScript, build de producao e auditoria de dependencias aprovados.

## Referencias

- Lando service build steps: https://docs.lando.dev/services/lando-3.html
- Playwright browser provisioning: https://playwright.dev/docs/browsers
- npm install-script approvals: https://docs.npmjs.com/cli/v11/commands/npm-approve-scripts/
