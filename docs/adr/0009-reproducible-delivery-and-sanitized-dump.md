# ADR 0009: entrega reproduzivel e dump sanitizado

## Status

Aceita em 26/08/2026.

## Contexto

A avaliacao exige ambiente Lando, documentacao, dados demonstrativos, collection
Postman e dump importavel. Uma copia direta do banco de desenvolvimento poderia
conter sessoes, tokens OAuth, logs, telemetria, votos de teste e tabelas residuais
do Simpletest. Secrets RSA e o secret da sessao Next tambem nao podem fazer parte
do repositorio.

O Lando 3.26 reserva `lando setup` para a instalacao da propria ferramenta. Um
tooling de projeto com o mesmo nome aparece na descoberta, mas nao recebe a
execucao.

## Decisao

- A inicializacao do projeto usa `lando project-setup`, um nome sem colisao com o
  CLI. O comando e idempotente e preserva conteudo existente.
- Composer e npm sao instalados pelos build steps dos respectivos servicos.
- `frontend/.env.local` e criado localmente com um secret aleatorio e permanece
  ignorado pelo Git.
- Chaves RSA sao geradas em um diretorio irmao montado somente no appserver.
- `nttdata-voting:seed-demo` cria apenas registros ausentes com codigos estaveis.
- O dump entregue conserva schema e dados demonstrativos, mas exporta somente a
  estrutura de votos, sessoes, tokens, logs, cache, filas, flood e telemetria
  volatil; tabelas `test*` sao totalmente excluidas.
- A exportacao escreve primeiro em arquivo temporario, valida o gzip e somente
  entao substitui atomicamente o artefato final.
- Um teste importa o dump em `nttdata_voting_dump_verify`, valida invariantes e
  remove exatamente esse banco temporario.
- `lando test` e `lando qa` usam eventos para atravessar appserver e Node. Isso
  preserva o comando unico e evita uma falha do tooling multi-servico no Windows.

## Consequencias

A instalacao pode partir tanto de configuration management + seed quanto do dump
compactado. O avaliador recebe dados previsiveis sem tokens, sessoes ou historico
de votos. Credenciais demonstrativas continuam publicas por definicao e jamais
devem ser reutilizadas fora do ambiente local.

A exportacao nao e um backup de producao: seu objetivo e exclusivamente tornar a
avaliacao local reproduzivel e segura.
