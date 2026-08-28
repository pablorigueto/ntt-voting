# Arquitetura

## Contexto

O sistema permite que usuarios Drupal autenticados votem uma unica vez em cada pergunta. O mesmo dominio sera consumido pela interface Drupal e por uma aplicacao Next.js desacoplada.

## Visao geral

```mermaid
flowchart LR
  user[Usuario autenticado]
  admin[Administrador]
  next[Next.js App Router\nProxy + Server Components + BFF]
  drupal[Drupal 11\nDominio + CMS + API REST + OAuth2]
  redis[(Redis\nSessoes BFF)]
  mysql[(MySQL 8.4\nEntidades e votos)]
  secrets[Volume externo\nChaves RSA]

  user -->|HTTPS e cookie opaco| next
  user -->|Login e consentimento OAuth2| drupal
  admin -->|HTTPS /admin| drupal
  next -->|Bearer server-only| drupal
  next -->|Sessao e refresh token| redis
  drupal -->|Content Entities e constraints| mysql
  drupal -->|Leitura das chaves| secrets
```

O navegador nunca recebe os tokens OAuth. A unica identidade exposta pelo BFF e
um identificador aleatorio de sessao, assinado em cookie protegido. Drupal e o
unico componente autorizado a persistir perguntas, opcoes e votos.

## Componentes

### Drupal 11

Drupal e a fonte de verdade de usuarios, perguntas, opcoes e votos. O codigo customizado sera dividido em dois modulos:

- `nttdata_voting`: dominio, persistencia, administracao e fluxo dentro do CMS.
- `nttdata_voting_api`: adaptador HTTP para a aplicacao externa.

### Next.js e Redis

O frontend utiliza App Router e TypeScript strict. Server Components realizam
leituras autenticadas server-only; Route Handlers formam o BFF para login,
callback, logout e voto. Authorization Code com PKCE S256 autentica o usuario.

Access e refresh tokens ficam em sessoes Redis compartilhadas. O navegador
recebe apenas um identificador aleatorio assinado em cookie `__Host-`, HttpOnly,
Secure e SameSite=Lax. Mutacoes validam a origem exata, contratos usam Zod e a
chave de idempotencia do voto atravessa o BFF ate o Drupal.

O Proxy faz a rejeicao otimista de cookies ausentes, invalidos ou expirados antes
da renderizacao. A verificacao autoritativa no Redis permanece nos Server
Components e Route Handlers, preservando revogacao e defesa em profundidade.

Operacoes perceptivelmente demoradas possuem feedback explicito e reutilizavel.
Login e logout preservam navegacao HTML e POST nativos, mas exibem uma tela de
espera antes da troca de documento. A abertura de uma pergunta usa
`PendingNavigationLink`: continua sendo um link real do Next, com `href`,
prefetch e fallback sem JavaScript, mas o clique primario sem modificadores
adquire uma trava sincrona, pinta o feedback e somente entao chama
`router.push()`. Cliques com Ctrl/Cmd/Shift/Alt e os demais comportamentos
nativos do link nao sao interceptados; uma restauracao pelo bfcache limpa o
estado pendente. O voto marca o formulario com `aria-busy`, bloqueia repeticoes
e mantem o feedback durante o POST e o `router.refresh()`. Uma unica live region
anuncia cada transicao. Overlays bloqueantes sao portados para `document.body`,
marcam temporariamente os demais elementos como `inert` e recebem o foco; o
estado anterior e restaurado quando a operacao falha ou termina na mesma pagina.
`prefers-reduced-motion` reduz as animacoes sem remover a mensagem textual.

O servidor de desenvolvimento grava em `.next-dev`; builds e os dois E2E usam
`.next`, `.next-e2e` e `.next-full-stack`. Essa separacao impede que qualidade
ou testes removam o cache usado pelo `next dev` que atende a URL local.

### Persistencia

`Question`, `QuestionOption` e `Vote` sao Content Entities com tabelas proprias.
O voto e imutavel e possui chaves unicas de banco para usuario/pergunta e
usuario/idempotencia. Foreign keys fisicas, inclusive a referencia composta
opcao/pergunta, impedem relacoes invalidas fora da Entity API.

