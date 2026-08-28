# ADR 0004: Caso de uso de voto e visibilidade de resultados

- Status: aceito
- Data: 25/08/2026

## Contexto

O voto dentro do Drupal e a futura API precisam aplicar exatamente as mesmas invariantes. A interface nao pode ser a autoridade para autenticacao, disponibilidade, pertencimento da opcao, duplicidade ou visibilidade dos resultados. O formulario tambem contem estado especifico do usuario e token CSRF, portanto nao pode vazar por cache compartilhado.

## Decisao

- `CastVoteHandler` e o unico caso de uso responsavel por validar e persistir novos votos.
- A validacao ocorre em camadas: Form API limita valores permitidos e protege CSRF, o formulario valida a selecao carregada, o handler repete as invariantes e o banco mantem a chave unica final.
- `VotingAvailability` centraliza a configuracao global e o estado ativo da pergunta; `VotingRouteAccessCheck` exige usuario autenticado e disponibilidade na rota canonica.
- `QuestionRouteProvider` fornece `entity.nttdata_question.canonical` em `/voting/{nttdata_question}` sem transformar a rota publica em rota administrativa.
- `VoteResultVisibility` libera agregados somente quando a pergunta permite resultados e o usuario atual ja votou.
- `VoteResultsProvider` agrega contagens por repositorio e inclui opcoes inativas para preservar resultados historicos.
- O render array varia por usuario, depende de pergunta, listas de opcoes e votos e configuracao global, e possui `max-age: 0` por conter Form API/CSRF.
- Um `VoteCastEvent` e publicado apos persistencia e auditado pelo EventSubscriber sem registrar dados pessoais do eleitor.

## Consequencias

- CMS e API podem reutilizar o mesmo handler na Fase 5.
- Um POST adulterado e bloqueado antes da persistencia, mesmo que contorne a interface visivel.
- Requisicoes concorrentes continuam protegidas pela chave unica e sao traduzidas pelo handler em `DuplicateVoteException`.
- Resultados ocultos nao sao adicionados ao render array nem enviados ao navegador.
- Desativar a votacao bloqueia a rota publica sem afetar as rotas administrativas.
