# Stage 03.A.1 — Relatório de validação

23/12/2026. Engenharia inicial implementada e validada, aguardando aceite humano. O prompt registra confirmação do responsável dos seis testes manuais do Stage 03.A e autorização de instalação de ferramentas. A alteração externa de montagem recebeu autorização explícita durante este stage.

| Verificação | Resultado |
|---|---|
| Montagem e isolamento | PASS |
| WP, WP-CLI, DB, HTTPS, Keycloak discovery (host/container/WP HTTP API) | PASS |
| Composer validate --strict | PASS |
| Composer check-platform-reqs | PASS PHP 8.4.20 e 8.3.30 |
| Composer audit --locked | PASS, sem advisory conhecido retornado |
| Composer show --locked --tree | Executado, 61 pacotes no lock, 26 runtime + 35 dev |
| Build runtime | PASS, 26 pacotes físicos, dev=false, PSR-4 relativo ao plugin |
| PHP lint | PASS, 5 arquivos em PHP 8.4 e 8.3 |
| PHPCS | PASS após correções de alinhamento e regras específicas justificadas |
| PHPStan nível 5 | PASS, sem erros |
| PHPUnit 12.5.50 | PASS, 3 testes/7 assertions, PHP 8.4.20 |
| PHPUnit Unit/Contract PHP 8.3.30 | PASS, 2 testes/5 assertions |
| composer check | PASS, código de saída 0 |
| Autenticação OIDC/VIP/governança | NOT RUN, Stage 03.B ou posterior |

## Comandos executados

`git status --short`, `git check-ignore`, `git diff --check`, `docker inspect ddev-wp-web`, `docker ps`, `docker compose ... down/up -d`, `ddev restart`, `wp core version`, `wp cli version`, `wp core is-installed`, `wp db query 'SELECT VERSION();'`, `wp option get home`, `wp plugin activate corporate-sso`, `wp plugin status corporate-sso`, `wp eval` (HTTP API discovery), `curl` HTTPS host/container, `composer show --all`, `composer update --no-install --no-plugins --no-scripts --no-interaction --prefer-dist`, `composer validate --strict`, `composer check-platform-reqs --lock`, `composer audit --locked`, `composer show --locked --tree`, `composer install --no-interaction --prefer-dist`, `composer build-runtime`, `composer check`, `composer analyse`, `vendor/bin/phpcs -i`, `vendor/bin/phpcs -s`, `vendor/bin/phpunit --version`, `vendor/bin/phpstan --version`, `vendor/bin/phpcs --version`, `php8.3 .tools/composer check-platform-reqs`, `php8.3 vendor/bin/phpunit --testsuite Unit,Contract`, `find ... | xargs ... php8.3 -l`. Verificação adicional do autoload runtime por PHP CLI com `installed.json` e `getPrefixesPsr4`. Uma tentativa diagnóstica PHP inline falhou por escape incorreto e foi corrigida com stdin; `rg` não existe no container, substituído por grep para extensões. Primeira validação estrita alertou sobre constraint exata e foi corrigida para `~1.2.0` com lock 1.2.0. Primeira execução `composer check` interrompeu por PHPCS (código 2); rodada final verde após ajustes documentados.

## Arquivos adicionados e modificados

- Raiz: `.gitignore`, `README.md`, `composer.json`, `composer.lock`, `phpunit.xml.dist`, `phpcs.xml.dist`, `phpstan.neon.dist`.
- Plugin: `plugin/corporate-sso.php`, `plugin/src/.gitkeep`, runtime vendor gerado e ignorado.
- Testes: `tests/Fixtures/AutoloadProbe.php`, `tests/Unit/AutoloadTest.php`, `tests/Contract/DependencyTest.php`, `tests/Integration/WordPressPluginTest.php`.
- Build: `tools/build-runtime.sh`.
- Documentação: os seis relatórios em `docs/stage-03a1/`, atualização `docs/PROJECT_STATE.md`.
- Externo: somente override DDEV autorizado. Composer PHAR e caches locais ignorados. Keycloak preservado.
- Prompt `prompts/stage-03.A.1.md` preexistia como untracked. Nenhum commit efetuado.

## Revisão e aceite

- [ ] Confirmar WordPress e console Keycloak ainda acessíveis pelo navegador.
- [ ] Conferir plugin Corporate SSO listado/ativo, sem funcionalidade SSO.
- [ ] Revisar isolamento e `git status --short --ignored`, verificar que vendor e segredos locais estão ignorados.
- [ ] Executar `composer check` no container seguindo ENGINEERING_FOUNDATION.md.
- [ ] Aceitar critérios de dependências, licença provisória do manifesto, uso PSR-4 e exceções específicas de PHPCS.
- [ ] Aprovar continuidade para Stage 03.B após revisão dos gates de integração OIDC e política de algoritmos.

Critérios técnicos desta etapa cumpridos pelos resultados acima. Aceite humano permanece pendente. Stage 03.B deve usar a biblioteca pinada experimentalmente e provar o perfil OIDC completo, armazenamento seguro e consumo único da transação, identidade e governança local, sem contornar verificadores ou criar criptografia própria. Não considerar o lab como homologação VIP. Nenhuma execução do Stage 03.B iniciada.
