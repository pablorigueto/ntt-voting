# Matriz de rastreabilidade

Estado consolidado das Fases 1 a 10. Cada requisito aponta para implementacao
versionavel e para uma evidencia automatizada ou operacional reproduzivel.

| ID | Requisito | Implementacao | Evidencia |
|---|---|---|---|
| R01 | Pergunta com identificador unico | `Question`, UUID e `code` unico | `VotingEntityIntegrityTest`, `VotingAdministrationTest` |
| R02 | Opcoes com imagem, titulo e descricao | `QuestionOption`, image field e seis assets demo acessiveis | Kernel, Functional, dump e E2E real |
| R03 | Exibicao de resultados configuravel | `show_results` e `VoteResultVisibility` | CMS/API Functional e Postman results |
| R04 | Desabilitar toda a votacao | `nttdata_voting.settings`, availability e access checker | ConfigForm, CMS e API Functional |
| R05 | Votar no CMS | Form API e `CastVoteHandler` compartilhado | `VotingCmsFlowTest` |
| R06 | Um voto por usuario/pergunta | Unique key no MySQL e tratamento atomico | Kernel e concorrencia HTTP |
| R07 | Listar perguntas pela API | Controller/DTO/transformer manual e paginacao limitada | `VotingApiTest`, OpenAPI e Postman |
| R08 | Consultar pergunta por UUID | Resolver ativo e detail transformer | `VotingApiTest`, OpenAPI e Postman |
| R09 | Registrar voto pela API | `VoteController`, DTO, Validator e handler central | Functional, concorrencia e Postman |
| R10 | Resultados conforme policy | Results controller e provider central | CMS/API Functional e Postman |
| R11 | API sem JSON:API | Rotas/controllers/DTOs customizados | Modulo JSON:API ausente e Functional |
| R12 | Nao utilizar node no dominio | Tres Content Entities e tabelas proprias | Schema Kernel; nenhuma dependencia de node |
| R13 | Ambiente Lando | Drupal/PHP/MySQL/Node/Redis pinados em `.lando.yml` | Rebuild e health checks |
| R14 | Dump do banco | Clone isolado, sanitizacao e substituicao atomica | `database-validate` e importacao com invariantes exatas |
| R15 | Documentacao minima | README, arquitetura, OpenAPI, ADRs e guias | Revisao da Fase 9 e delivery checklist |
| R16 | Collection Postman | Sete requests, scripts e environment sem token | Postman CLI: 7 requests e 21 asserts |
| R17 | Alto volume concorrente | Unique/FK fisicas, transacoes, row locks e idempotencia | 20 usuarios HTTP e `phase7-concurrency.md` |
| R18 | Observabilidade | Request ID, PSR-3 e 16 shards atomicos de metricas | Functional exato/concorrente e diagnostics |
| R19 | Interface React desacoplada | Next App Router, BFF e paginacao server-side | Build, Vitest, 4 E2E mock e E2E real |
| R20 | Sem erros ou warnings | Comandos unificados e policies de dependencias | `lando qa` e relatorios das Fases 8/9 |
| R21 | Identificar usuario da API | Simple OAuth Authorization Code + PKCE S256 | OAuth Functional, smoke real e Postman |
| R22 | Menor privilegio | Tres escopos mapeados a permissoes distintas | Token read-only recebe 403 em mutacao |
| R23 | Proteger secrets e fronteira web | Chaves externas, Redis, cookie `__Host-`, CORS/origin | Scan, E2E e smoke OAuth real |
| R24 | Limitar abuso | Flood por usuario, rota e tipo de operacao | Functional de 429 e `Retry-After` |
| R25 | Evitar envio acidental duplicado | Lock imediato e idempotency key por tentativa | Component test e duplo clique E2E |
| R26 | Interface responsiva e acessivel | HTML semantico, aria-live, foco, skeleton e CSS | Desktop, Pixel 7 e Axe |
| R27 | Dados demonstrativos reproduziveis | Seeder idempotente, imagens empacotadas e reparo de files | Kernel: 58 asserts e dump importado |
| R28 | Instalacao explicavel do zero | Build steps e `lando project-setup` idempotente | Setup real e `docs/delivery.md` |
| R29 | CI reproduz o gate local | Jobs PHP, Node, OpenAPI, E2E mock/real e gate agregado | Workflow e relatorio final de auditoria |
| R30 | Entrega segura e defensavel | Auditor de higiene, checklist e relatorio consolidado | `security-checklist.md` e `test-reports/phase10-final-audit.md` |

## Evidencias consolidadas

- Backend: PHPCS, PHPStan nivel 8 e PHPUnit Unit/Kernel/Functional.
- Frontend: ESLint, TypeScript strict, Vitest/Testing Library, build e Playwright.
- Contratos: OpenAPI 3.1 no Redocly recomendado e collection no Postman CLI.
- Persistencia: dump gzip inspecionado e importado em banco temporario isolado.
- Operacao: config sync sem diferencas, Redis, health checks e diagnostico Drush.
- Higiene: nenhum `.module`, token, chave privada ou caminho pessoal na entrega.
- CI: Actions fixadas por SHA, permissao read-only, auditorias de lockfile e gate agregado.
