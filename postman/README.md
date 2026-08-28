# Postman

## Execucao interativa

1. Importe a collection e o environment local desta pasta.
2. Selecione `NTT DATA Voting - Local`.
3. Na collection, abra **Authorization**, habilite **Authorize using browser** e
   use **Get New Access Token**.
4. Autentique como `voter_demo` e aprove os tres escopos.
5. Use o token obtido e execute a collection na ordem exportada.

O cliente `nttdata-next` e publico: mantenha client secret vazio. O callback e
`https://oauth.pstmn.io/v1/browser-callback`, e o fluxo usa Authorization Code
com PKCE S256. Confie a CA local do Lando; nao troque HTTPS por HTTP.

## O que a collection valida

- Listagem paginada e selecao automatica de pergunta com resultados visiveis.
- Detalhe e selecao automatica da primeira opcao.
- Voto `201` ou replay idempotente `200`.
- Resultado permitido pela policy da pergunta.
- Resposta `401` sem bearer token.
- Respostas `422` para paginacao e voto invalidos.
- `X-Request-ID` correlacionado em todas as respostas.
- `X-Content-Type-Options: nosniff` em todos os cenarios.

Uma execucao completa possui sete requests e 21 asserts. A chave
`postman-vote-0001` permite repetir a mesma selecao com replay seguro. Se o
usuario escolher outra opcao depois de votar, a regra de um voto por pergunta
retornara conflito por design.

## Execucao por CLI

O Postman CLI nao realiza o login OAuth interativo. Obtenha um access token pela
interface e salve-o em um arquivo temporario, fora do Git e sem quebra de linha:

```bash
lando postman-test --token-file=/app/tmp/access-token.txt
```

O arquivo deve ser um caminho visivel dentro do servico Node. Remova-o depois da
execucao. O environment exportado mantem `access_token`, `question_uuid` e
`option_uuid` vazios para impedir vazamento de credenciais e dados de uma rodada.

Use o Request ID de qualquer resposta em:

```bash
lando drush nttdata-voting:diagnostics
```

Tokens com escopo incompleto retornam `403`; chamadas sem token retornam `401`.
