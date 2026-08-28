# Relatorio da Fase 9: documentacao e entrega reproduzivel

- Data: 26/08/2026
- Ambiente: Lando 3.26.9, Drupal 11.4.5, PHP 8.4, MySQL 8.4, Redis 8, Node 24 e Next.js 16.3.3
- Status: concluida

## Instalacao e dados demonstrativos

Um `lando rebuild -y` completo reinstalou as dependencias Composer e npm e
reiniciou todos os servicos. Em seguida, `lando project-setup` concluiu:

1. deteccao idempotente da instalacao Drupal;
2. updates de banco e importacao de configuration management;
3. preservacao ou geracao de chaves RSA fora do repositorio;
4. provisionamento do consumer OAuth publico com PKCE S256;
5. seed demonstrativo com um eleitor, duas perguntas e seis opcoes;
6. diagnostico final do modulo.

A repeticao do seed criou `0` usuarios, `0` perguntas e `0` opcoes. O teste
Kernel dedicado aprovou 22 assercoes, cobrindo criacao e repeticao segura.

`lando setup` pertence ao proprio Lando 3.26. O comando do projeto foi nomeado
`lando project-setup` para evitar colisao e tornar a intencao explicita.

## Dump sanitizado

O arquivo `database/nttdata-voting-demo.sql.gz` possui os dados necessarios para
avaliacao e exclui dados volateis ou sensiveis.

```text
lando database-validate: aprovado
lando database-import-test: aprovado
Dados demo: 1 eleitor, 2 perguntas e 6 opcoes
Ausentes: votos, access/refresh/auth codes, sessoes, watchdog e tabelas test*
```

O teste de importacao usa um banco temporario de nome fixo e validado, confere
as invariantes por SQL e remove esse banco ao final.

## Postman e contrato

A collection foi executada contra a API real com um access token OAuth obtido
por Authorization Code e PKCE. A credencial temporaria foi removida apos o
teste e os votos/tokens do usuario demonstrativo foram limpos do banco ativo.

| Evidencia | Resultado |
|---|---:|
| Requests executados | 7/7 |
| Scripts de teste | 14/14 |
| Pre-request scripts | 7/7 |
| Assercoes | 21/21 |
| Falhas | 0 |

Foram cobertos listagem, detalhe, voto com replay idempotente, resultado,
ausencia de token (`401`), paginacao invalida (`422`), ausencia da chave de
idempotencia (`422`), `X-Request-ID` e `X-Content-Type-Options: nosniff`.

O contrato OpenAPI 3.1 foi validado pelo Redocly sem erros ou warnings.

## Gate integral de qualidade

`lando qa` terminou com codigo de saida `0`:

```text
Composer validate: aprovado
Composer audit: 0 advisories
Arquivos .module: nenhum
PHPCS Drupal: 129/129 arquivos aprovados
PHPStan nivel 8: sem erros
PHPUnit: 51 testes, 965 assercoes, 42m21.906s
ESLint: aprovado
TypeScript strict: aprovado
Vitest/Testing Library: 8 arquivos, 23 testes aprovados
Next.js production build: aprovado
npm audit: 0 vulnerabilidades
OpenAPI/Redocly: valido
Playwright: 4 testes aprovados em desktop e mobile
```

## Saude operacional final

```text
Drupal: 11.4.5
Bootstrap: Successful
Database: Connected
Config sync: sem diferencas
Redis: PONG
Frontend /login: 200
Frontend /questions sem sessao: 307
Logs recentes do Node: sem error, fatal, unhandled ou module-not-found
```

O watchdog do banco ativo preserva erros antigos de comandos diagnosticos
`drush php:eval` malformados e warnings transitorios de Twig durante o rebuild.
Os eventos mais recentes da API correspondem aos cenarios negativos esperados
da collection (`401` e `422`), e o dump de entrega nao inclui `watchdog`.

O `curl` nativo do Windows nao reconheceu a CA local do Lando; somente os smokes
HTTPS locais por CLI usaram `--insecure`. Os fluxos Playwright continuaram em
HTTPS e validaram os atributos de seguranca do cookie.

O `npm ci` pode informar que o ESLint 9 saiu da janela de suporte. A serie 10 nao
foi forcada porque plugins atuais ainda limitam seus peer ranges a serie 9;
lint e auditoria de dependencias permanecem verdes. A decisao ja esta registrada
no relatorio da Fase 8.

## Artefatos de entrega

- `README.md`: instalacao, jornada, API, comandos e seguranca.
- `docs/architecture.md`: arquitetura e fronteiras.
- `docs/delivery.md`: checklist de avaliacao.
- `docs/demo-credentials.md`: contas locais demonstrativas.
- `docs/troubleshooting.md`: problemas conhecidos e recuperacao.
- `docs/requirements-traceability.md`: requisitos e evidencias.
- `docs/adr/0009-reproducible-delivery-and-sanitized-dump.md`: decisoes da fase.
- `postman/`: collection, environment e instrucoes da CLI oficial.
- `database/nttdata-voting-demo.sql.gz`: dump demonstrativo sanitizado.

## Pendencias

Nenhuma pendencia funcional da Fase 9. CI, checklist final de seguranca e ensaio
da demonstracao pertencem a Fase 10 e nao foram iniciados sem aprovacao.
