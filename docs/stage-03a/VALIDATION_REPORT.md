# Stage 03.A — Validação e aceite

23/12/2026. Laboratório existente corrigido com autorização, Keycloak iniciado e discovery verificado. Avaliação de biblioteca condicional; aguardando revisão humana.

| Verificação | Estado | Evidência |
|---|---|---|
| DDEV, WP, PHP, Composer, DB, WP-CLI | PASS | versões e bootstrap reais no relatório de ambiente |
| Bind mount efetivo | PASS | caminho WP_PLUGIN_DIR e hash coincidente |
| HTTPS WordPress host/container | PASS | curl HTTP 200 em ambos após correção de CA |
| Keycloak 26.8.4 e import realm | PASS | log de import e bootstrap, volume persistido após recriação |
| Discovery host e container | PASS | mesmo issuer `https://corporate-sso-keycloak.ddev.site:8443/realms/corporate-sso-lab` e métodos plain/S256 |
| WP HTTP API para discovery | PASS | `wp_remote_get` retornou HTTP 200 |
| Exposição | PASS | porta 8443 publicada em 127.0.0.1; HTTP interno 8080 recusado após mudar start-dev para start com TLS |
| Browser local/login nativo WP | NOT RUN | host HTTP confirmado, interação manual pendente |
| Login Keycloak e cliente confidencial | NOT RUN | usuários importados, senhas a definir localmente |
| Biblioteca/versionamento/licença | REVIEWED | código tag e metadados públicos, recomendação condicional |
| Composer audit transitivo, testes, PHPCS, PHPStan | NOT RUN | sem instalação, manifesto ou lock |
| SSO, governança e revogação | NOT RUN | Stage 03.B e seguintes |

## Comandos executados

Além dos comandos do relatório de ambiente: `curl` dos endpoints públicos Packagist, GitHub API e raw tags de ambos candidatos; `rg` e `sed` para inspecionar trechos; consulta API de advisories (ambos arrays vazios); `docker pull quay.io/keycloak/keycloak:26.8.4`; `mkcert`; `openssl rand`; `chmod`; `docker compose -p corporate-sso-lab -f lab/keycloak/compose.yaml config --quiet`, `up -d`, `ps`, `logs --tail`; `docker exec ddev-wp-web curl`; `wp eval` com `wp_remote_get` de discovery e `wp_remote_retrieve_response_code`. Na primeira inicialização discovery ainda indisponível durante bootstrap. Após inicialização funcionou. `start-dev` habilitou HTTP mesmo com argumento false, por isso configuração final usa `start --db=dev-file` e teste de HTTP confirmou recusa. Senhas e chave TLS locais não são versionadas.

## Arquivos

- Novos: ENVIRONMENT_REPORT.md, LOCAL_LAB_SETUP.md, DEPENDENCY_EVALUATION.md, TOOLCHAIN_SETUP.md, VALIDATION_REPORT.md neste diretório.
- Novos: `lab/keycloak/compose.yaml`, `realm.json`, `.gitignore`.
- Modificado: `docs/PROJECT_STATE.md`.
- Fora do repo, com autorização: override de montagem e dois arquivos de confiança CA no DDEV `wp` (ver ENVIRONMENT_REPORT).
- Prompt `prompts/stage-03.A.md` já estava untracked antes da execução. Nenhum commit automático.

## Checklist manual

- [ ] Confirmar dados da instalação WordPress exclusivamente de laboratório.
- [ ] Abrir https://wp.ddev.site e acessar conta WP independente fictícia.
- [ ] Abrir console Keycloak e discovery no navegador sem exceção de certificado.
- [ ] Acessar realm `corporate-sso-lab`, definir senhas fictícias, verificar cliente confidencial, redirect e PKCE S256. Validar login dos usuários pelo console de conta Keycloak.
- [ ] Confirmar que nenhum segredo/local TLS aparece no Git.
- [ ] Revisar proposta de ferramentas e autorizar instalação/resolução de lock.
- [ ] Aprovar recomendação condicional facile-it e gates de contrato antes da POC.

## Stage 03.B

Recomendar prova de conceito vertical com facile-it 1.2.0 após aceite e resolução/auditoria de dependências, com testes de perfil OIDC, transporte WP, transação e identidade sintética. Validar gates P01/P02/P16/P19 e demais casos priorizados no Stage 02. A comparação WPO365 permanece Stage 03.C. Nenhuma aprovação definitiva de biblioteca ou compatibilidade VIP. O fluxo SSO ainda não existe. Manter Stage 03.A aberto para revisão e não iniciar automaticamente o seguinte.
