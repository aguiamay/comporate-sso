# Stage 00 — Inventário funcional do legado

**Referência:** código público de [aad-sso-wordpress/master](https://github.com/psignoret/aad-sso-wordpress), versão declarada 0.7.2, consultado em 21/12/2026. Não há checkout de upstream no workspace nem código customizado da XP. As conclusões sobre o upstream não comprovam vulnerabilidades na produção XP. Linhas de raw abaixo correspondem à numeração física a partir de 1. Onde indicado, L identifica a representação HTML da ferramenta de leitura. O SHA do master não pôde ser fixado.

## 1. Organização técnica

| Arquivo / componente | Responsabilidade |
|---|---|
| [aad-sso-wordpress.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php) | Bootstrap, classe singleton AADSSO, hooks, autenticação, associação/provisionamento, roles, sessão PHP, login/logout e debug. |
| [Settings.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/Settings.php) | Singleton AADSSO_Settings, defaults, opção persistente, merge de discovery, transient. |
| [SettingsPage.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/SettingsPage.php) | AADSSO_Settings_Page, formulário, Settings API, migração/reset, callbacks. |
| [AuthorizationHelper.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/AuthorizationHelper.php) | Classe estática, construção das URLs OAuth, troca de code, validação JWT e sessão. |
| [GraphHelper.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/GraphHelper.php) | Classe estática com settings global, requisições Microsoft Graph, cabeçalhos e parsing. |
| `lib/php-jwt/` | JWT e três classes de exceções incluídas diretamente; [inventário](DEPENDENCY_INVENTORY.md). |
| `view/`, `languages/`, `login.css`, `index.php` | Interface, internacionalização, estilo e arquivo auxiliar. Subárvores não puderam ser enumeradas integralmente. |
| `README.md`, `readme.txt`, `LICENSE.md`, `CONTRIBUTING.md`, `.gitignore` | Documentação, licença e metadados. |
| [uninstall.php](https://github.com/psignoret/aad-sso-wordpress/blob/master/uninstall.php) | Verifica WP_UNINSTALL_PLUGIN e apaga a opção aadsso_settings; não há exclusão de WP_User nesse arquivo. |

Não foi localizada suíte de testes do plugin na listagem raiz. Existência de testes dentro da biblioteca ou de arquivos em outras revisões ainda precisa ser confirmada.

## 2. Fluxo de login observado

```mermaid
sequenceDiagram
    actor U as Navegador
    participant WP as WordPress / wp-login
    participant P as AADSSO
    participant E as Microsoft Entra ID
    participant G as Microsoft Graph
    participant DB as WP_User / options / sessões
    WP->>P: bootstrap e Settings::init
    P->>DB: options e transient
    opt cache ausente ou refresh GET
        P->>E: OIDC discovery
        E-->>P: metadata JSON
    end
    U->>WP: abrir login
    WP->>P: login_init / login_form
    P-->>U: URL authorize (code, state, nonce)
    U->>E: autenticar
    E-->>U: redirect para callback com code/state
    U->>WP: GET callback
    WP->>P: authenticate
    P->>P: comparar state
    P->>E: POST token (code e client_secret)
    E-->>P: access_token e id_token
    P->>E: GET jwks_uri
    P->>P: decode RS256 e nonce
    opt mapeamento de grupos ativo
        P->>G: checkMemberGroups com access token
        G-->>P: IDs de grupos
    end
    P->>DB: buscar WP_User por UPN ou criar
    P->>DB: atualizar roles se configurado
    P-->>WP: WP_User ou WP_Error
    WP-->>U: cookie WordPress e redirect
```

A emissão do cookie é responsabilidade do core, a partir do resultado de autenticação. A biblioteca JWT é utilizada por um helper interno. O fluxo observado usa authorize code, scope openid e parâmetro resource, característico dos endpoints v1, com Microsoft Graph v1.0 como default. O discovery padrão usa common. Não há PKCE no request e não há integração SAML nesse fluxo. [AuthorizationHelper](https://github.com/psignoret/aad-sso-wordpress/blob/master/AuthorizationHelper.php), [Settings](https://github.com/psignoret/aad-sso-wordpress/blob/master/Settings.php).

## 3. Funcionalidades e destino proposto

| Funcionalidade | Comportamento evidenciado | Destino a avaliar |
|---|---|---|
| Bootstrap | Principal 60-87, 688-690. Inicializa settings, exige client ID, secret e redirect. | Preservar configuração explícita, validar integralmente. |
| Início | 141-177, 506-509, 599-609. Link ou auto-forward, cria identificador em sessão. | Preservar UX, substituir controle de transação por biblioteca e registro efêmero seguro. |
| Callback | 231-360; helper 47-90. GET code, state em sessão, troca back-channel. | Substituir tratamento e validação por fluxo de biblioteca apropriada se OIDC escolhido. |
| Discovery | Settings 196-232. Carrega metadata, transient de 3600s e refresh por GET. | Preservar uso de metadata confiável, remover refresh anônimo, controlar rotação/falhas. |
| Validação | Helper 101-144. RS256, certificado x5c e nonce, testes temporais na biblioteca. | Validação OIDC/SAML completa conforme alternativa escolhida. |
| Microsoft Graph | GraphHelper 18-37 e 44-115. GET de usuário e POST checkMemberGroups. Access token de sessão. | Reavaliar necessidade, escopos e contrato; usar Graph suportado quando necessário. |
| Associação | 363-384. UPN/unique_name via email/login, alias opcional. | Substituir matching automático por migração verificada e vínculo estável. |
| Provisionamento | 389-445. Opcional; cria com nome, email, login e user_pass nulo. | Preservar opcionalidade, exigir autorização prévia e atomicidade. |
| Roles | 455-485. Mapeia todos grupos encontrados, limpa e atribui roles, ou fallback, ou erro. Settings 251-264 inverte mapa role→grupos. | Preservar modo manual e avaliar App Roles/grupos; sem fallback permissivo. |
| Logout | 514-557. Destroi sessão PHP; opcional redirect ao end_session_endpoint. | Preservar logout local; avaliar logout federado e revogação central, respeitar outras apps. |
| Redirect | 164-193, 514-525. Guarda redirect_to e restaura no filtro; logout tem destino configurado. | Validar destinos locais/IdP e descartar estado consumido. |
| Sessões | 531-543, helper 83-88. PHP session em login, token e state, cookie WP criado pelo core. | Sessão de transação curta e autorização local revogável. |
| Admin | SettingsPage, admin_init/menu; configurações e mapa de roles, reset/migração de Settings.json via nonce. | Preservar ergonomia, policy imutável por ambiente, capabilities e segredo externo. |
| Cache | Settings 208-216; invalidado na edição de endpoint em sanitize_settings. | Isolar por tenant/site/issuer, travas, expiração e métricas. |
| Logs | Principal 617-653; Graph 91-99. Hook público e error_log; debug default falso. | Substituir por eventos sem PII desnecessária, auditoria e alertas. |
| Alternativas | 152-176 e 231-360. Formulário local e retorno de usuário já autenticado; fluxo de reset do core permanece. | Preservar apenas exceções/fluxos independentes autorizados; controlar todas as credenciais de corp. |
| Desativação/uninstall | Principal 91-101; uninstall remove options. | Procedimento controlado, preservar identidade e conteúdo; garantir rollback e revogação. |

Defaults documentados em Settings 60-167: provisioning, alias, auto-forward, mapeamento e logout completo desativados; fallback nulo; busca por email; login URL como redirect; common como authority padrão. O grupo é consultado apenas quando habilitado. A presença de WP_User por si só não prova assignment corporativo.

## 4. Superfícies de extensão WordPress

| Tipo | Nome / prioridade | Função |
|---|---|---|
| Filter | `plugin_action_links_{plugin_basename}` | add_settings_link |
| Hooks | activation / deactivation | Inicializa opção / no-op |
| Action | `all_admin_notices` | print_plugin_not_configured; notices reset/migração |
| Action | `login_init` 10, 20 | register_session; save_redirect_and_maybe_bypass_login |
| Filter | `authenticate` 1, 3 argumentos | authenticate |
| Action | `login_enqueue_scripts`, `login_form` | CSS e link |
| Action | `wp_logout` | logout |
| Filter | `login_redirect` 20, 3 argumentos | redirect_after_login |
| Action | `plugins_loaded` | load_textdomain |
| Actions admin | `admin_enqueue_scripts`, `admin_menu`, `admin_init` | jQuery, menu, register_settings, reset e migração |
| Filter consumido | `editable_roles` | Lista de roles editáveis |
| Filter público plugin | `aad_auto_forward_login` | Override do auto-forward |
| Action pública plugin | `aadsso_debug_log` | Mensagem, mesmo antes de checar debug |
| Filters públicos plugin | `aadsso_debug`, `aadsso_debug_level` | Configuração do debug |

Fontes: [principal 44-87, 141-154 e 617-652](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php), [admin, construtor e get_editable_roles](https://github.com/psignoret/aad-sso-wordpress/blob/master/SettingsPage.php). Não identificados hooks próprios de SCIM, sincronização, revogação, Application Passwords, REST, XML-RPC e multisite nos arquivos centrais lidos. Confirmação da enumeração completa depende do checkout.

## 5. Fronteiras e persistência

- Browser não autenticado fornece code, state, error, redirect_to, action, parâmetros anti-lockout e de atualização de cache. Admin fornece formulário e nonce.
- IdP fornece metadata de endpoints, token, chaves e claims. Graph fornece grupos. Cada resposta requer schema, status e controles de confiança.
- Options `aadsso_settings` por site, transient `aadsso_openid_configuration`, sessões PHP (`aadsso_antiforgery-id`, `aadsso_redirect_to`, token, signed-in flag e last_request), WP_User/capabilities/sessões core. Sem tabela própria identificada.
- A governança no estado lido depende do login seguinte. Não há evidência de remoção sistêmica de privilégios quando um usuário sai do escopo. Logout federado, encerramento de sessão PHP e revogação de sessão WordPress são operações diferentes.

Próximo passo obrigatório antes do aceite integral: inventário por SHA, revisão das subárvores, fontes físicas e testes de contrato com core e VIP alvo.
