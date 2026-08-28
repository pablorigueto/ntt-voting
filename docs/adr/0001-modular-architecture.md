# ADR 0001 - Arquitetura modular Drupal e frontend desacoplado

- Status: aceito
- Data: 2026-08-25

## Contexto

O teste exige entidades proprias, API manual, separacao de responsabilidades, concorrencia, cache, seguranca e uma interface React desacoplada.

## Decisao

Manter o dominio no modulo `nttdata_voting` e a entrega HTTP no modulo `nttdata_voting_api`. O Next.js e um consumidor separado e nao replica regras de negocio.

O codigo customizado nao tera arquivos `.module`. Extensoes transversais utilizarao EventSubscribers, enquanto entidades, handlers, plugins, constraints e services tratarao suas responsabilidades especificas.

## Consequencias

- CMS e API compartilham a mesma regra de voto.
- O dominio pode ser testado sem controllers.
- A API pode evoluir de versao sem contaminar as entidades.
- Ha mais classes pequenas, compensadas por limites e nomes explicitos.
