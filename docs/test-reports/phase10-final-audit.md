# Relatorio da Fase 10: auditoria final consolidada

- Data da revisao final: 28/08/2026
- Ambiente: Lando 3.26.9, Drupal 11.4.5, PHP 8.4.22, MySQL 8.4, Redis 8, Node 24 e Next.js 16.3.3
- Status: codigo, entrega local e workflow hospedado concluidos

## Resultado executivo

Todos os requisitos funcionais, de seguranca, concorrencia, qualidade e entrega
foram rechecados depois das correcoes da auditoria. Nao ha arquivo `.module` nos
modulos customizados. O caso de uso de voto separa orquestracao e executor
transacional; imagens de seed possuem provisionador proprio; a fronteira HTTP
distingue API de votacao/CORS de todos os endpoints JSON protegidos; e o catalogo
relacional permite manutencao seletiva das foreign keys.

O gate final foi executado em blocos isolados para evitar que as suites Drupal
compartilhassem tabelas Simpletest. Todos os blocos terminaram com codigo zero.

## Evidencias finais

| Gate | Resultado |
|---|---|
| Higiene da entrega | aprovado |
| Composer validate/audit | valido; zero advisories |
| Estrutura Drupal | zero arquivos `.module` |
| PHPCS | 178/178 arquivos |
| PHPStan | nivel 8, zero erros |
| PHPUnit total | 121 testes, 2.038 assercoes |
| Isolamento PHPUnit | zero databases, usuarios ou tabelas `test*` residuais |
| npm audit | zero vulnerabilidades |
| ESLint + TypeScript strict | aprovados |
| Vitest/Testing Library | 18 arquivos, 56 testes |
| Next.js production build | aprovado |
| OpenAPI 3.1/Redocly | valido, sem warnings |
| Redis namespace helper | 2 testes; canario externo preservado |
| Playwright mock | 8 testes desktop/mobile |
| Playwright full-stack | 1 jornada real aprovada |

Os testes de interface incluem respostas deliberadamente retidas para comprovar
que login, abertura da votacao e voto exibem feedback antes da conclusao da
rede. O primeiro dos quatro cenarios Playwright agora percorre essas tres
transicoes sob atraso em desktop e mobile. A abertura preserva um link real com
prefetch e fallback, bloqueia repeticoes antes de `router.push()`, nao intercepta
cliques modificados e limpa a trava quando a pagina volta pelo bfcache. O voto
permanece bloqueado e visivelmente ocupado ate a atualizacao server-side
terminar; os estados pendentes foram analisados com Axe.

O E2E full-stack cria um eleitor Drupal novo pela interface administrativa,
autentica pelo Authorization Code com PKCE, percorre o BFF Next/Redis, carrega a
imagem real da opcao, vota nas duas perguntas, recarrega o estado confirmado,
confere resultados visiveis/ocultos e executa Axe. Tambem verifica CSP com nonce,
cookie seguro, ausencia de tokens no browser, revogacao back-channel e logout
front-channel CSRF-protected com `303`. O teardown final comprovou zero usuarios,
votos, tokens ou sessoes orfas de E2E e Redis com `DBSIZE=0`.

## Integridade e concorrencia

- Chaves estrangeiras fisicas e constraints unicas protegem votos, perguntas e opcoes.
- O catalogo relacional faz preflight de orfaos e permite manutencao seletiva por tabela sem remover constraints alheias.
- O caminho de voto adquire locks de linha e distingue pergunta ausente, opcao ausente e relacao invalida.
- A orquestracao do caso de uso possui apenas cinco dependencias; a transacao e executada por um componente dedicado.
- O hash do contexto valida a selecao efetiva e o evento de dominio so e publicado depois do commit, nunca em replay idempotente.
- A corrida funcional usa 20 eleitores OAuth simultaneos: uma criacao, 19 replays e uma unica linha de voto.
- O mesmo teste exige contadores exatos: 22 requests, 1 resposta 200 e 21 respostas 201.
- Metricas usam 16 shards MySQL com incrementos atomicos, sem lock global e sem escrita perdida silenciosamente.
- Perguntas com historico sao arquivadas; conteudo referenciado por voto nao pode ser removido.
- O kill switch global e relido sob lock dentro da mesma transacao do voto, bloqueando novas gravacoes sem ocultar leitura permitida.

