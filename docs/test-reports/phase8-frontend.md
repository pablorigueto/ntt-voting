# Relatorio da Fase 8: frontend Next.js

- Data: 26/08/2026
- Ambiente: Lando, Next.js 16.3.3, React 19, Node 24, Redis 8 e Chromium
- Viewports: desktop 1440x900 e Pixel 7

## Jornada E2E

| Cenario | Desktop | Mobile |
|---|---:|---:|
| Login OAuth, listagem, voto e resultado | aprovado | aprovado |
| Erro traduzido e tentativa novamente habilitada | aprovado | aprovado |
| Duplo envio produz uma unica requisicao | aprovado | aprovado |
| Tokens ausentes de local/session storage | aprovado | aprovado |
| Cookie Secure, HttpOnly e SameSite=Lax | aprovado | aprovado |
| Selecao da opcao por foco e teclado | aprovado | aprovado |
| Auditoria Axe sem violacoes detectadas | aprovado | aprovado |

Resultado: `4 passed`.

## Integracao real no Lando

Um usuario temporario, removido ao final, percorreu:

1. redirect do BFF para `/oauth/authorize` com challenge S256;
2. login e consentimento no Drupal;
3. callback HTTPS no Next e criacao de sessao opaca no Redis;
4. listagem e detalhe reais com duas opcoes;
5. voto real com status `201` e `X-Request-ID`;
6. atualizacao do detalhe com resultados;
7. logout `303`, remocao da sessao e limpeza do voto/usuario de QA.

## Qualidade automatizada

```text
ESLint: aprovado, sem warnings
TypeScript strict: aprovado
Vitest/Testing Library: 8 arquivos, 23 testes aprovados
Next production build: aprovado, sem warnings
npm audit completo: 0 vulnerabilidades
Install scripts: somente unrs-resolver 1.12.2 aprovado; 0 pendentes
Playwright no servico Node do Lando: 4 testes aprovados
Regressao Drupal: 50 testes e 943 assercoes aprovados em 35m29s
```

Um `lando rebuild -y` partindo da reinstalacao das dependencias foi aprovado. O
servico aguarda um marcador criado somente apos o `npm ci`, evitando que o Next.js
seja iniciado enquanto `node_modules` esta sendo substituido; os logs finais
registraram inicializacao limpa e o E2E foi repetido com `4 passed`.

O ESLint permanece na serie 9 porque `eslint-plugin-react`,
`eslint-plugin-import` e `eslint-plugin-jsx-a11y` ainda limitam seus peer ranges a
essa serie. O `npm ci` informa que ela saiu da janela de suporte, mas lint e
audit estao limpos; a migracao para ESLint 10 deve ocorrer quando essa cadeia
declarar compatibilidade, sem forcar peers inconsistentes.

O navegador interativo integrado nao possuia instancias disponiveis nesta
execucao. A validacao visual e funcional automatizada foi realizada em Chromium
real pelos dois projetos Playwright; a indisponibilidade da ferramenta foi
registrada, sem substituir a inspecao por outro controlador.
