# Stage 02 — Arquitetura proposta (OIDC-first)

**Data:** 22/12/2026 | **Status:** proposta para aceite do responsável e experimento local no Stage 03. Sem implementação, execução de WordPress, exploração de vulnerabilidades ou acesso a sistemas corporativos. Esta revisão parte do Stage 00/00.A e Stage 01 R1. Plugin genérico; XP é cenário de adoção. A preferência OIDC considera uso atual relatado na VIP, não é homologação do novo produto. A adoção do produto/decisões finais continuam condicionadas aos gates da POC, inclusive WPO365 OIDC como alternativa.

## 1. Decisões de projeto

| ADR | Proposta | Alternativa e limite |
|---|---|---|
| ADR-001 | Hipótese C: plugin próprio, OIDC-first, biblioteca consolidada; B1 WPO365 como rival real | Se B1 provar a governança e custo inferior, reabrir decisão. Não implementar SAML em paralelo |
| ADR-002 | Monólito modular PHP distribuído como plugin, namespace exclusivo e núcleo de negócio puro | Não microserviço ou framework de DI. Composer, composição explícita e interfaces nas fronteiras |
| ADR-003 | Uma organização/tenant configurado por implantação, escopo explícito por projeto/site | Multi-tenant arbitrário não pertence à POC. Reutilização do pacote não significa aceitar qualquer tenant |
| ADR-004 | Associação corp por tenant + oid normalizados e validados; identidade genérica futura por issuer + sub | E-mail/UPN/domínio são perfil, jamais vínculo automático. Migração supervisionada |
| ADR-005 | Projeção durável de autorização por escopo e bloqueio dominante; sessão WP gerida separadamente | Não confiar somente em roles, cookie, IdP token ou cache. TTL e política em cada acesso corporativo |
| ADR-006 | D1 em lab, D2 na adoção com requisitos rápidos: reconciliador local + canal autoritativo de revogação quando disponível | Sem prometer revogação global só com SCIM/cron; serviço central novo apenas se necessário |
| ADR-007 | POC single-site; isolamento multisite como gate posterior | Rede WP compartilha identidade e sessões; não liberar modo rede até validar escopo e efeitos colaterais |

## 2. Contexto e fronteiras

```mermaid
flowchart LR
  U["Navegador do colaborador"]
  IdP["IdP OIDC (Entra ou IdP de laboratório)"]
  IAM["Fonte de grants e lifecycle (fixture/IAM)"]
  subgraph WP["Instalação WordPress (trust boundary)"]
    E["Entradas WP: login, callback, admin, CLI, jobs"]
    A["Application services"]
    D["Domain: política / identidade / lifecycle"]
    I["Adaptadores WP + OIDC + fonte"]
    DB[("DB durável + WordPress users")]
    C["Cache descartável"]
    S["Sessões/roles WP"]
    E-->A-->D
    A-->I
    I-->DB
    I-->C
    I-->S
  end
  U-->E
  U<-->IdP
  I<-->IdP
  IAM-->I
  I-->L["Auditoria / métricas"]
```

Fronteiras: navegador não confiável; IdP validado por configuração e biblioteca; fontes de lifecycle autenticadas para escopo; banco e runtime WP são infraestrutura confiável com acesso restrito; entradas de gestão e jobs não dispensam autorização; log externo recebe apenas dados mínimos; deployments e plugins com capacidade de executar código são fronteira operacional distinta. Ator que controla código ou banco pode desativar a aplicação: registrar risco residual e controlar por deploy, monitoramento e operação, não prometer proteção absoluta.

## 3. Estrutura de código proposta

```text
corporate-sso/
  corporate-sso.php           # bootstrap mínimo
  composer.json
  composer.lock
  src/
    Domain/
      Identity/
      Access/
      Lifecycle/
    Application/
      Authentication/
      AccessManagement/
      Reconciliation/
      Ports/
    Infrastructure/
      Oidc/
      AuthorizationSource/
      Persistence/
      Observability/
    WordPress/
      Hooks/
      Admin/
      Cli/
      Cron/
    Bootstrap/
  tests/
    Unit/
    Integration/
    Contract/
    Security/
    Fixtures/
  docs/
  phpcs.xml.dist
  phpstan.neon.dist
  phpunit.xml.dist
```

