# Plano de Implementacao - Sistema de Votacao NTT DATA

## 1. Objetivo

Construir uma aplicacao de votacao desacoplada, reproduzivel e pronta para avaliacao tecnica, composta por:

- Backend em Drupal 11, sem utilizar `node` para as entidades do dominio.
- API REST implementada manualmente, sem JSON:API.
- Frontend em Next.js com App Router e TypeScript.
- Ambiente completo configurado via Lando.
- Autenticacao de usuarios Drupal por OAuth2.
- Integridade garantida em cenarios de votos concorrentes.
- Cache, observabilidade, testes automatizados e documentacao.
- Dump sanitizado do banco e collection do Postman.

O backend e a integridade dos dados sao a prioridade do teste. O frontend sera funcional, responsivo, acessivel e suficientemente polido para demonstrar todos os fluxos, sem desviar o foco para um design system complexo.

## 2. Decisoes confirmadas

- A votacao sera exclusiva para usuarios Drupal autenticados.
- Sera utilizado Simple OAuth 6.1 para autenticacao OAuth2.
- Os endpoints de negocio continuarao totalmente customizados.
- O projeto sera criado nesta raiz, preservando os arquivos de requisitos existentes.
- O nome logico do projeto e do futuro repositorio sera `nttdata-voting`.
- A interface sera em portugues do Brasil.
- Classes, namespaces, campos internos e contratos HTTP serao escritos em ingles.
- Administradores continuarao podendo gerenciar o sistema quando a votacao global estiver desativada.
- CMS e acesso externo respeitarao a mesma regra central de habilitacao da votacao.
- Nao havera hooks nem funcoes globais em arquivos `.module` dos modulos customizados.
- Cada fase somente comecara depois da conferencia e aprovacao da fase anterior.

## 3. Principios obrigatorios

1. Nenhuma regra de negocio relevante dentro de controllers ou forms.
2. Dependencias sempre injetadas pelo container; nao utilizar `\Drupal::service()` no codigo de producao.
3. Entidades, handlers, plugins, services, constraints e event subscribers no lugar de hooks em `.module`.
4. Banco de dados como autoridade final da unicidade do voto.
5. Autorizacao validada no backend em todas as mutacoes.
6. Nenhum segredo, token ou credencial real versionado.
7. Nenhuma resposta da API deve expor stack trace ou detalhes internos.
8. Todas as funcionalidades devem possuir teste automatizado proporcional ao risco.
9. Nenhuma fase sera considerada concluida com erros ou warnings nos comandos de qualidade.
10. Toda decisao nao obvia sera registrada em documentacao ou ADR.
11. Aplicar SOLID e favorecer composicao, interfaces pequenas e dependencias apontando para contratos.
12. Aplicar DRY sem criar abstracoes prematuras; uma regra de negocio deve possuir uma unica fonte de verdade.
13. Utilizar early returns para reduzir aninhamento e tornar os fluxos de erro explicitos.
14. Manter classes e metodos pequenos, coesos e com uma unica responsabilidade.
15. Controllers, forms, commands e subscribers devem apenas adaptar entrada/saida e delegar para servicos de aplicacao.
16. Nao criar arquivos `.module` nos modulos customizados; uma verificacao automatizada protegera essa regra.

## 4. Arquitetura-alvo

```text
Usuario
  |-- Drupal CMS --------------------|
  |   sessao + CSRF                  |
  |                                  v
  `-- Next.js App Router ------> API Drupal 11
       BFF + OAuth2                   |
                                      v
                           Application Services
                           |-- regras de votacao
                           |-- autorizacao
                           |-- idempotencia
                           `-- resultados
                                      |
                                      v
                           Content Entities proprias
                           |-- Question
                           |-- QuestionOption
                           `-- Vote
                                      |
                           MySQL + cache + logs