### Administracao

Entity Forms, List Builders e Access Control Handlers fornecem a interface administrativa. Casos de uso de arquivamento e exclusao ficam em services; um EventSubscriber registra mudancas de ciclo de vida e configuracao sem hooks procedurais.

### Votacao no CMS

`CastVoteHandler` orquestra o mesmo caso de uso para o formulario Drupal e a
API. O executor transacional separado concentra locks SQL, validacao contra
entidades recarregadas, idempotencia e persistencia; o evento de dominio so e
emitido depois do commit. A rota canonica usa access checker proprio;
disponibilidade, agregacao e visibilidade de resultados sao policies/services
independentes. O Form API fornece CSRF e o banco permanece como autoridade
final da unicidade.

### API REST v1

O modulo `nttdata_voting_api` e um adaptador HTTP manual, sem JSON:API. Rotas invocam controllers pequenos que coordenam DTOs imutaveis, Symfony Validator, resolvers e transformers explicitos. Um EventSubscriber converte excecoes em Problem Details e impede vazamento de IDs internos. UUIDs formam a identidade publica, a listagem e limitada a 50 itens e o voto usa `Idempotency-Key` por meio do mesmo `CastVoteHandler` do CMS.

As rotas da API aceitam exclusivamente bearer tokens do Simple OAuth. O consumer Next.js e publico e exige Authorization Code com PKCE S256; escopos estaticos de leitura, voto e resultados mapeiam permissoes Drupal separadas. A sessao Drupal permanece restrita ao CMS e nao autentica `/api/v1/*`.

Chaves RSA vivem fora do repositorio em um volume dedicado. Uma fronteira de
endpoints explicita aplica Problem Details, headers, rate limit, correlacao e
observabilidade tanto a `/api/v1/*` quanto a revogacao JSON da sessao. CORS por
origem exata permanece restrito a API consumida pelo navegador; a revogacao e
server-to-server. No BFF Next.js, tokens permanecem server-only e o navegador
recebe apenas uma sessao opaca HttpOnly.

### Concorrencia, cache e observabilidade

O banco decide a unicidade do voto. `CastVoteHandler` usa lock cooperativo apenas
por usuario/pergunta; `VoteTransactionExecutor` abre uma transacao curta,
confirma o kill switch sob lock e bloqueia as linhas da pergunta e opcao.
Exclusoes usam locks exclusivos nas mesmas linhas, fechando a corrida entre voto
e remocao. Violacoes confirmadas produzem replay ou conflito conforme o hash
canonico persistido. O catalogo relacional centraliza as foreign keys, detecta
referencias orfas antes de DDL e remove somente constraints dependentes da tabela
que esta sendo desinstalada.

Listagem e detalhe possuem cache metadata com max-age limitado, contexts e tags. Mudancas de opcoes sao publicadas pelo storage da entidade e um EventSubscriber invalida a tag especifica da pergunta; voto e resultado pessoal permanecem private/no-store.

Um subscriber de Kernel estabelece `X-Request-ID` antes de CORS/autenticacao e
observa a resposta final. O canal `nttdata_voting_api` recebe logs estruturados
com rota, status e duracao. Contadores bounded sao distribuidos de forma
deterministica por 16 shards e atualizados atomicamente no MySQL, sem lock global;
o comando `drush nttdata-voting:diagnostics` agrega a fotografia operacional.
Nenhum token, payload ou identificador pessoal e registrado.

## Limites de responsabilidade

- Controllers, forms e commands apenas adaptam entrada e saida.
- Casos de uso ficam em servicos de aplicacao pequenos e coesos.
- Repositorios escondem consultas especificas de persistencia.
- Constraints validam invariantes estruturais.
- EventSubscribers tratam efeitos transversais.
- O banco garante unicidade sob concorrencia.

## Regras de manutencao

- SOLID e DRY, sem abstracoes especulativas.
- Early returns no tratamento de invalidacoes e falhas.
- Metodos pequenos e com uma responsabilidade.
- Dependencias injetadas por interfaces.
- Nenhum arquivo `.module` nos modulos customizados.
- Nenhuma regra de autorizacao confiada apenas ao frontend.
