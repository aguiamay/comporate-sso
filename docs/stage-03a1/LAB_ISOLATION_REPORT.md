# Isolamento do laboratório

23/12/2026. Autorização explícita recebida para alterar montagem e reiniciar somente `wp`, com parada e retorno do Keycloak preservando volume. Configuração externa alterada `~/projetos/wp/.ddev/docker-compose.corporate-sso.yaml`:

```yaml
services:
  web:
    volumes:
      - /home/ericc/xp/xp-corporate-sso/plugin:/var/www/html/wp-content/plugins/corporate-sso
      - /home/ericc/xp/xp-corporate-sso:/mnt/corporate-sso
```

Executado `docker compose -p corporate-sso-lab -f lab/keycloak/compose.yaml down` sem `-v`, `ddev restart` em `~/projetos/wp` e `docker compose ... up -d`. O volume Keycloak persistiu. A CA pública e Dockerfile do Stage 03.A permaneceram intactos. O hostname e alias na rede `ddev-wp_default` continuam iguais.

| Verificação | Evidência observada |
|---|---|
| Montagens | `docker inspect ddev-wp-web` confirmou ambos os caminhos |
| Document root | `docs`, `lab`, `tests`, `.git`, `.tools`, PHPStan e PHPUnit não existem sob diretório do plugin |
| Desenvolvimento | `/mnt/corporate-sso/docs/PROJECT_STATE.md` existe, ferramentas carregadas nessa raiz |
| WP/WP-CLI | 7.2 / 2.12.0 |
| MariaDB | 11.8.6, SELECT VERSION retornou |
| WordPress HTTPS | host e container HTTP 200 após ativação |
| Keycloak discovery | mesmo issuer, host e container; S256 anunciado |
| WP HTTP API para Keycloak | wp_remote_get HTTP 200 |
| Plugin | status Active, 0.1.0, arquivo incluído no bootstrap WP real |
| Runtime | 26 pacotes físicos, `dev=false`, PHPUnit ausente, PSR-4 resolve `/var/www/html/wp-content/plugins/corporate-sso/src` |
| Segredos | `git check-ignore` confirmou `.env`, chave TLS e ferramenta local; montagem lab fora do document root |

Nenhum segredo foi lido ou copiado. A montagem completa fora do document root permite acesso de processos privilegiados do container aos arquivos de desenvolvimento; isolamento de exposição HTTP não constitui isolamento de processo entre plugins. O setup continua restrito ao laboratório. Outros projetos DDEV não foram manipulados. O responsável já confirmou os testes manuais do Stage 03.A, conforme prompt da revisão.
