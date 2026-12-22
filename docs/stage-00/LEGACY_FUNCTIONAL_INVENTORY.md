# Stage 00 — Inventário funcional do legado

**Referência:** upstream [aad-sso-wordpress](https://github.com/psignoret/aad-sso-wordpress), versão 0.7.2, revalidado em 22/12/2026 nos 26 arquivos de [cópia local](../references/aad-sso-wordpress-master/), revisão informada `741dde044584c3386ab1745a496491514ff40d60`. As linhas agora correspondem aos arquivos físicos locais a partir de 1. A origem/hash do ZIP não foi independentemente verificada. Código customizado da XP permanece indisponível e achados do upstream não comprovam vulnerabilidades em produção.

## 1. Organização técnica

| Arquivo / componente | Responsabilidade |
|---|---|
| [aad-sso-wordpress.php](../references/aad-sso-wordpress-master/aad-sso-wordpress.php) | Bootstrap, classe singleton AADSSO, hooks, autenticação, associação/provisionamento, roles, sessão PHP, login/logout e debug. |
| [Settings.php](../references/aad-sso-wordpress-master/Settings.php) | Singleton AADSSO_Settings, defaults, opção persistente, merge de discovery, transient. |
| [SettingsPage.php](../references/aad-sso-wordpress-master/SettingsPage.php) | AADSSO_Settings_Page, formulário, Settings API, migração/reset, callbacks. |
| [AuthorizationHelper.php](../references/aad-sso-wordpress-master/AuthorizationHelper.php) | Classe estática, construção das URLs OAuth, troca de code, validação JWT e sessão. |
| [GraphHelper.php](../references/aad-sso-wordpress-master/GraphHelper.php) | Classe estática com settings global, requisições Microsoft Graph, cabeçalhos e parsing. |
| `lib/php-jwt/` | JWT e três classes de exceções incluídas diretamente; [inventário](DEPENDENCY_INVENTORY.md). |
| `view/`, `languages/`, `login.css`, `index.php` | Template view/settings.php, catálogos .po/.pot/.mo, CSS da tela de login e index.php vazio de lógica. Arquivos enumerados na [baseline](DEPENDENCY_INVENTORY.md#5-inventário-físico-e-sha-256). |
| `README.md`, `readme.txt`, `LICENSE.md`, `CONTRIBUTING.md`, `.gitignore` | Documentação, licença e metadados. |
| [uninstall.php](../references/aad-sso-wordpress-master/uninstall.php) | Verifica WP_UNINSTALL_PLUGIN e apaga a opção aadsso_settings; não há exclusão de WP_User nesse arquivo. |

A cópia completa fornecida não contém suíte de testes, configuração PHPUnit nem CI. README da biblioteca menciona testes históricos. O inventário de 26 arquivos com SHA-256 está em [Dependências](DEPENDENCY_INVENTORY.md).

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

A emissão do cookie é responsabilidade do core, a partir do resultado de autenticação. A biblioteca JWT é utilizada por um helper interno. O fluxo observado usa authorize code, scope openid e parâmetro resource, característico dos endpoints v1, com Microsoft Graph v1.0 como default. O discovery padrão usa common. Não há PKCE no request e não há integração SAML nesse fluxo. [AuthorizationHelper](../references/aad-sso-wordpress-master/AuthorizationHelper.php), [Settings](../references/aad-sso-wordpress-master/Settings.php).

## 3. Funcionalidades e destino proposto

| Funcionalidade | Comportamento evidenciado | Destino a avaliar |
|---|---|---|
| Bootstrap | Principal 67-96, 744-746. Inicializa settings, exige client ID, secret e redirect. | Preservar configuração explícita, validar integralmente. |
| Início | 153-193, 548-552, 649-661. Link ou auto-forward, cria identificador em sessão. | Preservar UX, substituir controle de transação por biblioteca e registro efêmero seguro. |
| Callback | 250-390; helper 50-99. GET code, state em sessão, troca back-channel. | Substituir tratamento e validação por fluxo de biblioteca apropriada se OIDC escolhido. |
| Discovery | Settings 211-250. Carrega metadata, transient de 3600s e refresh por GET. | Preservar uso de metadata confiável, remover refresh anônimo, controlar rotação/falhas. |
| Validação | Helper 109-156 e JWT 67-135. RS256, certificado x5c e nonce, testes temporais na biblioteca. | Validação OIDC/SAML completa conforme alternativa escolhida. |
| Microsoft Graph | GraphHelper 18-40 e 47-123. GET de usuário e POST checkMemberGroups. Access token de sessão. | Reavaliar necessidade, escopos e contrato; usar Graph suportado quando necessário. |
| Associação | 392-417. UPN/unique_name via email/login, alias opcional. | Substituir matching automático por migração verificada e vínculo estável. |
| Provisionamento | 421-483. Opcional; cria com nome, email, login e user_pass nulo. | Preservar opcionalidade, exigir autorização prévia e atomicidade. |
| Roles | 493-527. Mapeia todos grupos encontrados, limpa e atribui roles, ou fallback, ou erro. Settings 271-283 inverte mapa role→grupos. | Preservar modo manual e avaliar App Roles/grupos; sem fallback permissivo. |
| Logout | 557-603. Destroi sessão PHP; opcional redirect ao end_session_endpoint. | Preservar logout local; avaliar logout federado e revogação central, respeitar outras apps. |
| Redirect | 178-211, 557-569. Guarda redirect_to e restaura no filtro; logout tem destino configurado. | Validar destinos locais/IdP e descartar estado consumido. |
| Sessões | 575-588, helper 90-96. PHP session em login, token e state, cookie WP criado pelo core. | Sessão de transação curta e autorização local revogável. |
| Admin | SettingsPage 21-56,61-118,162-188; admin_init/menu, configurações e mapa de roles, reset/migração de Settings.json via links nonced de view/settings.php 14-68. Migração pode prosseguir após erro de JSON; ver SEC-15. | Preservar ergonomia, policy imutável por ambiente, capabilities e segredo externo. |
| Cache | Settings 224-233; invalidado na edição de endpoint em sanitize_settings (SettingsPage 425-431); reset/uninstall apagam settings, mas mantêm transient. | Isolar por tenant/site/issuer, travas, expiração e métricas. |
| Logs | Principal 668-707; Graph 97-106. Hook público e error_log; debug default falso. | Substituir por eventos sem PII desnecessária, auditoria e alertas. |
| Alternativas | 166-193 e 250-390. Formulário local e retorno de usuário já autenticado; fluxo de reset do core permanece. | Preservar apenas exceções/fluxos independentes autorizados; controlar todas as credenciais de corp. |
| Desativação/uninstall | Principal 101-111; uninstall 4-9 remove options, sem revogar sessões ou remover WP_User. | Procedimento controlado, preservar identidade e conteúdo; garantir rollback e revogação. |

Defaults documentados em Settings 64-181: provisioning, alias, auto-forward, mapeamento e logout completo desativados; fallback nulo; busca por email; login URL como redirect; common como authority padrão. O grupo é consultado apenas quando habilitado. A presença de WP_User por si só não prova assignment corporativo.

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

Fontes locais: [principal 47-96,153-169 e 668-707](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [admin 21-56,162-188,336-343](../references/aad-sso-wordpress-master/SettingsPage.php). A busca em todos os PHP não identificou hooks próprios de SCIM, sincronização, revogação, Application Passwords, REST, XML-RPC e multisite. A enumeração de hooks do plugin fornecido foi concluída.

## 5. Fronteiras e persistência

- Browser não autenticado fornece code, state, error, redirect_to, action, parâmetros anti-lockout e de atualização de cache. Admin fornece formulário e nonce.
- IdP fornece metadata de endpoints, token, chaves e claims. Graph fornece grupos. Cada resposta requer schema, status e controles de confiança.
- Options `aadsso_settings` por site, transient `aadsso_openid_configuration`, sessões PHP (`aadsso_antiforgery-id`, `aadsso_redirect_to`, token, signed-in flag e last_request), WP_User/capabilities/sessões core. Sem tabela própria identificada.
- A governança no estado lido depende do login seguinte. Não há evidência de remoção sistêmica de privilégios quando um usuário sai do escopo. Logout federado, encerramento de sessão PHP e revogação de sessão WordPress são operações diferentes.

## 6. Complemento Stage 00.A

- Template `view/settings.php:6-12,14-68` usa options.php/settings_fields, nonce URL em ações de reset/migração e escapa textos e path em exibição do template. Handlers fazem verificações adicionais incompletas (SEC-13) e avisos de status são registrados em todas as páginas admin (SEC-16).
- `SettingsPage.php:353-434,449-477,517-523,712-719` trata URLs como texto, aceita mapa de roles sem validação dos slugs contra editable_roles e renderiza secret em campo texto.
- Ramo de erro do callback em principal 373-383 injeta descrição recebida em WP_Error, cuja renderização depende do core (SEC-14).
- Cada validação consulta JWKS e tenta todos certificados x5c, sem escolher kid/tipo de chave; ACEITE sintético indevido reproduzido no helper, detalhes SEC-05/06 e [relatório](STAGE_00A_VALIDATION_REPORT.md).
- PHP lint em todos os arquivos passou. O inventário local, subárvores e referências físicas estão completos para a cópia fornecida; testes integrados com WordPress/VIP e verificação do fork XP permanecem pendências de implementação/validação posteriores.
