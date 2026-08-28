# ADR 0002: Integridade, imutabilidade e concorrencia do voto

- Status: aceito
- Data: 25/08/2026

## Contexto

O sistema permite um unico voto por usuario autenticado em cada pergunta. Duas requisicoes concorrentes podem observar a ausencia do voto antes de tentar grava-lo, portanto uma verificacao apenas em PHP nao garante a regra. A API tambem precisara repetir com seguranca uma requisicao cujo resultado tenha sido perdido pelo cliente.

## Decisao

- `Vote` e uma Content Entity imutavel depois da primeira persistencia.
- A chave unica de banco `(question_id, voter_id)` e a autoridade final contra voto duplicado.
- A chave unica `(voter_id, idempotency_key)` impede que a mesma chave seja usada para criar dois votos pelo mesmo usuario.
- O hash SHA-256 canonico do request e persistido para diferenciar repeticao identica de reutilizacao conflitante da chave.
- A constraint `OptionBelongsToQuestion` valida a invariante entre as referencias antes da persistencia.
- Repositorios oferecem consultas expressivas, mas nao substituem as constraints do banco.
- A camada de aplicacao da API traduzira violacoes de unicidade concorrentes em respostas idempotentes ou `409 Conflict`.

## Consequencias

- A correcao nao depende da ordem das requisicoes nem de lock em memoria.
- Checagens antecipadas continuam uteis para mensagens claras, mas o fluxo deve tratar a excecao do banco.
- Alterar um voto exige uma decisao de produto explicita e uma nova operacao; salvar novamente a entidade existente e bloqueado.
- Exclusoes administrativas continuam possiveis para manutencao autorizada e devem ser auditadas em fase posterior.
