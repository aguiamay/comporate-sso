# Ambiente local — 23/12/2026

Projeto DDEV `wp` em `~/projetos/wp`, único WordPress em execução e confirmado pelo bind mount do repositório. Os demais projetos listados estavam pausados ou parados. Host WSL2 Linux amd64.

| Componente | Versão observada |
|---|---|
| DDEV | 1.25.2 |
| Docker / Compose | 29.5.1 / 5.1.3 |
| WordPress | 7.2, single-site |
| PHP host / container | 8.5.4 / 8.4.20 |
| Composer host / container | 2.11.3 / 2.9.7 |
| WP-CLI | 2.12.0 |
| DB | MariaDB 11.8.6 |
| Servidor | nginx-fpm |

PHP 8.4 é o runtime efetivo do lab. PHP 8.3 continua baseline candidata para distribuição, a validar em matriz posterior. Container possui curl, dom, json, mbstring, openssl, sodium, session, mysqli, pdo_mysql, xml, xmlwriter, simplexml, zip e bcmath. Host não lista curl PHP. Preferir Composer e testes no container.

## Correções autorizadas

A montagem original apontava para caminho absoluto do host dentro do container. `WP_PLUGIN_DIR` é `/var/www/html/./wp-content/plugins`. Com autorização de 23/12, alterado `~/projetos/wp/.ddev/docker-compose.corporate-sso.yaml` para montar `/home/ericc/xp/xp-corporate-sso:/var/www/html/wp-content/plugins/corporate-sso`. Após reinício, `is_dir` confirmou montagem e SHA-256 do prompt coincidiu com o host (`ad51f7b0d3f6579aace63fac544290c51b237826c8e7c8ab279c202bdbd26e8a`). Uma tentativa inicial de edição falhou por ausência de `python`, e dois reinícios sobrepostos falharam. Reinício sequencial recuperou web e DB.

HTTPS externo retornou 200 inicialmente. No container, curl retornava 60 (CA desconhecida). O certificado do roteador validava com a CA pública de `mkcert -CAROOT`, diferente da CA instalada no container. Copiada somente a CA pública para `~/projetos/wp/.ddev/web-build/corporate-sso-local-ca.crt` e criado `Dockerfile.corporate-sso-ca` com COPY para `/usr/local/share/ca-certificates/` e RUN `update-ca-certificates`. Reinício: HTTPS interno retornou 200, sem desativar TLS. Essas três mudanças externas foram autorizadas para esse WordPress. Outros projetos não foram configurados.

## Comandos de diagnóstico

`ddev list`, `ddev version`, `ddev describe`, `docker inspect ddev-wp-web`, `docker network inspect ddev-wp_default`, `php -v`, `php -m`, `composer --version`, `ddev exec php -v`, `ddev exec php -m`, `ddev exec composer --version`, `ddev wp core version`, `ddev wp cli version`, `ddev wp db query 'SELECT VERSION();'`, `ddev wp core is-installed`, `ddev wp eval` (is_multisite, WP_PLUGIN_DIR, is_dir), `sha256sum`, `curl` no host e container, `openssl verify`, `openssl s_client`, `ddev restart`.

DB respondeu à consulta e WP-CLI executou bootstrap. Não foi inspecionado conteúdo de usuários ou banco. Confirmar manualmente que a instalação contém exclusivamente dados de laboratório antes de qualquer teste que grave dados.
