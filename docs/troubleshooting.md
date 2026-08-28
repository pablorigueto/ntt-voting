# Troubleshooting

## `lando setup` nao inicializa o projeto

`lando setup` e reservado pelo Lando 3.26 para configurar o proprio CLI. Use:

```bash
lando project-setup
```

## Um comando novo nao aparece

Toolings e eventos sao cacheados pelo Lando:

```bash
lando --clear
lando
```

## HTTPS local nao e confiavel

Confie a CA local do Lando no sistema operacional. Nao substitua os callbacks
OAuth ou o CORS por HTTP como contorno.

## O par de chaves OAuth esta incompleto

O setup se recusa a sobrescrever apenas uma chave. Verifique o diretorio
`../nttdata-voting-secrets/oauth/`, remova ou recupere o par incompleto de forma
consciente e execute novamente:

```bash
lando oauth-keys
lando project-setup
```

## `SESSION_SECRET` invalido

O setup gera automaticamente um valor quando o arquivo nao existe ou ainda usa
o placeholder. Um valor personalizado curto nao e sobrescrito silenciosamente.
Defina pelo menos 32 caracteres em `frontend/.env.local`.

## OAuth ou Postman retorna 401/403

- Confirme o usuario `voter_demo` ativo.
- Execute `lando drush nttdata-voting:oauth-setup`.
- Solicite um token novo com os tres escopos.
- Mantenha o client secret vazio.
- Nao reutilize access tokens expirados ou exporte tokens no environment JSON.

## Voto retorna 200, 409 ou 422

- `201`: voto criado.
- `200` com `Idempotency-Replayed: true`: replay identico e seguro.
- `409`: o usuario ja votou ou reutilizou a chave para outro payload.
- `422`: payload, paginacao ou header obrigatorio invalido.

O seed e idempotente e nao apaga votos. Para uma demonstracao totalmente nova,
importe novamente o dump sanitizado.

## Diagnostico operacional

```bash
lando drush nttdata-voting:diagnostics
lando logs -s appserver --tail 200
lando logs -s node --tail 200
lando redis-cli ping
lando drush config:status
```

Envie um `X-Request-ID` UUID para correlacionar a resposta com os logs e as
metricas agregadas.

## Ambiente inconsistente depois de alterar `.lando.yml`

```bash
lando rebuild -y
lando project-setup
```

O rebuild preserva o banco. Para validar a entrega em isolamento, siga o roteiro
de `docs/delivery.md`.

## Next responde 500 depois de alterar dependencias

Nao substitua `node_modules` enquanto o processo `next dev` esta compilando. Se
isso ocorrer, a instalacao pode terminar corretamente, mas o processo antigo
mantem referencias para arquivos removidos e registra `Module not found`.

Desenvolvimento, build e E2E usam caches separados: `.next-dev`, `.next`,
`.next-e2e` e `.next-full-stack`. Assim, `lando qa` pode construir a aplicacao
sem apagar os artefatos do servidor de desenvolvimento.

No fluxo normal, use `lando rebuild -y`: o build instala dependencias antes do
marcador que libera o Next. Se um `npm ci` manual ja foi executado, reinicie o
ambiente depois que ele terminar:

```bash
lando restart
```

Se o processo foi interrompido durante uma escrita e o Turbopack ainda acusar
cache inconsistente, pare o ambiente, remova somente `frontend/.next-dev` e
inicie novamente. Esse diretorio contem apenas artefatos gerados.

Confirme `/login` com status 200 e verifique somente os logs posteriores ao
restart. Nao trate os erros anteriores a reinicializacao como falhas novas.