```

Estrutura prevista:

```text
nttdata/
|-- backend/
|   |-- composer.json
|   `-- web/modules/custom/
|       |-- nttdata_voting/
|       `-- nttdata_voting_api/
|-- frontend/
|-- config/sync/
|-- database/
|-- docs/
|   |-- adr/
|   |-- architecture.md
|   |-- api.md
|   `-- requirements-traceability.md
|-- postman/
|-- tests/concurrency/
|-- .github/workflows/
|-- .lando.yml
|-- README.md
`-- PLANO_IMPLEMENTACAO.md
```

## 5. Modulos customizados

### `nttdata_voting`

Responsavel pelo dominio e pelas interfaces Drupal:

- Entidades `Question`, `QuestionOption` e `Vote`.
- Formularios e listagens administrativas.
- Configuracao global da votacao.
- Pagina de votacao dentro do CMS.
- Regras de negocio e servicos de aplicacao.
- Constraints e access checkers.
- Storage schema e indices de integridade.
- Eventos de dominio, cache e observabilidade.
- Comandos Drush de diagnostico e dados demonstrativos.

### `nttdata_voting_api`

Responsavel pela interface HTTP externa:

- Rotas versionadas em `/api/v1`.
- Controllers pequenos e invocaveis.
- DTOs de entrada e saida.
- Validacao com Symfony Validator.
- Serializacao explicita.
- Respostas `application/problem+json`.
- Autenticacao OAuth2 e autorizacao.
- Documentacao OpenAPI e testes funcionais da API.

## 6. Modelo de dados planejado

### Question

- ID interno numerico.
- UUID publico e imutavel.
- Codigo administrativo unico.
- Texto da pergunta.
- Indicador de pergunta ativa.
- Indicador `show_results`.
- Autor e datas de criacao/alteracao.

### QuestionOption

- ID interno numerico.
- UUID publico e imutavel.
- Referencia obrigatoria para `Question`.
- Titulo.
- Descricao breve.
- Imagem opcional.
- Peso para ordenacao.
- Indicador de opcao ativa.

### Vote

- ID interno numerico.
- UUID imutavel.
- Referencia obrigatoria para `Question`.
- Referencia obrigatoria para `QuestionOption`.
- Referencia obrigatoria para o usuario Drupal.
- Chave de idempotencia.
- Hash normalizado da requisicao.
- Data de criacao.
- Registro imutavel, sem interface de edicao.

Restricoes essenciais:

- Chave unica para `question_id + user_id`.
- Chave de idempotencia unica no contexto do usuario.
- A opcao escolhida deve pertencer a pergunta informada.
- Perguntas ou opcoes com votos nao poderao ser removidas inadvertidamente.

## 7. Contrato inicial da API

```text
GET  /api/v1/questions
GET  /api/v1/questions/{uuid}
POST /api/v1/questions/{uuid}/votes
GET  /api/v1/questions/{uuid}/results
```

Politicas iniciais:

- Listagem e detalhes poderao ser consultados por usuarios autenticados.
- Registrar voto exige permissao explicita.
- Resultados exigem `show_results = true` e voto anterior do usuario.
- `POST /votes` utilizara o header `Idempotency-Key`.
- Repeticao identica e idempotente retornara o voto ja criado.
- Nova tentativa de voto para a mesma pergunta retornara `409 Conflict`.
- Votacao globalmente desativada bloqueara os fluxos de votacao do CMS e da API.
- Erros serao normalizados com `application/problem+json`.

## 8. Fases de implementacao

### Fase 1 - Fundacao, ambiente e rastreabilidade

Status: `CONCLUIDA` em 25/08/2026

Objetivo: criar uma base reproduzivel antes de implementar regras de negocio.

Entregaveis:

- Estrutura do monorepo.
- Drupal 11 baseado em `drupal/recommended-project`.
- Next.js App Router com TypeScript estrito.
- `.lando.yml` com Drupal, PHP 8.4, MySQL 8.4 e Node 24.
- Composer, Drush e gerenciador de pacotes do frontend fixados por lockfiles.
- `.editorconfig`, `.gitignore` e `.env.example`.
- Comandos Lando iniciais para Composer, Drush, frontend, lint e testes.
- README inicial com pre-requisitos e inicializacao.
- Matriz de rastreabilidade dos requisitos.
- ADR inicial da arquitetura e divisao dos modulos.

Validacoes da fase:

- `lando start` completa sem erro.
- Drupal responde pela URL configurada.
- Next.js responde pela URL configurada.
- `drush status` identifica corretamente o banco e o Drupal.
- Build inicial do frontend completa sem warning.
- Nenhum segredo real aparece no Git.

Gate de aprovacao:

- Demonstrar as duas URLs funcionando.
- Conferir a arvore do repositorio e os comandos documentados.
- Somente depois da aprovacao iniciar a Fase 2.

Evidencias de conclusao:

- `lando rebuild -y` concluido com todos os health checks em `200`.
- Drupal 11.4.5, PHP 8.4.22 e MySQL conectados com bootstrap bem-sucedido.
- `npm run lint`, `npm run typecheck`, `npm run build` e `npm audit` aprovados.
- `composer validate --strict` e a protecao automatizada contra arquivos `.module` aprovados.

### Fase 2 - Dominio, entidades e integridade estrutural

Status: `CONCLUIDA` em 25/08/2026

Objetivo: implementar o modelo de dados antes das interfaces.

Entregaveis:

- Modulo `nttdata_voting` sem arquivo `.module`.
- Entidades `Question`, `QuestionOption` e `Vote` usando PHP Attributes.
- Interfaces das entidades e handlers de storage.
- Schema customizado do voto com indices e chave unica composta.
- Constraints para referencias e pertencimento da opcao.
- Servicos de repositorio com interfaces explicitas.
- Config schema para configuracoes do modulo.
- Testes Unit e Kernel do modelo.
- ADR sobre unicidade, imutabilidade e concorrencia.

Validacoes da fase:

- Instalar e desinstalar o modulo sem erro.
- Schema criado corretamente em banco limpo.
- UUIDs e codigos unicos validados.
- Banco rejeita dois votos do mesmo usuario para a mesma pergunta.
- Constraint rejeita opcao pertencente a outra pergunta.
- PHPStan, PHPCS e testes da fase passam sem warnings.

Gate de aprovacao:

- Inspecionar tabelas e indices.
- Executar os testes de integridade.
- Revisar a separacao entre entidades, repositorios e servicos.

Evidencias de conclusao:

- Modulo instalado, desinstalado e reinstalado sem erro; a desinstalacao removeu as tres tabelas e a reinstalacao as recriou.
- Indices e chaves unicas inspecionados diretamente no MySQL, incluindo `(question_id, voter_id)` e `(voter_id, idempotency_key)`.
- Entidades com PHP Attributes, schemas de storage, constraint composta e repositorios por interface implementados sem arquivo `.module`.
- `composer qa` aprovado: protecao contra `.module`, PHPCS, PHPStan nivel 8 e 8 testes Unit/Kernel com 65 assercoes, sem warnings ou deprecacoes.
- ADR 0002 registra as decisoes de unicidade, imutabilidade, idempotencia e tratamento de concorrencia.

### Fase 3 - Administracao Drupal

Status: `CONCLUIDA` em 25/08/2026

Objetivo: entregar uma administracao segura e intuitiva.

Entregaveis:

- Permissoes administrativas especificas.
- Listagem, criacao, edicao e arquivamento de perguntas.
- Gestao contextual das opcoes de cada pergunta.
- Upload seguro e validado de imagens.
- Ordenacao das opcoes.
- ConfigForm para habilitar/desabilitar a votacao globalmente.
- Mensagens administrativas claras.
- Protecao contra exclusao de dados com votos.
- Testes Functional dos formularios e permissoes.

Validacoes da fase:

- Administrador cria pergunta com varias opcoes.
- Usuario sem permissao nao acessa a administracao.
- Imagem invalida e rejeitada.
- Perguntas e opcoes votadas nao sao excluidas por acidente.
- Configuracao exportada para `config/sync`.

Gate de aprovacao:

- Demonstrar o cadastro completo pelo navegador.
- Conferir usabilidade, validacoes e mensagens.

Evidencias de implementacao:

- Permissoes granulares, Entity Forms, List Builders, Access Control Handlers e rotas administrativas implementados sem arquivo `.module`.
- Arquivamento e exclusao segura centralizados em services; efeitos transversais auditados por `VotingAuditSubscriber` e evento de dominio.
- Fluxo Functional aprovado com usuario autorizado e nao autorizado, duas opcoes ordenadas, arquivo invalido, imagem valida com texto alternativo, configuracao global e protecao de exclusao.
- `composer qa` aprovado: 39 arquivos no PHPCS, PHPStan nivel 8 e 14 testes com 133 assercoes, sem warnings ou deprecacoes.
- 138 arquivos exportados para `config/sync`; `drush config:status` confirmou ausencia de diferencas entre banco e filesystem.
- Smoke test da aplicacao ativa: home `200`; administracao de perguntas e configuracao global `403` para usuario anonimo.
- A homologacao visual interativa permanece como gate manual porque nenhuma instancia do navegador integrado estava disponivel nesta execucao.

### Fase 4 - Votacao dentro do CMS

Status: `CONCLUIDA` em 25/08/2026

Objetivo: concluir todo o fluxo funcional dentro do Drupal.

Entregaveis:

- Rota canonica individual da pergunta.
- Formulario de voto acessivel e protegido por CSRF.
- `CastVoteHandler` como servico central da regra de negocio.
- Access checker para usuario, pergunta e configuracao global.
- Exibicao condicional dos resultados apos o voto.
- Mensagens de sucesso, duplicidade e indisponibilidade.
- Cache metadata correta nos render arrays.
- Testes Functional do fluxo completo.

Validacoes da fase:

- Usuario autenticado vota uma unica vez.
- Usuario anonimo e bloqueado.
- Opcao adulterada e rejeitada.
- Resultados ocultos nunca sao expostos.
- Desativacao global bloqueia o fluxo de voto.
- Administracao permanece acessivel para quem possui permissao.

Gate de aprovacao:

- Demonstrar os fluxos permitido, duplicado, oculto e desativado.

Evidencias de implementacao:

- Rota canonica `entity.nttdata_question.canonical` registrada em `/voting/{nttdata_question}` por `QuestionRouteProvider`.
- `CastVoteHandler` centraliza autenticacao, disponibilidade, pertencimento/estado da opcao, duplicidade, persistencia e evento de dominio.
- Form API fornece token CSRF; validacao do elemento, formulario, handler e chave unica do banco formam defesa em profundidade contra adulteracao e duplicidade.
- `VoteResultVisibility` nunca libera resultados antes do voto ou quando `show_results` esta desabilitado; `VoteResultsProvider` agrega contagens em ordem deterministica.
- Cache metadata varia por usuario, depende de pergunta/configuracao/listas de opcoes e votos e usa `max-age: 0` por conter formulario com CSRF.
- Testes Functional aprovaram usuario anonimo, CSRF invalido, voto unico, duplicidade, resultados visiveis/ocultos, opcao adulterada, desativacao global, arquivamento e administracao independente.
- `composer qa` aprovado: 57 arquivos no PHPCS, PHPStan nivel 8 e 24 testes com 232 assercoes, sem warnings ou deprecacoes.
- Configuracao ativa identica a `config/sync`; cache rebuild aprovado e rota canonica confirmada diretamente na tabela de rotas.
- A homologacao visual interativa permanece como gate manual porque nenhuma instancia do navegador integrado estava disponivel nesta execucao.

### Fase 5 - API REST manual e contratos

Status: `CONCLUIDA` em 26/08/2026

Objetivo: disponibilizar externamente as mesmas regras do CMS.

Entregaveis:

- Modulo `nttdata_voting_api` sem arquivo `.module`.
- Quatro endpoints versionados inicialmente planejados.
- Request DTOs e Response DTOs imutaveis.
- Validacao com Symfony Validator.
- Transformers/normalizers explicitos.
- ExceptionSubscriber para Problem Details.
- Paginacao e limites da listagem.
- OpenAPI 3.1 inicial.
- Testes Functional de todos os status HTTP relevantes.

Validacoes da fase:

- Nenhum endpoint depende de JSON:API.
- Contratos nao vazam IDs internos ou campos administrativos.
- JSON malformado retorna erro controlado.
- UUID, opcao, permissao e regras de resultado sao validados.
- Respostas possuem content type e status corretos.

Gate de aprovacao:

- Testar manualmente cada endpoint.
- Comparar respostas reais com o OpenAPI.

Evidencias de implementacao:

- Modulo `nttdata_voting_api` criado sem `.module`, JSON:API ou recursos do modulo REST; as quatro rotas `/api/v1` foram confirmadas na tabela de rotas do Drupal.
- Controllers invocaveis coordenam DTOs imutaveis, Symfony Validator com PHP Attributes, resolvers e transformers explicitos sem duplicar regras de dominio.
- `ApiExceptionSubscriber` normaliza autenticacao, permissao, validacao e regras de negocio em `application/problem+json` sem expor IDs internos.
- Listagem limitada usa `page[offset]`, limite padrao 20 e maximo 50; perguntas inativas e opcoes inativas nao atravessam os contratos publicos.
- `VoteRequestContext` estendeu o `CastVoteHandler` compartilhado: criacao retorna `201`, replay identico retorna o mesmo voto com `200`, chave reutilizada e segundo voto retornam `409`.
- Resultados permanecem condicionados a permissao, `show_results` e voto anterior; respostas de voto e resultado usam `no-store, private`.
- OpenAPI 3.1 versionado em `docs/openapi/nttdata-voting-v1.yaml`, protegido por teste automatizado de estrutura e comparado com respostas reais.
- Smoke test no Drupal persistente aprovou listagem, detalhe, voto, replay e resultados com `200/201`, alem de anonimo `403 application/problem+json`.
- `composer qa` aprovado: 96 arquivos no PHPCS, PHPStan nivel 8 e 40 testes com 596 assercoes, sem warnings ou deprecacoes.
- Configuracao ativa identica a `config/sync`; modulo e permissoes do papel autenticado estao exportados e cache rebuild foi aprovado.

### Fase 6 - OAuth2, autorizacao e seguranca

Status: `CONCLUIDA` em 26/08/2026

Objetivo: identificar cada votante com seguranca no acesso externo.

Entregaveis:

- Simple OAuth 6.1 instalado e configurado.
- Chaves geradas fora do repositorio.
- Consumer e scopes minimos.
- Authorization Code com PKCE para o Next.js.
- Permissoes distintas para API, voto, resultados e administracao.
- Rate limiting com o servico `flood`.
- Headers de seguranca e CORS restritivo quando aplicavel.
- Testes de autenticacao e autorizacao negativa.
- ADR do fluxo OAuth2 e armazenamento de tokens.

Validacoes da fase:

- Ausencia de token retorna `401`.
- Token valido sem permissao retorna `403`.
- Token valido com permissao identifica o usuario correto.
- Tokens, chaves privadas e secrets nao aparecem no repositorio ou logs.
- CMS continua usando sessao Drupal e CSRF.

Gate de aprovacao:

- Demonstrar autenticacao OAuth2 e chamadas protegidas no Postman.
- Revisar permissoes e arquivos ignorados pelo Git.

Evidencias de implementacao:

- Simple OAuth 6.1.1 e Static Scope protegem exclusivamente `/api/v1/*`; sessao Drupal sem bearer retorna `401`, enquanto CMS e CSRF continuaram aprovados na regressao.
- Consumer publico `nttdata-next` provisionado por service/Drush command idempotente: sem secret, PKCE obrigatorio, Authorization Code + refresh, access token de 300 segundos e refresh token de 14 dias.
- Escopos estaticos `nttdata_voting_api:read`, `nttdata_voting_api:vote` e `nttdata_voting_api:results` mapeiam diretamente as tres permissoes da API; token read-only recebeu `403` em voto e resultados.
- Chaves RSA foram geradas no volume irmao `nttdata-voting-secrets`, fora do repositorio e do docroot. A segunda execucao de `lando oauth-keys` recusou sobrescrita com exit code 2.
- Subscribers independentes implementam CORS por origem exata, headers de defesa, rate limit Flood por usuario/rota e Problem Details com headers HTTP preservados; nenhum hook ou `.module` foi criado.
- O rate limiter executa depois de routing/auth e antes do Dynamic Page Cache, impedindo que cache hits contornem a cota; o teste confirmou `429` e `Retry-After`.
- O fluxo Functional usa Authorization Code real, consentimento, verifier/challenge S256, troca em `/oauth/token` e bearer token ligado ao usuario Drupal que grava o voto.
- OpenAPI 3.1, ADR 0006, arquitetura, README, matriz de rastreabilidade e collection/environment Postman foram atualizados para OAuth2/PKCE.
- `composer qa` aprovou 103 arquivos no PHPCS, PHPStan nivel 8 e 43 testes com 780 assercoes, sem warnings ou deprecacoes no PHPUnit 11.5.
- Patches Composer versionados e travados por SHA-256 corrigem incompatibilidades pontuais do Simple OAuth 6.1.1 e Consumers 1.24.0; os gerenciadores e os cinco plugins OAuth afetados usam descoberta por attributes do Drupal 11.
- `composer validate --strict`, scan de chaves/tokens, validacao dos JSONs Postman e `drush config:status` foram aprovados; `composer audit --locked` nao encontrou advisories.
- O callback de navegador e o formato PKCE foram conferidos na documentacao oficial atual do Postman. A homologacao visual interativa permanece como gate manual porque nenhuma instancia de navegador estava conectada nesta execucao.

### Fase 7 - Concorrencia, idempotencia, cache e observabilidade

Status: `CONCLUIDA` em 26/08/2026

Objetivo: comprovar robustez nos principais criterios nao funcionais.

Entregaveis:

- Tratamento explicito de violacao de unicidade.
- Semantica completa de `Idempotency-Key`.
- Testes com requisicoes paralelas.
- Consultas de resultado agregadas e indexadas.
- `CacheableJsonResponse` com tags, contexts e max-age apropriados.
- Respostas pessoais e resultados em `private/no-store`.
- Evento `VoteCastEvent`.
- Subscribers independentes para auditoria e invalidacao.
- `X-Request-ID` em requests, responses e logs.
- Logs estruturados por canal PSR-3.
- Metricas basicas de duracao e resultado da operacao.
- Comando Drush de diagnostico.

Validacoes da fase:

- Varias requisicoes simultaneas do mesmo usuario geram um unico voto.
- Varios usuarios simultaneos nao perdem votos.
- Repeticao idempotente nao duplica registro.
- Nova tentativa com payload diferente retorna conflito.
- Cache de listagem/detalhe e invalidado seletivamente.
- Logs permitem rastrear uma falha pelo request ID.

Gate de aprovacao:

- Executar e apresentar o relatorio do teste concorrente.
- Inspecionar cache headers e logs de um fluxo completo.

Evidencias de implementacao:

- `CastVoteOutcome` tornou criado/replay uma decisao atomica do caso de uso; o controller nao faz mais consulta antecipada sujeita a TOCTOU.
- Lock cooperativo por pergunta/usuario evita colisoes esperadas sem bloquear usuarios diferentes; as duas constraints unicas do banco e o detector explicito de `IntegrityConstraintViolationException` permanecem como autoridade final.
- Idempotencia completa foi comprovada: replay identico retorna o mesmo voto, payload diferente com a mesma chave retorna conflito e nova chave para um segundo voto tambem retorna conflito.
- O Functional test abriu conexoes HTTP concorrentes: mesmo usuario gerou um `201`, um `200 replay` e uma linha; tres usuarios geraram tres `201` e tres votos, sem perda. Relatorio em `docs/test-reports/phase7-concurrency.md`.
- Resultados usam `COUNT` agregado por opcao e o indice `(question_id, option_id)`; o comando diagnostico confirmou os indices de unicidade e agregacao.
- Listagem e detalhe usam `CacheableJsonResponse`, max-age `300`, contexts e tags. Storage OO publica mudancas de opcao e subscriber independente invalida somente a tag da pergunta afetada.
- Kernel test confirmou que alterar uma opcao invalida sua pergunta e preserva o cache de outra; votos e resultados pessoais continuam `private/no-store`.
- Subscriber de observabilidade valida/gera `X-Request-ID`, devolve o UUID, mede duracao e registra rota/status em log estruturado PSR-3; o Functional test encontrou o mesmo ID no header, State API e `dblog`.
- Metricas bounded usam 16 shards atomicos por rota/status, sem lock global; `drush nttdata-voting:diagnostics` agrega total, status, rotas, media/maximo e ultimo request ID sem logica de coleta no command.
- OpenAPI, ADR 0007, arquitetura, rastreabilidade, README e Postman foram atualizados. A collection gera e valida um request ID por chamada.
- `composer qa` aprovou 124 arquivos no PHPCS, PHPStan nivel 8 e 50 testes com 940 assercoes em 34m07s, sem warnings ou deprecacoes.
- `composer validate --strict`, `composer audit --locked`, `drush config:status`, JSON Postman e o scan de secrets foram aprovados.

### Fase 8 - Frontend Next.js

Status: `CONCLUIDA` em 26/08/2026

Objetivo: entregar a interface React desacoplada solicitada nas dicas.

Entregaveis:

- App Router e TypeScript strict.
- Camada `server-only` para comunicacao com Drupal.
- Login/logout OAuth2 por BFF.
- Sessao protegida por cookie HttpOnly, Secure e SameSite.
- Lista de perguntas.
- Pagina individual da pergunta.
- Exibicao de imagem, titulo e descricao das opcoes.
- Formulario interativo de voto.
- Prevencao de duplo clique e chave de idempotencia.
- Loading, skeleton, empty state, erro e sucesso.
- Resultados condicionais.
- Layout responsivo e acessibilidade basica.
- Testes Vitest/Testing Library e Playwright.

Validacoes da fase:

- Nenhum token e exposto ao JavaScript do navegador.
- Fluxo completo funciona em viewport desktop e mobile.
- Botao nao permite multiplos envios acidentais.
- Erros da API sao traduzidos em mensagens compreensiveis.
- Navegacao por teclado e feedback por leitor de tela funcionam.
- Lint, typecheck, testes e build passam sem warnings.

Gate de aprovacao:

- Demonstrar login, listagem, voto, resultado e tratamento de erro.
- Conferir responsividade em dois tamanhos de viewport.

Evidencias de implementacao:

- Next.js 16.3.3 com App Router, React 19, TypeScript strict, Server Components para leituras e Route Handlers BFF para autenticacao, logout e voto.
- OAuth2 Authorization Code com PKCE S256 foi concluido pelo BFF real; tokens ficam no Redis e o navegador recebe somente cookie opaco `__Host-`, assinado, HttpOnly, Secure e SameSite=Lax.
- O Proxy redireciona cedo cookies ausentes/invalidos com `307`, enquanto Server Components e Route Handlers confirmam a sessao autoritativamente no Redis.
- Drupal client server-only valida todos os contratos com Zod, renova o access token uma unica vez em 401 e projeta URLs internas de imagem para a origem publica sem liberar acesso privado ao otimizador de imagem.
- Listagem, detalhe, opcoes com imagem/titulo/descricao, resultados condicionais, skeletons e estados vazio/erro/sucesso foram implementados em portugues.
- O formulario usa controles semanticos, feedback `aria-live`, early returns, lock imediato contra duplo clique e uma chave de idempotencia reutilizavel em retry equivalente.
- Playwright, provisionado e executado dentro do servico Node do Lando, aprovou quatro cenarios em Chromium desktop 1440x900 e Pixel 7: login/listagem/voto/resultado, erro traduzido, uma unica chamada apos duplo clique, storage web sem tokens, cookie protegido e Axe sem violacoes.
- Smoke integrado no Lando aprovou login e consentimento Drupal, callback Next, sessao Redis, listagem, detalhe, voto real `201`, resultado e logout `303`; o usuario e o voto temporarios foram removidos ao final.
- ESLint, TypeScript, 23 testes Vitest/Testing Library, build de producao e `npm audit` completo passaram sem warnings ou vulnerabilidades.
- O rebuild limpo do Lando concluiu `npm ci` antes de liberar o processo Next.js, iniciou sem corrida sobre `node_modules` e foi seguido por nova execucao Playwright com quatro cenarios aprovados.
- A regressao Drupal final aprovou 124 arquivos no PHPCS, PHPStan nivel 8 e 50 testes com 943 assercoes em 35m29s, sem warnings ou deprecacoes; Composer validate/audit tambem passaram.
- ADR 0008 e o relatorio `docs/test-reports/phase8-frontend.md` registram a fronteira de seguranca, as decisoes e as evidencias. O navegador interativo integrado nao estava disponivel; Chromium Playwright executou os dois viewports automaticamente.

### Fase 9 - Documentacao, Postman e entrega reproduzivel

Status: `CONCLUIDA`

Objetivo: tornar a avaliacao e a explicacao tecnica simples e verificaveis.

Entregaveis:

- README final com instalacao do zero.
- Diagrama e explicacao da arquitetura.
- Matriz requisito -> implementacao -> teste atualizada.
- ADRs finais.
- OpenAPI validado.
- Collection e environment do Postman.
- Dados demonstrativos e comando de seed.
- Dump sanitizado e compactado do banco.
- Guia de credenciais demonstrativas.
- Guia de troubleshooting.
- Comandos unificados `lando project-setup`, `lando test` e `lando qa`.

Validacoes da fase:

- Clone/instalacao limpa seguindo somente o README.
- Collection Postman executa os cenarios documentados.
- Dump pode ser importado e usado.
- Nenhum caminho local ou segredo pessoal aparece na entrega.
- Todos os requisitos possuem evidencia na matriz.

Gate de aprovacao:

- Simular a avaliacao a partir de um ambiente limpo.
- Conferir toda a documentacao e os artefatos de entrega.

Evidencias de implementacao:

- O README final apresenta os dois caminhos reproduziveis de instalacao: por configuration management e por dump sanitizado.
- `lando project-setup` instala ou reconcilia Drupal, configuracao, chaves RSA, consumer OAuth e seed sem sobrescrever dados; uma segunda execucao criou zero registros.
- O nome `project-setup` evita colisao com o comando nativo `lando setup` do Lando 3.26; a decisao e o troubleshooting foram documentados no ADR 0009.
- O seed Drush cria idempotentemente um eleitor, duas perguntas, seis opcoes e seis imagens permanentes e possui teste Kernel com 58 assercoes.
- O dump `database/nttdata-voting-demo.sql.gz` foi validado estaticamente e importado em banco temporario; contem os dados demonstrativos e nao contem votos, tokens, sessoes, logs ou tabelas de teste.
- A collection Postman executou sete requests reais pela CLI oficial, com 21 assercoes aprovadas, incluindo OAuth, voto idempotente e respostas 401/422.
- OpenAPI 3.1 passou no Redocly sem erros ou warnings; arquitetura, credenciais, troubleshooting, delivery, ADR e rastreabilidade foram consolidados.
- Um `lando rebuild -y` completo e o setup posterior passaram; Drupal 11.4.5 iniciou com banco conectado, bootstrap bem-sucedido e configuracao sincronizada.
- O gate final terminou com codigo zero: Composer validate/audit, 139 arquivos PHPCS, PHPStan nivel 8, 52 testes PHPUnit e 1.445 assercoes, ESLint, TypeScript, 38 testes Vitest, build Next, npm audit, OpenAPI, quatro testes Playwright mock e um E2E full-stack real.
- O relatorio `docs/test-reports/phase9-delivery.md` registra comandos, resultados, ressalvas conhecidas e o estado operacional final.

### Fase 10 - CI, auditoria final e ensaio da demonstracao

Status: `CONCLUIDA`

Objetivo: encerrar somente com uma entrega verde e defensavel tecnicamente.

Entregaveis:

- GitHub Actions para backend e frontend.
- Composer validate/audit.
- PHPCS e PHPStan.
- PHPUnit Unit, Kernel e Functional.
- ESLint, TypeScript, Vitest e build Next.js.
- Playwright para o caminho critico.
- Revisao de logs e warnings.
- Checklist de seguranca.
- Roteiro curto de demonstracao.
- Guia de perguntas tecnicas provaveis e justificativas das decisoes.

Validacoes da fase:

- Pipeline integralmente verde.
- `lando qa` termina com codigo zero.
- Aplicacao sobe do zero sem passos ocultos.
- Fluxos criticos passam manual e automaticamente.
- Nenhum erro ou warning conhecido permanece sem justificativa documentada.

Gate de aprovacao:

- Executar a validacao final completa.
- Fazer o ensaio da demonstracao e revisar os pontos tecnicos.

Evidencias de implementacao:

- GitHub Actions separa qualidade backend, testes Drupal/MySQL, frontend, OpenAPI, E2E mock e E2E full-stack real; o job `Required gate` exige todos os resultados.
- Workflow usa `contents: read`, `pull_request` sem `pull_request_target`, Actions fixadas por SHA, timeouts, cancelamento de run obsoleto e nenhum secret real.
- Composer e npm sao auditados no CI; Redocly 2.48.0 faz parte do lockfile e atualizacoes de Actions exigem revisao explicita dos SHAs.
- Parser YAML e actionlint 1.7.12 com ShellCheck aprovaram o workflow sem achados.
- A estrategia CI de BrowserTestBase foi simulada com PHP built-in server e MySQL: teste funcional aprovado em 1m34s.
- O auditor `scripts/check-delivery-hygiene.php` passou na entrega e falhou corretamente diante de um fixture temporario com caminho pessoal.
- O gate final de 27/08/2026 terminou com codigo zero: 139 arquivos PHPCS, PHPStan nivel 8, 52 testes/1.445 assercoes, 38 Vitest, build, auditorias, OpenAPI, quatro Playwright mock e um Playwright full-stack real.
- O teste concorrente usa 20 eleitores OAuth simultaneos e comprova uma criacao, dezenove replays, uma linha de voto e metricas atomicas exatas sem lock global.
- O dump sanitizado foi regenerado e reimportado: duas perguntas, seis opcoes/imagens com texto alternativo e zero votos, tokens, sessoes, logs, metricas volateis ou tabelas de teste.
- Drupal 11.4.5 terminou com bootstrap/banco saudaveis, config sincronizada, Redis PONG, zero erros recentes no watchdog e dump novamente importado com invariantes aprovadas.
- A corrida deliberadamente provocada ao executar `npm ci` sob `next dev` vivo foi diagnosticada, recuperada por restart e registrada no troubleshooting; logs posteriores ficaram limpos.
- Checklist de seguranca, ADR 0010 e relatorio `docs/test-reports/phase10-final-audit.md` consolidam a defesa tecnica.
- A execucao hospedada e a branch protection sao evidencias operacionais consultadas no GitHub, nao codigo da aplicacao.

## 9. Matriz resumida requisito por fase

| Requisito | Fase principal |
|---|---:|
| Ambiente Lando e repositorio reproduzivel | 1 |
| Entidades proprias sem node | 2 |
| Cadastro administrativo | 3 |
| Votacao no CMS | 4 |
| API manual sem JSON:API | 5 |
| Autenticacao e autorizacao | 6 |
| Unicidade, concorrencia e idempotencia | 2 e 7 |
| Cache | 7 |
| Logs e observabilidade | 7 |
| Frontend React/Next.js | 8 |
| Postman, dump e documentacao | 9 |
| Testes, warnings e CI | Todas; consolidacao na 10 |

## 10. Protocolo de conferencia entre fases

Ao terminar cada fase:

1. Marcar os itens concluidos neste arquivo.
2. Apresentar os arquivos criados ou alterados.
3. Informar os comandos de validacao executados.
4. Apresentar resultados de testes, lint e analise estatica.
5. Demonstrar manualmente o comportamento quando aplicavel.
6. Registrar riscos, pendencias ou desvios conhecidos.
7. Aguardar aprovacao expressa antes da proxima fase.

Formato do relatorio de fase:

```text
Fase:
Status:
Entregue:
Validacoes executadas:
Resultados:
Riscos ou pendencias:
Decisao solicitada:
```

## 11. Definition of Done global

O projeto somente estara concluido quando:

- Todos os requisitos funcionais estiverem implementados no CMS e/ou API conforme o escopo.
- Todas as regras forem aplicadas no backend, independentemente do frontend.
- A unicidade do voto estiver garantida pelo banco e comprovada sob concorrencia.
- Autenticacao, autorizacao e nao exposicao de resultados estiverem testadas.
- Cache e observabilidade estiverem implementados e verificaveis.
- Frontend estiver funcional e responsivo.
- Testes, lint, analise estatica, auditoria e builds estiverem verdes.
- Projeto subir em ambiente limpo apenas com as instrucoes do README.
- Dump, Postman, OpenAPI e documentacao estiverem presentes.
- Nao existirem erros, warnings conhecidos ou segredos versionados.
- Todas as decisoes importantes puderem ser explicadas com evidencias tecnicas.

## 12. Estado atual

| Fase | Status |
|---|---|
| 1 - Fundacao, ambiente e rastreabilidade | Concluida |
| 2 - Dominio, entidades e integridade | Concluida |
| 3 - Administracao Drupal | Concluida |
| 4 - Votacao no CMS | Concluida |
| 5 - API REST manual | Concluida |
| 6 - OAuth2 e seguranca | Concluida |
| 7 - Concorrencia, cache e observabilidade | Concluida |
| 8 - Frontend Next.js | Concluida |
| 9 - Documentacao e entrega | Concluida |
| 10 - CI e auditoria final | Concluida |

Estado final: codigo, ambiente, dump, contratos, documentacao e gates locais concluidos. O workflow `Required gate` acompanha a publicacao, e as protecoes da branch sao administradas no repositorio remoto.
