# Guia de entrega e avaliacao

## Artefatos

- `.lando.yml`: Drupal 11, PHP 8.4, MySQL 8.4, Node 24 e Redis 8.
- `backend/`: dois modulos customizados e testes Drupal.
- `frontend/`: Next.js App Router, BFF, testes e Playwright.
- `config/sync/`: configuracao Drupal exportada.
- `database/nttdata-voting-demo.sql.gz`: dump sanitizado e compactado.
- `postman/`: collection v2.1, environment local e guia.
- `docs/openapi/`: contrato OpenAPI 3.1.
- `docs/adr/`: decisoes arquiteturais.
- `docs/requirements-traceability.md`: requisito, implementacao e evidencia.
- `.github/workflows/ci.yml`: jobs independentes e gate obrigatorio agregado.

## Instalacao limpa por configuracao

```bash
lando rebuild -y
lando project-setup
```

Esse caminho instala dependencias, cria o site com `config/sync`, gera secrets
somente fora do Git, provisiona OAuth e executa o seed idempotente.

## Instalacao limpa pelo dump

```bash
lando rebuild -y
lando db-import database/nttdata-voting-demo.sql.gz
lando project-setup
```

O segundo caminho demonstra que o dump entregue pode restaurar o site. O setup
detecta a instalacao, executa updates/config import sem apagar conteudo e
reconcilia OAuth e dados demonstrativos.

## Validacao do dump

```bash
lando database-validate
lando database-import-test
```

O primeiro comando inspeciona o arquivo. O segundo importa em um banco temporario
com nome fixo e validado, exige exatamente duas perguntas, seis opcoes com seis
imagens referenciadas e apenas as contas esperadas, confere a ausencia de votos,
tokens, sessoes, logs, metricas e tabelas de teste, e remove o banco temporario.

## Avaliacao funcional sugerida

1. Entrar no Drupal com `admin` e revisar perguntas, opcoes e configuracao global.
2. Entrar como `voter_demo` e votar em `/voting/{id}`.
3. Acessar o Next.js, autenticar, votar e conferir resultados.
4. Importar a collection e executar seus sete requests no Postman.
5. Rodar `lando drush nttdata-voting:diagnostics` com um Request ID observado.
6. Rodar `lando test` e `lando qa`.

## Verificacoes de entrega

```bash
lando openapi
lando test
lando qa
lando drush config:status
```

Antes de publicar no GitHub, confirme tambem que `.env.local`, chaves RSA,
tokens, relatorios gerados e caminhos pessoais continuam ignorados ou ausentes.

## Publicacao e CI

O workflow executa qualidade backend, PHPUnit com MySQL, frontend, OpenAPI, E2E
mock e E2E full-stack real em jobs independentes. O job `Required gate` falha se
qualquer bloco nao terminar com sucesso. Nenhum secret real e necessario.

Depois do primeiro push:

1. confirme a execucao verde em GitHub Actions;
2. proteja a branch principal exigindo `Required gate`;
3. habilite alertas de vulnerabilidade, secret scanning e push protection quando disponiveis;
4. revise as evidencias em `docs/test-reports/phase10-final-audit.md`;
5. revise os controles em `docs/security-checklist.md`.
