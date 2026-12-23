# Keycloak local

Configuração em [lab/keycloak](../../lab/keycloak/compose.yaml), Keycloak 26.8.4, imagem obtida de quay.io com digest observado `sha256:2fb894a2f22d48cecaf538fa7c552e6cbd8958dbd4f39f5c2718fbdf37778b17`. Realm `corporate-sso-lab`, cliente confidencial `wordpress-lab`, code flow e PKCE S256 exigido pelo cliente, redirect fixo futuro `https://wp.ddev.site/sso-lab/callback`. Alice e Bob são usuários fictícios, sem senha inicial. O administrador local deve definir senhas exclusivas de laboratório e obter o segredo gerado do cliente no console, armazenando-o apenas localmente. Nenhuma rota de callback WordPress foi implementada.

## Inicialização

Executar na raiz deste repositório, com DDEV `wp` ativo e a CA pública local confiável no navegador, host e container (ver relatório de ambiente). O hostname `corporate-sso-keycloak.ddev.site` resolve para 127.0.0.1 no host; no Docker, alias na rede `ddev-wp_default` permite o mesmo issuer. Porta publicada somente em loopback 8443. Banco H2 dev-file no volume nomeado, isolado do WordPress. Modo de execução `start` com TLS e DB de desenvolvimento.

Na primeira inicialização:

```bash
mkdir -p lab/keycloak/.local/tls
mkcert -cert-file lab/keycloak/.local/tls/server.pem -key-file lab/keycloak/.local/tls/server-key.pem corporate-sso-keycloak.ddev.site
chmod 600 lab/keycloak/.local/tls/server-key.pem
(umask 077; printf 'LAB_ADMIN_PASSWORD=%s\n' "$(openssl rand -hex 24)" > lab/keycloak/.env)
docker compose -p corporate-sso-lab -f lab/keycloak/compose.yaml up -d
```

O UID 1000 do container precisa ler os arquivos TLS. `.local/` e `.env` são ignorados pelo Git. Preservar `.env` nas reinicializações. O import ignora realm já existente. A senha bootstrap serve para o primeiro start; mudanças posteriores são administradas no console.

```bash
docker compose -p corporate-sso-lab -f lab/keycloak/compose.yaml ps
curl -fsS https://corporate-sso-keycloak.ddev.site:8443/realms/corporate-sso-lab/.well-known/openid-configuration
docker exec ddev-wp-web curl -fsS https://corporate-sso-keycloak.ddev.site:8443/realms/corporate-sso-lab/.well-known/openid-configuration
```

Console: https://corporate-sso-keycloak.ddev.site:8443/admin/ . Discovery: https://corporate-sso-keycloak.ddev.site:8443/realms/corporate-sso-lab/.well-known/openid-configuration . Abrir no navegador e confirmar certificado confiável. Login no console/contas e navegador não foram automatizados. Para parar e liberar a rede antes de reiniciar DDEV, usar `docker compose -p corporate-sso-lab -f lab/keycloak/compose.yaml down` (sem `-v`), depois reiniciar DDEV e executar `up -d` novamente. Volume preservado.

## Entra

Keycloak valida integração OIDC genérica. `sub` é identidade do realm; no Stage 03.B propor perfil de fixture separado com mapeamento explícito para tenant/oid sintéticos. Claims Entra `tid`, `oid`, grupos, app roles, Graph, Conditional Access, MFA, convidados, assignment, revogação e comportamento multi-tenant exigem validações próprias. Nenhum endpoint corporativo é necessário. Não relaxar validação do perfil Entra.

Referência: [Keycloak containers](https://www.keycloak.org/server/containers), [releases](https://github.com/keycloak/keycloak/releases/tag/26.8.4).
