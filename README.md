# NTT DATA Voting

Sistema de votacao desacoplado com Drupal 11 e Next.js. Perguntas, opcoes e votos
sao Content Entities proprias; a API REST e manual, protegida por OAuth2, e o
navegador nunca recebe access ou refresh tokens.

## Stack

- Drupal 11.4, PHP 8.4 e MySQL 8.4.
- Next.js 16, React 19, TypeScript strict e App Router.
- Redis 8 para sessoes server-only do BFF.
- Simple OAuth com Authorization Code e PKCE S256.
- Lando, PHPUnit, PHPCS, PHPStan, Vitest, Testing Library e Playwright.

## Inicio rapido a partir de um clone limpo

Pre-requisitos: Docker Desktop, Lando 3.26 ou superior e Git.

```bash
git clone https://github.com/pablorigueto/ntt-voting.git ntt-voting
cd ntt-voting
lando rebuild -y
lando project-setup
```

O rebuild instala Composer e npm nos servicos corretos, provisiona o Chromium
headless e cria `frontend/.env.local` com um secret aleatorio. O
`project-setup` instala ou reconcilia o Drupal, configuration management, chaves
OAuth externas, consumer PKCE e dados demonstrativos.

`lando setup` e um comando reservado pelo proprio Lando 3.26; por isso o setup
da aplicacao se chama deliberadamente `lando project-setup`.

## Restauracao pelo dump entregue

Para avaliar a restauracao do banco em vez da instalacao por `config/sync`:

```bash
lando rebuild -y
lando db-import database/nttdata-voting-demo.sql.gz
lando project-setup
lando database-validate
lando database-import-test
```

O dump e compactado e sanitizado a partir de um clone isolado do banco: votos,
tokens OAuth, sessoes, logs, cache, filas, flood e telemetria volatil possuem
somente estrutura; tabelas `test*` nao sao exportadas. O `project-setup` tambem
restaura no files publicos as seis imagens versionadas pelo modulo.

## URLs e credenciais locais

- Drupal: `https://nttdata-voting.lndo.site`.
- Next.js: `https://frontend.nttdata-voting.lndo.site`.
- Administrador: `admin` / `AdminDemo!2026`.
- Eleitor: `voter_demo` / `VoterDemo!2026`.

Essas senhas sao exclusivamente demonstrativas. O setup preserva senhas de
contas que ja existem. Consulte `docs/demo-credentials.md` antes de compartilhar
ou adaptar o ambiente.

## Jornada de avaliacao

1. Entre como administrador e acesse `/admin/content/nttdata-voting/questions`.
2. Revise as opcoes e `/admin/config/services/nttdata-voting`.
3. Entre como `voter_demo` e vote em uma rota `/voting/{id}`.
4. Acesse o frontend Next.js, autentique e percorra listagem, detalhe e voto.
5. Importe `postman/NTT-DATA-Voting.postman_collection.json` e seu environment.
6. Correlacione um `X-Request-ID` com `lando drush nttdata-voting:diagnostics`.

## Administracao e dominio

- Perguntas: `/admin/content/nttdata-voting/questions`.
- Configuracao global: `/admin/config/services/nttdata-voting`.
- Permissoes: `/admin/people/permissions/module/nttdata_voting`.
- Rota CMS: `/voting/{id}`.

Somente usuarios Drupal autenticados votam. A chave unica de banco
`question_id + voter_id` e a autoridade final contra duplicidade. Perguntas com
historico sao arquivadas, e conteudo referenciado por votos nao e apagado.

O seed pode ser repetido sem duplicar ou sobrescrever registros:

```bash
lando seed
```

Ele cria duas perguntas e seis opcoes com imagens e textos alternativos,
cobrindo resultados visiveis e ocultos. A listagem Next usa paginacao server-side
de 12 itens e preserva a pagina solicitada durante a autenticacao.

## API REST v1

```text
GET  /api/v1/questions?page[offset]=0&page[limit]=20
GET  /api/v1/questions/{uuid}
POST /api/v1/questions/{uuid}/votes
GET  /api/v1/questions/{uuid}/results
```

Todos os endpoints sao manuais, sem JSON:API, e exigem bearer token com o escopo
correspondente. O voto recebe JSON `{"option_uuid":"..."}` e o header
`Idempotency-Key`. Criacoes retornam `201`; replays identicos retornam `200` com
`Idempotency-Replayed: true`; erros usam `application/problem+json`.

