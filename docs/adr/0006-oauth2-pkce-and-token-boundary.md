# ADR 0006 - OAuth2 com PKCE e fronteira de tokens

Status: aceito em 26/08/2026.

## Contexto

A API externa precisa identificar o usuario Drupal que vota, aplicar menor privilegio e atender ao frontend Next.js sem compartilhar senha ou segredo de cliente com o navegador. O CMS existente deve continuar usando sessao Drupal e CSRF sem ampliar a superficie de autenticacao das rotas administrativas.

## Decisao

- As rotas `/api/v1/*` aceitam exclusivamente bearer tokens do Simple OAuth 6.1; cookies de sessao nao autenticam a API.
- O cliente `nttdata-next` e publico, nao possui `client_secret` e usa Authorization Code com PKCE S256 obrigatorio.
- Os escopos estaticos `nttdata_voting_api:read`, `nttdata_voting_api:vote` e `nttdata_voting_api:results` correspondem diretamente a permissoes Drupal distintas. O token nunca amplia as permissoes do usuario subjacente.
- Access tokens duram 5 minutos e refresh tokens 14 dias. O fluxo de refresh preserva somente os escopos originalmente consentidos.
- Na integracao Next.js, authorization code, verifier e tokens serao manipulados apenas pelo BFF `server-only`. O navegador recebera somente uma sessao opaca em cookie `HttpOnly`, `Secure` e `SameSite`; tokens nao serao gravados em `localStorage`, `sessionStorage` ou JavaScript cliente.
- As chaves RSA ficam no volume `/var/www/nttdata-voting-secrets`, montado a partir de um diretorio irmao ao repositorio. O comando `lando oauth-keys` recusa sobrescrever chaves existentes.
- A origem Next.js local e comparada de forma exata pelo CORS subscriber. Wildcards e credenciais CORS nao sao usados.
- Requests autenticados sao limitados por usuario e rota com o servico Flood: politicas independentes para leitura e escrita.
- Falta ou invalidade de bearer token retorna `401` e `WWW-Authenticate`; token valido sem escopo/permissao retorna `403`. Erros continuam usando Problem Details.
- O callback do Postman presente na configuracao local serve ao gate de demonstracao. Ambientes compartilhados ou de producao devem substitui-lo por redirect URIs proprias via configuracao de ambiente.

## Consequencias

O voto externo usa a identidade real do usuario Drupal e continua protegido pela unicidade do dominio. Um token roubado possui vida curta e autoridade limitada pelos escopos consentidos e pelas permissoes atuais da conta. A Fase 8 devera implementar a sessao BFF descrita aqui e nunca expor os tokens ao bundle do navegador.

O Simple OAuth 6.1.1 e sua dependencia Consumers ainda disparam depreciações de compatibilidade futura com Drupal 12/13 durante os testes em Drupal 11.4. Elas sao externas ao codigo customizado, permanecem visiveis na suite e devem ser reavaliadas em cada atualizacao do pacote.
