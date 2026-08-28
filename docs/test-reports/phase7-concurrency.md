# Relatorio da Fase 7: concorrencia e observabilidade

- Data: 26/08/2026
- Ambiente: Lando, Drupal 11.4.5, PHP 8.4 e MySQL 8.4
- Teste: `VotingApiTest::testConcurrentVoteRequestsPreserveIntegrity`
- Transporte: conexoes HTTP assincronas independentes com bearer tokens OAuth2

## Cenario 1: mesmo usuario

Duas requisicoes foram iniciadas em paralelo para a mesma pergunta, opcao,
conta Drupal e `Idempotency-Key`.

| Verificacao | Resultado |
|---|---|
| Status HTTP | um `201` e um `200` |
| Replay | `false` na criacao e `true` no replay |
| Identidade | mesmo UUID de voto nas duas respostas |
| Persistencia | exatamente um voto agregado |
| Correlacao | cada `X-Request-ID` retornou na conexao de origem |

## Cenario 2: usuarios distintos

Tres usuarios autenticados enviaram votos simultaneos para a mesma pergunta.

| Verificacao | Resultado |
|---|---|
| Status HTTP | tres respostas `201` |
| Persistencia | tres votos agregados, sem perda |
| Correlacao | tres request IDs preservados |
| Contencao | lock separado por pergunta e usuario |

## Resultado automatizado

```text
OK (1 test, 108 assertions)
Time: 02:44.539
```

O Kernel test de cache confirmou que alterar uma opcao invalida a tag da sua
pergunta e preserva a entrada de outra pergunta. O Functional test de leitura
confirmou max-age `300`, tags de listagem/detalhe, request ID no response,
metricas no State API e o mesmo identificador persistido no `dblog`.

A regressao final `composer qa` aprovou 124 arquivos no PHPCS, PHPStan nivel 8
e 50 testes com 940 assercoes em 34m07s, sem warnings ou deprecacoes.
