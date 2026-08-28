# ADR 0003: Administracao, ciclo de vida e arquivos

- Status: aceito
- Data: 25/08/2026

## Contexto

A administracao precisa permitir o cadastro de perguntas e opcoes sem misturar regras de negocio com formularios Drupal. Votos ja registrados nao podem ser removidos por uma acao administrativa acidental, e imagens enviadas por usuarios privilegiados precisam passar pelas validacoes nativas de arquivo e imagem.

## Decisao

- Content Entity Forms e List Builders ficam restritos a adaptar a interface administrativa.
- Access Control Handlers aplicam permissoes granulares e consultam repositorios para bloquear exclusoes de conteudo votado.
- `QuestionLifecycleManager` arquiva perguntas e publica um evento de dominio; `VotingAuditSubscriber` registra arquivamentos e alteracoes da configuracao global.
- `VotingContentDeletionManager` centraliza exclusoes, remove opcoes sem votos na mesma transacao da pergunta e repete a verificacao de integridade no momento da operacao.
- Opcoes usam o field type `image` do Drupal, com extensoes permitidas, limite de 5 MB, resolucao entre 64x64 e 1920x1920 e texto alternativo obrigatorio.
- O codigo customizado permanece sem arquivos `.module`; integracoes transversais usam eventos e subscribers.

## Consequencias

- Formularios e controllers continuam pequenos e nao duplicam regras de exclusao ou arquivamento.
- A interface omite a operacao de exclusao quando ja existem votos, enquanto o servico protege contra chamadas diretas e condicoes de corrida entre verificacao de acesso e submissao.
- Perguntas arquivadas e votos permanecem disponiveis para relatorios futuros.
- Arquivos invalidos sao rejeitados antes da persistencia e imagens aceitas mantem metadados de acessibilidade.
- A configuracao global fica exportavel e pode ser promovida entre ambientes.