## Seguranca e limites

- Apenas usuarios Drupal autenticados podem votar; OAuth exige escopos por operacao.
- O consumer Next e publico, usa PKCE S256 e nao possui client secret.
- Access e refresh tokens permanecem no Redis; o browser recebe somente cookie opaco `__Host-`, assinado e `HttpOnly`.
- O refresh de sessao, inclusive depois de um access token rejeitado pelo Drupal, usa singleflight e lock distribuido para impedir corridas de token.
- Revogacao back-channel e logout front-channel removem a sessao, revogam tokens e validam CSRF e destino por allowlist.
- A fronteira HTTP separa a API publica de votacao dos demais endpoints JSON protegidos; CORS fica restrito a `/api/v1`, enquanto erros, headers, observabilidade e limites cobrem toda a superficie protegida.
- Limites anonimos e autenticados sao independentes, reduzindo abuso antes e depois da autenticacao.
- O BFF autentica antes de consumir o corpo e limita o payload pelo tamanho real em bytes.
- Trusted Hosts rejeitou host arbitrario com HTTP 400.
- O Next retornou CSP por request com nonce e `strict-dynamic`, alem de HSTS, Permissions Policy e `nosniff`; em `next start`, `script-src` nao contem `unsafe-inline` nem `unsafe-eval`.
- PHP nao expoe versao e o Apache publica apenas o nome do servidor.
- Nenhum segredo real, caminho pessoal, artefato temporario ou dump nao autorizado passou no auditor de higiene.

## Dump, imagens e reprodutibilidade

O arquivo `database/nttdata-voting-demo.sql.gz` foi criado a partir de um clone
isolado, validado estaticamente e importado em um banco temporario descartavel.

Invariantes comprovadas na importacao:

- 2 perguntas, 6 opcoes e o eleitor `voter_demo` ativo;
- 6 referencias de imagem com texto alternativo e 6 registros `file_managed`;
- nenhum usuario inesperado;
- zero votos, metricas, tokens OAuth, sessoes e logs;
- zero tabelas `test*`.

SHA-256 do dump auditado:
`11CEE19E98E231A151EC673D3ACB16D9E215BEBC64A7B445FA03678F64052DB1`.

O seed e idempotente e tambem restaura os seis arquivos publicos versionados se
o avaliador importar somente o banco. A listagem Next possui paginacao
server-side de 12 itens, URLs canonicas e redirecionamento de paginas invalidas.

## Saude do ambiente

```text
Drupal bootstrap: Successful
Database: Connected
Config sync: sem diferencas
Database updates: nenhum pendente
Redis: PONG
Trusted Host arbitrario: HTTP 400
Estado demo final: votacao global ativa, 2 perguntas ativas e 0 votos
Telemetria da API: 74 requests; 67 respostas 2xx, 7 respostas 4xx e 0 respostas 5xx
Residuos de teste: 0 usuarios E2E, votos, tokens ou sessoes orfas
Isolamento: 0 databases, usuarios ou tabelas test*; Redis DBSIZE=0
```

Os dois registros locais de severidade Error foram inspecionados: ambos sao
`ParseError` de comandos `drush php:eval` malformados usados durante o proprio
diagnostico, e nao falhas da aplicacao ou da API. Eles foram preservados para
manter a trilha de auditoria; a telemetria confirma zero respostas 5xx. O dump
entregue exclui integralmente o watchdog.

## Integracao continua

O workflow separa qualidade backend, testes Drupal/MySQL, frontend, OpenAPI,
Playwright mock e Playwright full-stack. Os dois jobs de navegador provisionam
Redis real, e o job `Required gate` consolida todos os resultados. Os gates
equivalentes foram executados localmente. As execucoes hospedadas da branch
`main` consolidam os seis jobs no `Required gate`.

## Publicacao no GitHub

Controles que nao ficam representados apenas pelo codigo devem ser conferidos na
plataforma depois da publicacao:

1. observar a execucao hospedada da branch `main`;
2. confirmar o status consolidado `Required gate`;
3. exigir o status `Required gate` na branch principal;
4. habilitar secret scanning, push protection e alertas de vulnerabilidade no repositorio.

Esses controles dependem do estado remoto e complementam o aceite local
registrado neste relatorio.
