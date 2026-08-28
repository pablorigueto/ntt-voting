# ADR 0007: Concorrencia, cache seletivo e observabilidade

- Status: aceito
- Data: 26/08/2026
- Atualizado: 28/08/2026 apos auditoria transacional e de integridade

## Contexto

O voto passa por leitura e gravacao separadas. Requisicoes concorrentes podem
observar a mesma ausencia antes que uma delas confirme a transacao. A API tambem
precisa reutilizar leituras sem servir opcoes obsoletas e permitir que uma falha
seja rastreada sem registrar bearer tokens ou dados pessoais.

## Decisao

- As chaves unicas (question_id, voter_id) e (voter_id, idempotency_key)
  permanecem como autoridade final sob concorrencia.
- Um lock cooperativo por pergunta e usuario reduz colisoes e logs de erro
  esperados sem bloquear votos de usuarios diferentes.
- `CastVoteHandler` limita-se a preflight, lock cooperativo e orquestracao. Um
  `VoteTransactionExecutor` separado possui a fronteira transacional, locks SQL,
  validacao da selecao, persistencia e classificacao de unique-key races.
- `VoteCastEvent` e emitido apenas para criacao e somente depois do commit;
  replays e transacoes revertidas nao publicam efeitos de dominio.
- Um contexto idempotente fornecido por chamador interno precisa corresponder ao
  hash da pergunta, opcao e eleitor atuais antes de adquirir qualquer lock.
- O caso de uso retorna CastVoteOutcome, portanto o status criado/replay nao e
  inferido por uma consulta antecipada no controller.
- Replay com o mesmo hash retorna o voto existente; reutilizacao da chave com
  outro payload e segundo voto com nova chave retornam conflitos distintos.
- Resultados usam uma consulta COUNT com GROUP BY option_id, apoiada pelo indice
  (question_id, option_id).
- Listagem e detalhe usam CacheableJsonResponse, max-age limitado e tags. As
  opcoes recebem tag por pergunta; o storage OO publica um evento apos uma
  gravacao confirmada e um subscriber invalida apenas a projecao afetada.
- Votos e resultados pessoais continuam private, no-store.
- Um subscriber de Kernel valida ou gera X-Request-ID, mede a duracao final,
  devolve o identificador e escreve log PSR-3 estruturado por canal.
- Metricas agregadas e limitadas usam uma tabela propria com chave
  rota/status/shard. Cada request escolhe deterministicamente um de 16 shards e
  executa incremento atomico; a leitura agrega total, status, rota, duracao
  media/maxima e ultimo request ID. Falha de telemetria nunca altera a resposta
  de negocio.
- drush nttdata-voting:diagnostics apresenta configuracao, totais, indices e
  metricas sem conter logica de coleta na classe do comando.

## Consequencias

- Uma corrida identica produz um 201 e replays 200, mas apenas uma linha.
- Listeners nunca observam um voto cuja transacao ainda possa ser revertida.
- Varios usuarios podem gravar em paralelo sem lock global da aplicacao.
- Alterar opcoes de uma pergunta nao expira os detalhes das demais.
- Os shards removem o lock global e evitam descarte silencioso sob concorrencia,
  mas continuam sendo diagnostico operacional bounded, nao uma plataforma de
  series temporais; producao pode exportar os mesmos eventos para APM/Prometheus.
- Request IDs fornecidos pelo cliente so sao aceitos no formato UUID, evitando
  injecao de conteudo arbitrario nos logs.

## Evidencias

- Functional test com conexoes HTTP assincronas para mesmo usuario e usuarios
  distintos.
- Kernel test que preserva o cache de outra pergunta ao alterar uma opcao.
- Unit tests da orquestracao pos-commit e validacao do contexto idempotente.
- Kernel tests de persistencia/idempotencia e de drop seletivo das foreign keys
  ao desinstalar cada entidade em MySQL real descartavel.
- Functional test que encontra o request ID no header, metricas e dblog.
- Functional test agrega exatamente 64 eventos e confere os 22 requests HTTP
  concorrentes sem perda de contagem.
- PHPCS, PHPStan nivel 8 e PHPUnit executados no gate da Fase 7.