O namespace final depende de nome/licença do produto. **Domain sem WordPress ou biblioteca OIDC**: value objects IdentityKey, ProjectScope, Grant, AccessDecision; regras de elegibilidade, role mapping, precedência e transições, sem HTTP/DB/tempo global. Application orquestra login, grant, revogação, reconciliação e migração. Ports são capacidades efetivas, não interface para cada classe. Infrastructure implementa cliente OIDC (delegado à biblioteca), persistence, fonte e audit; WordPress integra hooks, roles e sessão. Bootstrap compõe instâncias e configura handlers; não usar service locator global, singleton de estado por request ou chamadas WP no domínio. Classes pequenas e coesas; evitar abstrações para protocolo não implementado.

### Contratos conceituais (sem implementação)

| Porta | Contrato mínimo | Invariante |
|---|---|---|
| IdentityProvider | iniciar e concluir autenticação; retorna identidade verificada ou falha tipada | claims brutas e tokens não atravessam ao domínio; biblioteca valida transação |
| AuthorizationSource | obter grants/elegibilidade por identidade e escopo; reconciliar alterações | declarar fonte, completude, instante observado, versão ou marcador opaco; desconhecido != ativo |
| IdentityRepository | localizar vínculo, criar vínculo único, atualizar perfil | nenhum matching por atributo mutável; conflito explícito |
| AccessStateRepository | recuperar decisão e salvar transição com controle concorrente | bloqueio durável, monotonicidade, CAS/transação; não perder revogação |
| UserDirectory | resolver/associar WP_User, criar quando explicitamente permitido, aplicar projeção de roles | preservar ID, autoria, limites e tipo de conta |
| SessionManager | emitir sessão WP após autorização, invalidar sessões corp e credenciais alternativas pertinentes | não emitir se estado mudou; falhas não desfazem bloqueio; escopo de efeito colateral testado |
| AuditSink | registrar evento seguro e correlação | não incluir segredo, token, código, cookie; falha observável |
| Clock | tempo UTC fornecido ao domínio | determinismo em unit tests |

No início, fonte simulada e implementações mínimas de portas. Escolher interfaces HTTP PSR ou adaptador da WP HTTP API conforme biblioteca e teste VIP, sem trocar validações da biblioteca para contornar incompatibilidade.

## 4. Fluxo de autenticação

```mermaid
sequenceDiagram
 participant U as Usuário
 participant W as Entrada WordPress
 participant O as Adaptador OIDC
 participant I as IdP
 participant P as Política local
 participant D as Repositório
 participant S as Sessão WP
 U->>W: Iniciar login
 W->>O: Nova transação vinculada a browser e escopo
 O-->>U: Redirecionamento autorizado
 U->>I: Autenticação no IdP
 I-->>U: Retorno do code para redirect URI
 U->>W: Callback
 W->>O: Concluir transação
 O->>I: Troca de code pelo cliente servidor
 O-->>W: Identidade validada ou falha
 W->>P: Decidir elegibilidade e grant
 P->>D: Vínculo e autorização durável
 alt Autorizado, vínculo consistente
  W->>S: Sessão local com versão de autorização
  S-->>U: Acesso ao projeto
 else Sem grant, vínculo em conflito ou falha
  W-->>U: Negar acesso sem alterar privilégios
 end
```

OIDC v2, cliente confidencial do servidor, Authorization Code Flow + PKCE S256, state/nonce independentes e vinculados à transação, redirecionamentos fixos allowlist e validade curta. Biblioteca valida assinatura, algoritmo/chave, issuer, audience, tenant, nonce, subject/oid e claims temporais, conforme perfil; exigir resultado de verificação inequívoco. Só autorizar tenant configurado, account type/elegibilidade e grant explícito; não assumir que claim de identidade basta como autorização. Não usar ID token como credencial Graph. Se não há necessidade de access/refresh token, descartá-los; Graph/job usa identidade de serviço separada e permissões mínimas após aprovação real. O domínio recebe identidade validada e atributos mínimos, não token bruto. Não armazenar client secret em DB/autoloaded options.

Transação de login não pode ser apenas estado global PHP ou transient de disponibilidade indefinida: armazenar temporariamente no servidor com vínculo ao navegador, TTL e consumo atômico; dados criptográficos da biblioteca mantidos por sua API segura, sem construir implementação OIDC própria. Sem segredo real no repositório. Callback dedicado, não cacheado e sem open redirect. Falha não autentica conta e mensagem ao usuário não revela detalhe de IdP. Se revogação concorre com callback, consultar estado durável novamente antes de sessão e verificar versão no uso posterior; POC comprova que autorização não revive.

