# ADR 0010: integracao continua e gate final

## Status

Aceita em 26/08/2026.

## Contexto

O projeto combina Drupal/PHP, MySQL, Next/Node, OpenAPI e Chromium. Um unico job
serial esconderia a origem das falhas e desperdicaria tempo, enquanto um CI que
dependesse do Lando ou de secrets locais reduziria portabilidade e seguranca.

## Decisao

- Separar o workflow em `backend-quality`, `backend-tests`, `frontend-quality`,
  `openapi` e `e2e`, consolidados pelo job `Required gate`.
- Executar BrowserTestBase contra PHP built-in server e MySQL 8.4 no runner.
- Usar Node 24 e PHP 8.4, alinhados ao Lando.
- Fixar todas as Actions por SHA completo e conceder apenas `contents: read`.
- Usar somente mocks e secrets de teste no E2E; nenhum secret do repositorio e necessario.
- Preservar diagnosticos por sete dias apenas quando um teste falha.
- Fixar Redocly no `package-lock.json`, eliminando download dinamico durante o gate.
- Executar auditor de higiene antes das analises e revisar explicitamente toda alteracao dos pins.
- Cancelar execucoes obsoletas da mesma ref e limitar o tempo de cada job.

## Consequencias

Falhas ficam isoladas e quatro blocos podem executar em paralelo ao PHPUnit. O
backend funcional continua deliberadamente mais demorado, pois usa instalacoes
Drupal reais. Composer/npm sao instalados em mais de um job, trocando algum
tempo de setup por diagnostico e paralelismo melhores.

O workflow precisa ser executado no GitHub depois do primeiro push para validar
a infraestrutura remota. Localmente, `actionlint` e `lando qa` comprovam a
semantica do arquivo e os mesmos comandos de qualidade.

## Alternativas rejeitadas

- Rodar Lando dentro do GitHub runner: adiciona Docker-in-Docker e acoplamento desnecessario.
- Um unico job: feedback lento e pouca localizacao de falhas.
- Actions apenas por tag: permite mudanca do codigo executado sem alteracao no repositorio.
- Secrets OAuth reais no CI: desnecessarios para os testes e ampliariam a superficie de risco.
- Baixar Redocly com `npx --yes` a cada run: menos deterministico que o lockfile.
