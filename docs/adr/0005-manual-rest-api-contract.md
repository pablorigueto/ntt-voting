# ADR 0005 - API REST manual e contrato explicito

Status: aceito em 26/08/2026.

## Contexto

O sistema precisa expor perguntas, voto e resultados ao futuro frontend Next.js sem acoplar o dominio aos formatos internos das Content Entities. O fluxo externo deve aplicar exatamente as mesmas invariantes usadas no CMS e preparar uma fronteira estavel para OAuth2 na fase seguinte.

## Decisao

- O modulo `nttdata_voting_api` possui rotas manuais versionadas em `/api/v1` e nao depende de JSON:API nem de recursos do modulo REST.
- Todos os endpoints exigem usuario Drupal autenticado; permissoes separadas controlam leitura, voto e resultados.
- Controllers invocaveis apenas coordenam request DTOs, resolvers, caso de uso e response transformers.
- O Symfony Validator processa constraints declaradas por PHP Attributes nos DTOs imutaveis.
- Somente UUIDs publicos atravessam a fronteira. IDs numericos, autores, codigos administrativos e identificadores do votante nao sao serializados.
- Excecoes sao convertidas por `ApiExceptionSubscriber` em documentos `application/problem+json`, sem hooks e sem mensagens internas sensiveis.
- `CastVoteHandler` permanece como unica implementacao das invariantes de voto. Um `VoteRequestContext` acrescenta identidade idempotente sem criar uma regra paralela na API.
- Uma repeticao com a mesma chave e selecao retorna o voto original; reutilizar a chave com outra selecao ou votar novamente com uma nova chave retorna conflito.
- A listagem usa `page[offset]`, `page[limit]`, limite padrao 20 e limite maximo 50.
- O contrato executavel de referencia e OpenAPI 3.1 em `docs/openapi/nttdata-voting-v1.yaml`.

## Consequencias

O frontend recebe um contrato pequeno, previsivel e independente do schema Drupal. A API pode trocar a autenticacao por OAuth2 na Fase 6 sem alterar seus recursos. A semantica de concorrencia e idempotencia sera submetida a testes paralelos e endurecimento adicional na Fase 7.