## 5. Integração WordPress e fronteiras VIP

- WP_User local obrigatório para atribuição de autoria/editoria. Somente contas corporativas marcadas e vinculadas são administradas pelo plugin; nunca inferir pelo domínio. Contas independentes permanecem em seus fluxos.
- Login local, recuperação de senha, Application Passwords, REST, XML-RPC e plugins terceiros devem ter cobertura explícita. POC single-site considera corp SSO-only; credenciais alternativas corp bloqueadas. O mapeamento de roles/caps nativas não é suficiente para impedir uso de sessão desatualizada.
- Hooks candidatos (não adequação garantida): determine_current_user, authenticate, map_meta_cap/user_has_cap, disponibilidade de Application Passwords, operações de gestão e sessão. Verificar ordem e cobertura em WP real, inclusive REST, AJAX, XML-RPC e interações com Auth0/coexistência. API WP_Session_Tokens::destroy_all invalida sessões WP de usuário; rechecagem de política e mecanismos alternativos também necessários. Multisite pode invalidar mais de um site; medir e documentar efeito antes de liberação.
- Exceção VIP Support/Jetpack quando aplicável, segregada por identidade/contexto e acesso mínimo auditável. Não oferecer fallback genérico a contas corp suspensas. 2FA/política VIP e Conditional Access a validar na adoção. Proteção do site inteiro fora da primeira POC; foco no login e superfícies protegidas.
- VIP documenta variáveis por ambiente, custom tables com prefixo e dbDelta, Memcached e transients efêmeros, Cron Control não voltado ao tempo real. Preferir configuração por ambiente e API WP, sem depender de sessão PHP global, filesystem persistente ou cron como única proteção. Ausência de PHP session não é dogma: candidato que exija sessão scoped deve demonstrar compatibilidade e custo; privilegiar abstração de transação e footprint reduzido.
- Custom tables só onde unicidade, CAS/consulta e auditoria justificam. Usar prefixo WP, upgrade versionado e índices, sem schema DDL em cada request; definir estratégia real de primary/replica e leituras consistentes antes de prometer SLO. A POC usa DB local, não replica VIP. Não replicar cache positivo vencido.
- Configuração deploy por ambiente, HTTPS, segredos fora de DB/repo, pacote reproduzível e proteção contra colisão de Composer entre plugins. Validar PHP/WP suportados pelo produto e VIP; proposta POC PHP 8.3 como baseline reproduzível e CI adicional 8.4/8.5 se libs compatíveis; versão exata decidida no setup com security support verificado. Não assumir versões do ambiente corporativo.

### 6. Fontes (consulta 22/12/2026)

[Entra OIDC](https://learn.microsoft.com/en-us/entra/identity-platform/v2-protocols-oidc), [code flow](https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow), [claims](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference), [OIDC Core](https://openid.net/specs/openid-connect-core-1_0.html), [RFC9700](https://www.rfc-editor.org/rfc/rfc9700.html), [revogação](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access), [destroy_all](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/), [determine_current_user](https://developer.wordpress.org/reference/hooks/determine_current_user/), [map_meta_cap](https://developer.wordpress.org/reference/hooks/map_meta_cap/), [application passwords](https://developer.wordpress.org/reference/hooks/wp_is_application_passwords_available_for_user/), [VIP SSO](https://docs.wpvip.com/security-controls/wordpress/sso/), [custom tables VIP](https://docs.wpvip.com/databases/custom-tables/), [secrets](https://docs.wpvip.com/infrastructure/environments/manage-environment-variables/), [object cache](https://docs.wpvip.com/caching/object-cache/), [Cron Control](https://docs.wpvip.com/wordpress-on-vip/cron-control/), [PHP sessions](https://docs.wpvip.com/wordpress-on-vip/php/php-sessions/), [PHP versions](https://docs.wpvip.com/wordpress-on-vip/php/versions/), [WP versions](https://docs.wpvip.com/wordpress-on-vip/wordpress-upgrades/). APIs candidatas, efeitos e ordem de execução precisam teste; documentos não comprovam execução. O ticket VIP registrado no Stage 00 não impõe SAML e o uso OIDC atual é relato do responsável, não inspeção de produção.
