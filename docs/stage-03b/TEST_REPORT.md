# Relatório de testes

23/12/2026. Baseline Stage 03.A.1 aprovada: 3 testes/7 assertions. Marcos A/B/C realizados incrementalmente. Resultado final `composer check` PHP 8.4.20: validate strict, platform requirements, audit locked (nenhum advisory conhecido), lint 23 PHP, PHPCS, PHPStan nível 5, PHPUnit 8 testes/88 assertions, exit 0. PHP 8.3.30: plataforma, lint 23 arquivos e Unit/Contract 6 testes/84 assertions, exit 0. PHPCBF corrigiu formatação, comentários e exceções pontuais foram registrados no código para cookies em rota não cacheável, state OIDC como anti-CSRF, secret file local, processo CLI de testes, PHP puro em suíte independente. PHPStan recebeu stub WP 7.2.0 dev e uma anotação específica para tipo Psalm upstream que PHPStan interpreta como array vazio; testes reais da API complementam. Sem supressão geral de qualidade. Runtime reconstruído pelo comando existente.

| Caso Stage 02 | Estado | Evidência / restante |
|---|---|---|
| P01 | PASS | DDEV, WP HTTP 200, discovery/JWKS reais WP HTTP API, isolamento, lock e HTTPS |
| P02 | BLOCKED | Contrato OIDC positivo/negativos passou (RS256 efêmero, invalid claims/signature, nonce ausente, none, RS384, token ausente); autenticação real com Keycloak não executada por falta de segredo local |
| P03 | BLOCKED | Política de issuer/subject não autorizado nega em integração; login Keycloak real Bob pendente |
| P04 | BLOCKED | Escopo errado nega, role/caps subscriber obrigatórias; Alice login E2E pendente |
| P05 | BLOCKED | ID preservado e sujeito desconhecido negado; alteração de perfil real e colisão Keycloak pendentes |
| P06 | PASS | Nenhum provisionamento no callback; integração consulta somente conta existente e nega identidade desconhecida. Opt-in deliberadamente fora do Stage 03.B |
| P07 | BLOCKED | Duas sessões reais WP, revogação, cookie inválido, stale epoch negado e usuário preservado demonstrados via CLI; dois browsers pendentes |
| P08 | BLOCKED | Login nativo independente real funciona, gerido negado, availability de Application Passwords false; REST/XML-RPC/AJAX/browsers completos pendentes |
| P09 | BLOCKED | Block dominante, grant simples rejeitado, reativação explícita, stale epoch negado; concorrência real e evento externo não testados |
| P10 | BLOCKED | TTL determinístico, JWKS indisponível nega, nenhum efeito em independente. Falha real de fonte/cache, concorrência e browser não executados |
| P14 | BLOCKED | Audit agrupa eventos mínimos, sem token/código/segredo nos campos, form_post evita query do code. Inspeção de logs do fluxo real pendente |
| P16 | PASS | Composer validate, check-platform-reqs, audit, lint, PHPCS, PHPStan, PHPUnit verdes |
| P19 | BLOCKED | Discovery/JWKS HTTPS WP e rejeição de destino não aprovado, rotação/falha simuladas por key ID; rotação real IdP e conformance completa pendentes |

P11–P13, P15, P17, P18, P20 NOT RUN, fases posteriores conforme Stage 02. Nenhum critério foi marcado PASS integral quando falta parte crítica.

## Comandos

`git status --short`, AGENTS quando existente, revisão documental, `composer check` baseline e final; `composer show --all php-stubs/wordpress-stubs`, `composer require --dev php-stubs/wordpress-stubs:^7.2 --no-interaction`, `composer build-runtime`; `vendor/bin/phpunit --testsuite Contract`, `--testsuite Integration`, `php8.3 vendor/bin/phpunit --testsuite Unit,Contract`; `vendor/bin/phpcs -s`, `vendor/bin/phpcbf`, `vendor/bin/phpstan analyse --no-progress`; `php8.3 .tools/composer check-platform-reqs`, `php8.3 -l`; `wp corporate-sso setup`, `wp user create ... --role=subscriber --porcelain` para quatro fixtures, `wp user meta update` para três geridas; `wp eval` consulta agregada de audit, `curl` discovery/login e callback GET/POST sem state, `git check-ignore`, `git diff --check`. Callback GET e POST inválido retornaram 302 ao login, início sem segredo 302 erro genérico, WP login HTTP 200, botão presente. Consulta de administração local bootstrap com credencial já existente retornou HTTP 400, sem token/segredo em saída. Não houve autenticação real com cliente ou usuário Keycloak. Audit após integração continha binding_created, grant_grant/revoke/block/reactivate, sessions_invalidated e integration_failure, nenhum payload de token.
