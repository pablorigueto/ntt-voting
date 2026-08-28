# Credenciais demonstrativas

Estas credenciais existem exclusivamente no ambiente Lando local e no dump
sanitizado. Nunca as reutilize em staging ou producao.

| Uso | Usuario | Senha | Acesso |
|---|---|---|---|
| Administracao Drupal | `admin` | `AdminDemo!2026` | `/user/login` e `/admin` |
| Votacao CMS, Next e Postman | `voter_demo` | `VoterDemo!2026` | `/user/login`, frontend e OAuth2 |

O `lando project-setup` cria o administrador somente durante uma instalacao nova.
Se o site ja existe, sua senha atual e preservada. O seed tambem preserva um
`voter_demo` existente e nao redefine sua senha.

## OAuth2

- Client ID: `nttdata-next`.
- Tipo: cliente publico, sem client secret.
- Grant: Authorization Code com PKCE S256.
- Callback Next: `https://frontend.nttdata-voting.lndo.site/api/auth/callback/drupal`.
- Callback Postman: `https://oauth.pstmn.io/v1/browser-callback`.

Access e refresh tokens sao dados temporarios. Nao os salve em arquivos
versionados, screenshots, logs ou no environment Postman exportado.

## Secrets locais

- `frontend/.env.local` contem o secret aleatorio da sessao BFF e e ignorado.
- `../nttdata-voting-secrets/oauth/` contem as chaves RSA fora do repositorio.
- O dump contem apenas hashes das contas demonstrativas; nao contem tokens,
  sessoes, votos ou chaves privadas.
