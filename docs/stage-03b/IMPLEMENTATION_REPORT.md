# Stage 03.B — Implementação da POC

23/12/2026. O responsável confirmou a fundação Stage 03.A.1 pelo prompt Stage 03.B. Baseline `composer check` verde (3 testes/7 assertions). O desenvolvimento preservou WordPress DDEV, Keycloak e montagem isolada. A POC foi implementada e validada por contrato e integração local de governança. O login real Keycloak permanece bloqueado por configuração local e vínculos reais do realm.

## Responsabilidades

| Camada | Implementação |
|---|---|
| Domain | `Identity` issuer+sub imutável, `AccessGrant` com escopo, validade, block dominante e geração. Sem WP/IdP. |
| Application | `IdentityProvider`, `GrantRepository`, `Authorization`, `LoginTransaction` (state, nonce e verifier independentes; S256 RFC 7636). |
| Infrastructure | `LabProfile` com configuração local fixa, `OidcClient` usa Facile-it, `HttpFailure` PSR. |
| WordPress | `HttpTransport` WP HTTP API, `LabStore` tabelas, `LoginController` botão e callback, `SessionGuard` sessões/nativo, `LabCommands` operações CLI. |
| Bootstrap | `Plugin` composição explícita; só habilita DDEV `wp`, URL exata e single-site. |

O botão Entrar com SSO está visível em wp-login.php. Callback fixo `/sso-lab/callback` usa `form_post` para manter code fora da query do access log. Login nativo continua disponível a independentes e o logout WP é local. Erro genérico redireciona para login, sem detalhes do provedor. Login de identidade desconhecida nunca cria usuário nem faz matching por e-mail. O escopo `wp-lab` é exclusivo deste site, a organização é representada pelo issuer do realm. Perfil Entra não implementado.

## Marcos

A — Contrato OIDC: código da versão 1.2.0 e JOSE 1.0.2 revisado, testes com chaves efêmeras e HTTP em memória passaram, política RS256 explicitamente fixada. B — WordPress: plugin carregado, botão/rota, transporte real discovery/JWKS, autorização local e emissão WP testadas isoladamente; callback real com code Keycloak depende de segredo do cliente e IDs imutáveis. C — Governança: tabelas, CLI, dois tokens de sessão WP e revogação/reativação testados; sem SLO corporativo. Fixtures WordPress `sso-lab-alice`, `sso-lab-bob`, `sso-lab-revoked` e `sso-lab-independent` criadas com role subscriber (IDs 2–5 nesta instalação), senhas aleatórias não exibidas. Os três primeiros foram classificados como geridos e aguardam vínculo explícito. Integração cria/reutiliza duas contas adicionais `sso-lab-contract-*`, inteiramente sintéticas. Nenhuma modificação de conta preexistente fora dessas fixtures.

## Mudanças de arquivos

- Criados `plugin/src/Domain/{Identity,AccessGrant}.php`, `plugin/src/Application/{IdentityProvider,GrantRepository,Authorization,LoginTransaction}.php`, `plugin/src/Infrastructure/{LabProfile,OidcClient,HttpFailure}.php`, `plugin/src/WordPress/{HttpTransport,LabStore,LoginController,SessionGuard,LabCommands}.php`, `plugin/src/Bootstrap/Plugin.php`.
- Modificado `plugin/corporate-sso.php` para composição em plugins_loaded.
- Criados `tests/Unit/AccessGrantTest.php`, `tests/Contract/OidcContractTest.php`, `tests/Integration/LifecycleTest.php`; testes Stage 03.A.1 preservados.
- `composer.json`, `composer.lock` e `phpstan.neon.dist` atualizados para `php-stubs/wordpress-stubs` v7.2.0, MIT, somente dev, para análise real das APIs WP. Runtime 26 pacotes inalterado, autoload reconstruído.
- `lab/keycloak/realm.json`: terceiro usuário fictício revoked-lab definido para instalações novas. Realm existente não reimportado por preservar o volume.
- Seis relatórios `docs/stage-03b/` e PROJECT_STATE atualizado. Prompt do Stage 03.B já estava untracked no início.

## Decisões e limites

Autorização explícita via WP-CLI de laboratório, sem endpoint administrativo web. Acesso de shell autorizado no DDEV é a fronteira operacional; não há capability/UI administrativa final. Role única subscriber, conta WP existente com nome `sso-lab-*` e caps exatamente subscriber. Grant de 15 minutos renovável apenas pelo operador. Revogação desativa acesso e invalida sessões, preservando role e registro WP (role já é mínima; nenhuma elevação automática). O bloqueio permanece persistido. Sem cache positivo persistente. Não foram alterados arquivos externos ao repositório, dados corporativos, código legado, serviços de outros projetos ou configuração persistida do Keycloak. Sem commits.

Não foi possível consultar o admin Keycloak com a credencial bootstrap fictícia existente (uma tentativa, HTTP 400, nenhum conteúdo de credencial/token exibido). O segredo do cliente `wordpress-lab` e os UUIDs das contas no realm foram solicitados ao responsável e estão pendentes. A POC nega login sem segredo, não usa fallback. Ver [guia manual](MANUAL_VALIDATION_GUIDE.md).
