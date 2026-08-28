# Checklist final de seguranca

Estado verificado em 26/08/2026. Este checklist separa controles comprovados no
codigo dos controles que dependem da configuracao do repositorio ou do ambiente
de producao.

## Identidade, sessao e autorizacao

- [x] Votacao restrita a usuarios Drupal autenticados.
- [x] API aceita somente bearer token OAuth; cookie de sessao Drupal nao autentica `/api/v1/*`.
- [x] Authorization Code com PKCE S256, `state` e redirect URI exata.
- [x] Consumer publico sem client secret distribuido ao navegador.
- [x] Escopos de leitura, voto e resultado mapeados a permissoes distintas.
- [x] Access Control Handlers, access checker de rota e policies aplicam autorizacao no backend.
- [x] Tokens ficam no BFF/Redis; o navegador recebe somente identificador opaco assinado.
- [x] Cookie `__Host-`, Secure, HttpOnly e SameSite=Lax comprovado por E2E.
- [x] Logout remove sessao server-side e expira o cookie.

## Entrada, saida e fronteira HTTP

- [x] DTOs e Symfony Validator rejeitam payload, UUID e paginacao invalidos.
- [x] Problem Details normaliza falhas sem stack trace ou identificador interno.
- [x] Mutacoes BFF validam a origem exata.
- [x] CORS usa allowlist de origem exata, sem wildcard com credenciais.
- [x] Form API protege o fluxo Drupal contra CSRF.
- [x] CSP, HSTS, `nosniff`, frame-ancestors e Permissions-Policy configurados no Next.
- [x] Respostas privadas de voto e resultado pessoal usam `no-store`.
- [x] Imagens remotas sao limitadas a origens e caminhos conhecidos; hosts locais explicitos usam carregamento direto apenas no desenvolvimento/teste.

## Integridade, concorrencia e abuso

- [x] Unique key no banco garante um voto por pergunta/usuario.
- [x] Violacoes de integridade sao classificadas; erros de banco nao relacionados nao viram conflito falso.
- [x] `Idempotency-Key` e hash canonico distinguem replay de reutilizacao conflitante.
- [x] Voto e imutavel; pergunta votada nao pode ser apagada.
- [x] Opcao precisa pertencer a pergunta.
- [x] Flood limita leitura e escrita por usuario e rota, com `Retry-After`.
- [x] Cache usa contexts/tags; votos invalidam somente a pergunta afetada.
- [x] Metricas concorrentes usam incrementos atomicos em 16 shards, sem lock global ou descarte silencioso.

## Secrets, dados e privacidade

- [x] Chaves RSA ficam em volume externo ao repositorio.
- [x] `.env.local`, chaves, outputs de teste e dependencias geradas estao ignorados.
- [x] `scripts/check-delivery-hygiene.php` bloqueia `.module`, secrets literais e caminhos pessoais.
- [x] Dump sanitizado vem de clone isolado e nao contem votos, tokens, sessoes, watchdog, metricas ou tabelas de teste.
- [x] Collection e environment Postman exportados nao contem access token nem UUID de execucao.
- [x] Logs estruturados omitem token, payload e identificador pessoal.
- [x] `X-Request-ID` permite correlacao sem expor dados sensiveis.

## Dependencias e CI

- [x] `composer.lock` e `package-lock.json` versionam a resolucao de dependencias.
- [x] Composer e npm audit falham o gate quando encontram vulnerabilidades conhecidas.
- [x] GitHub Actions usam permissao global `contents: read`.
- [x] Actions externas estao fixadas por SHA completo e comentadas com a versao.
- [x] Workflow usa `pull_request`, nunca `pull_request_target`, e nao executa secrets reais.
- [x] Jobs possuem timeout e concorrencia cancela execucoes obsoletas.
- [x] Artefatos de falha usam somente dados mock, retencao de sete dias e nao incluem `.env` ou session store.
- [x] Composer e npm possuem auditoria de vulnerabilidades no CI e lockfiles versionados.

## Configuracao recomendada ao publicar no GitHub

- [ ] Exigir o check `Required gate` na branch principal.
- [ ] Exigir pull request e ao menos uma revisao antes do merge.
- [ ] Bloquear force push e exclusao da branch principal.
- [ ] Ativar secret scanning, push protection e alertas de vulnerabilidade quando disponiveis.
- [ ] Revisar e aprovar atualizacoes dos SHAs de Actions antes do merge.

Os cinco itens acima dependem das configuracoes do repositorio remoto e nao podem
ser aplicados por codigo local. Nenhum secret de producao e necessario para o CI.

## Controles de producao fora deste teste

- TLS e certificados emitidos por CA confiavel no proxy de borda.
- Rotacao e armazenamento das chaves RSA em secret manager ou KMS.
- Redis e MySQL privados, com autenticacao, backup, restore testado e criptografia.
- Observabilidade centralizada com retencao, alertas e acesso minimo.
- WAF/rate limit distribuido se houver mais de uma instancia Drupal.
- Politica de patching, SLO, plano de incidente e revisao periodica de acessos.