A especificacao completa esta em `docs/openapi/nttdata-voting-v1.yaml` e passa no
perfil recomendado do Redocly:

```bash
lando openapi
```

## OAuth2 e Postman

O consumer publico `nttdata-next` nao possui client secret e exige PKCE S256.
Escopos:

- `nttdata_voting_api:read`;
- `nttdata_voting_api:vote`;
- `nttdata_voting_api:results`.

No Postman, use **Authorize using browser**, autentique como `voter_demo` e rode
a collection na ordem exportada. Ela seleciona UUIDs automaticamente e valida
os quatro endpoints, replay idempotente, request ID, headers e respostas 401/422.
Detalhes estao em `postman/README.md`.

## Comandos unificados

| Comando | Finalidade |
|---|---|
| `lando project-setup` | Instala/reconcilia Drupal, OAuth e seed |
| `lando seed` | Cria somente dados demonstrativos ausentes |
| `lando test` | PHPUnit, Vitest e Playwright |
| `lando qa` | Gate completo: auditorias, analise, testes, builds, OpenAPI, E2E mock e full-stack real |
| `lando openapi` | Valida OpenAPI 3.1 sem warnings |
| `lando database-sanitize` | Regera o dump sanitizado |
| `lando database-validate` | Inspeciona estrutura e conteudo do dump |
| `lando database-import-test` | Testa o dump em banco temporario isolado |
| `lando postman-test --token-file=<path>` | Executa a collection com Postman CLI |

Cada invocacao do PHPUnit cria um database e um usuario MySQL exclusivos. O
wrapper recusa o banco `drupal11`, preserva o codigo de saida dos testes e, em
sucesso, falha ou sinal, remove e verifica somente os recursos descartaveis. Os
E2E usam Redis real com namespace unico e teardown sem `FLUSHDB`.

No Windows, os estagios frontend de `test` e `qa` sao encadeados por eventos do
Lando. Isso evita a recursao de caminho do tooling multi-servico e mantem um
unico comando para toda a verificacao.

## Integracao continua

`.github/workflows/ci.yml` executa seis blocos independentes: qualidade PHP,
PHPUnit funcional com MySQL 8.4, qualidade/build Next.js, OpenAPI, Playwright
mock e um E2E full-stack com Drupal, OAuth PKCE e Next reais. O job
`Required gate` consolida o resultado. As Actions possuem permissao somente de
leitura, estao fixadas por SHA e suas atualizacoes exigem revisao explicita.

O CI nao requer chaves OAuth ou credenciais de producao. Antes do push, o mesmo
gate pode ser exercitado com `lando qa`; a higiene de arquivos e secrets tambem
faz parte desse comando.

## Seguranca

- Tokens OAuth ficam somente no Redis/BFF.
- O navegador recebe cookie opaco `__Host-`, assinado, `HttpOnly`, `Secure` e
  `SameSite=Lax`.
- Mutacoes validam origem exata; CORS permite somente a origem configurada.
- Chaves RSA ficam em `../nttdata-voting-secrets/oauth/`, fora do repositorio.
- Rate limits separam leitura e escrita por usuario/rota.
- CSP por request usa nonce e `strict-dynamic`; hosts Drupal sao exatos.
- Metricas usam 16 shards atomicos no MySQL, sem lock global ou perda silenciosa.
- Logs estruturados nao registram token, payload ou identificador pessoal.
- Nenhuma regra de autorizacao depende apenas do frontend.

## Arquitetura e documentacao

- `PLANO_IMPLEMENTACAO.md`: fases, gates e evidencias.
- `docs/architecture.md`: diagrama e limites de responsabilidade.
- `docs/requirements-traceability.md`: matriz requisito -> codigo -> teste.
- `docs/delivery.md`: instalacao limpa e roteiro do avaliador.
- `docs/demo-credentials.md`: contas e secrets locais.
- `docs/troubleshooting.md`: diagnostico e recuperacao.
- `docs/security-checklist.md`: controles verificados e itens do repositorio remoto.
- `docs/adr/`: decisoes arquiteturais.
- `docs/test-reports/`: relatorios executados por fase.
- `docs/test-reports/phase10-final-audit.md`: auditoria consolidada e evidencias finais.

Os modulos customizados nao possuem arquivos `.module`. Regras de negocio ficam
em servicos pequenos, efeitos transversais em Event Subscribers, dependencias em
interfaces e controllers/forms apenas adaptam entrada e saida.
