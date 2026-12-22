# Stage 02 — Modelo de identidade, autorização e lifecycle

**Status:** desenho proposto, sem implantação. Preservar GOV-T01..09 e SLOs propostos do Stage 00; políticas específicas de adoção, licenciamento e fonte autoritativa aguardam confirmação. Todos os exemplos são conceituais, com dados fictícios.

## 1. Separar identificação, grant e sessão

A conta corp é identidade marcada e vinculada; não basta domínio, UPN, usuário WP existente, grupo genérico ou autenticação no IdP. Cada implantação aceita tenant explicitamente configurado; cada site/projeto tem escopo estável. Identidade = provider + tenant + identificador de objeto Entra (oid), do issuer/audience validados; não incluir e-mail na chave. Se conta é recriada com novo oid, tratar como nova identidade. Manter IDs/autorias antigos, sem religar por e-mail. Futuro IdP genérico precisa de revisão própria de issuer+sub e namespace. Multi-org/multi-tenant arbitrário não entra no MVP.

### Regras de acesso

**Conceder somente quando todas condições forem verdadeiras:** transação/login validado (ou sessão WP corp validamente emitida), identidade vinculada e elegível, tenant esperado, grant ativo explícito para escopo, autorização não vencida, ausência de bloqueio, role aprovada dentro do teto e versão de política compatível. Qualquer parte desconhecida ou falha de estado: não conceder corp. A política de acesso não pode depender de um hook opcional de login.

| Modo | Origem da decisão | Regra |
|---|---|---|
| Manual (primeiro na POC) | Grant local autorizado por operador com capability específica, identidade já verificada | Inicialmente nenhuma conta provisionada por login; grant tem escopo, role aprovada, data e expiração/revalidação. Operador não pode anular suspensão autoritativa |
| Gerenciado por Entra (evolução) | Assignment por projeto + App Role ou grupo aprovado, fonte autoritativa consultável | Assignment autentica elegibilidade, role mapeada permite acesso local; negar ambiguidades. Claims são snapshot, não substituem verificação de lifecycle |
| Híbrido (somente após decisão) | Autoridade Entra + grant local restritivo | Interseção: role manual pode reduzir, não elevar acima da política autoritativa. Bloqueio prevalece; não combinar roles por união permissiva |

O modo manual não dispensa verificar elegibilidade continuada da identidade (desligamento) pela fonte de identidade; distinguir validade do grant administrativo da validade da observação autoritativa. No lab, uma fixture reproduz os dois sinais. Em produção não renovar o TTL de elegibilidade por mera existência do grant local.

Operação de concessão: escolher origem e escopo, validar elegibilidade e aprovação, gravar grant explícito com role(s) allowlist, expiração e evidência auditável, criar vínculo supervisionado quando houver conta existente. Auto-provisionamento default OFF; exceção opt-in para identidade previamente autorizada, criação com mínimo privilégio e invariantes de unicidade. Login não pode criar usuário sem grant; grant pendente não autentica.

Não guardar roles por nome de grupo ou email. Configurar mapeamento estável por ID de grupo/App Role (e versão de política), tratar overage e nested groups conforme fonte real. Em POC, role corp gerida única selecionada de allowlist de capacidades/restrições; nenhum admin/super admin por default. Múltiplas roles e custom caps precisam regra de precedência explícita. Não modificar roles de usuários de outros fluxos. Se conta foi usada para fluxos mistos, não migrar automaticamente; resolver conflito. Privilégios geridos devem ser removidos/projetados no downgrade; autorização efetiva deve bloquear se a projeção WP está atrasada ou inconsistente. Admin local que opera dentro da interface de gestão não pode elevar acesso além do grant; quem controla deploy/DB é outra fronteira.

## 2. Estados e transições

| Estado | Pode autenticar corp? | Transição autorizada |
|---|---|---|
| Unknown (não vinculado) | Não | Aprovação + vínculo verificado |
| Pending (aguarda vínculo/confirm.) | Não | Ativação após evidências completas |
| Active | Sim se grant válido | Refresh autoritativo, redução ou suspensão/revogação |
| Suspended | Não | Reativação explícita pela autoridade competente, com nova versão |
| Revoked | Não | Novo grant aprovado, não simples evento positivo ou login; preservar história |
| Expired (derivado do tempo) | Não | Nova autorização válida, jamais só por relógio retrocedido |
| Error/incomplete | Não para concessões. Sessão previamente ativa só até validade, se bloqueio conhecido negar imediatamente | Reconciliar, alertar, processar snapshot completo |

Distinguir block global da identidade (desligamento/suspensão), grant por escopo (acesso ao projeto) e sessão local. Permissão de projeto não prevalece sobre block global. Decisão durável inclui geração de suspensão e versão por fonte/escopo. Versões opacas de Graph/SCIM não são comparáveis universalmente: adaptador deve fornecer uma ordem confiável da fonte quando disponível; senão, reconsultar estado autoritativo e manter bloqueio conhecido até reativação explícita. Não resolver conflitos por timestamp do cliente. Evento de revogação recebido e autenticado não pode ser descartado por cache positivo. Deduplicação por origem + event_id; controle concorrente em estado durável; reconciliação incompleta/falha não se interpreta como ausência de todos os grants. TTL deve expirar mesmo sem jobs.

## 3. Persistência lógica (não DDL final)

| Registro lógico | Campos essenciais | Restrições e índices |
|---|---|---|
| Binding | binding_id, provider, tenant_id, oid, wp_user_id (opcional enquanto pending), status, criado/atualizado | unicidade de (provider, tenant, oid) e WP user vinculado; sem duplicação/collision; ambiente isolado |
| Access grant | binding_id, project_id, source_id, policy_version, mapped_role, expires_at, active/blocked, version/epoch, observed_at | unique (binding_id, project_id), índices por expiry, scope; sem grant ambíguo; block global em binding ou registro separado |
| Reconciliation cursor | source_id, project_id, marker, last_success, completeness, health | checkpoint durável; confirmar depois da aplicação consistente; marker opaco |
| Revocation record / job | event_id, source_id, binding_id, scope, action, result, attempts, timestamps | dedup unique, retry até confirmação; alerta backlog/falhas; não salvar corpo sensível |
| Login transaction | id opaco, correlator, contexto browser/escopo, estado transitório da biblioteca, expires_at, consumed_at | curto TTL, consumo único e atômico; sem dados além do necessário; exclusão por rotina |
| Audit event | event_id, correlation, actor/source ID, sujeito pseudonimizado ou ID interno, scope, previous/new state, policy version, result, timestamp | append-only lógico e retenção definida; acesso restrito, sem tokens/segredos |

Escolha inicial: tabelas específicas prefixadas quando invariantes de unicidade/CAS exigirem; não usar só usermeta/options para grants concorrentes. Em single-site usar prefixo WP. Multisite demanda decisão distinta sobre vínculo compartilhado e grant por site, schema e escopo de revogação; não aprovar suporte ainda. WP_User nativo guarda ID/autoria; usermeta só atributos mínimos auxiliares, nunca única fonte de bloqueio. Evitar dados autoloaded e armazenamento de credenciais; segredo por ambiente. Nunca apagar usuário em deprovisionamento por padrão.

Arquitetura de persistência precisa garantir leitura consistente de bloqueio e atualização atômica de versão. Não presumir transação entre tabelas próprias, WP hooks, sessão e sistema externo: primeiro consolidar block durável; depois projeção/revogação como ações idempotentes com confirmação/retry; caso falhe, negar acesso pela política e alertar. Reconciliar discrepâncias no próximo job. Para grant, persistir decisão, efetivar vínculo/projeção, confirmar consistência antes de sessão; falha não libera. WP e plugin observers podem disparar efeitos fora de transação, tratar explicitamente. Usar uma consulta indexada por identidade/escopo por requisição corporativa como baseline, memoizar apenas no request; cache positivo persistente não é v1 default até medição/garantia de consistência. Bloqueios devem sobreviver limpeza do cache e rollback compatível.

## 4. Revogação e governança distribuída

```mermaid
flowchart TD
 A["Revogação pela fonte autoritativa"] --> B["Evento ou reconciliação autenticada"]
 B --> C["Persistir bloqueio/versão"]
 C --> D["Negar acesso corp em qualquer nova requisição"]
 C --> E["Atualizar roles e invalidar sessões WP"]
 E --> F["Confirmar efeito ou retry + alerta"]
 D --> G["Auditoria e medição"]
 F --> G
```

Revogar globalmente ou por projeto; reduzir role é atualização de grant e invalidação da autorização anterior. Usar WP_Session_Tokens para invalidar sessões corporativas do usuário e camada de policy para negar nova requisição; verificar Application Passwords/cookies, REST, XML-RPC, admin/AJAX, reset e outras autenticações. WP_Session_Tokens não é garantia de revogação de todos os canais nem de cancelamento retroativo de operações já executadas. Ações de alta criticidade devem revalidar antes de commit quando viável; nenhuma garantia de interromper request em andamento. Multisite e contas mistas precisam testes de efeito colateral. Preservar contas e roles independentes; nunca fazer revogação global indiscriminada de usuários WP.

D1 em laboratório: fixture autoritativa e relógio injetável, 2 destinos simulados e um WP real em integração, reconciliação por job e manual explícito (CLI dev-only, sem endpoint externo genérico). D2 em adoção: IAM/evento autenticado, fan-out, confirmação por destino, fallback reconciliador. Não criar canal de webhook exposto antes de confirmar origem, autenticação, autorização por scope, integridade/replay e capacidade operativa. SCIM em non-gallery usa ciclos ~40 min segundo Microsoft, não atende sozinho 15 min/2 min. Não depender de WordPress Cron para emergência. Se não existir origem rápida conforme SLO, registrar bloqueador da adoção, avaliar serviço central novo ou ajustar SLA com responsável; não prometer prazo.

## 5. Métricas e falha fechada

| Medida | Meta proposta anteriormente | Medição futura |
|---|---|---|
| Revogação/redução normal | p95 ≤5 min, máximo ≤15 min | t0 evento autoritativo, t1 detection, t2 block durável, t3 primeira negativa confirmada em todos destinos/canais |
| Emergência | p95 ≤60 s, máximo ≤2 min | t0 comando aceito, t3 negativa confirmada, alerta quando destino offline |
| TTL de autorização | ≤15 min normal, ≤2 min sensível se fonte sustentável | testar relógio, freshness, falha, recuperação, stale cache |
| Sessão administrador | inatividade 30 min, vida absoluta 8h | medição com sessão real e política aprovada, não confundir TTL |
| Reconciliação | incremental ≤5 min se aplicável, completa diária | coverage, atraso, cursor, backlog, divergência, última execução bem-sucedida |

Objetivos não aprovados e não equivalem à garantia de serviço Microsoft ou VIP. Reportar máximo, p95, n, cenários e pior destino; com amostra pequena não inferir SLA. Discrepância de RH→IAM reportar separadamente. Em caso de falha dos serviços, grant vigente não se estende automaticamente; expiração bloqueia corp. Não desativar em massa diante de snapshot parcial. Retentativas limitadas com backoff/jitter, respeito a limites, checkpoint após confirmação; alerta conforme política, fail-closed para novas concessões/renovações sem fonte confiável. Não usar cache stale positivo para identidade já bloqueada. Segurança contra rollback: migração de dados monotônica e compatível, impedir retorno a versão que ignora bloqueio por gate operacional; em incidentes, modo de contenção separado do plugin. Desativar plugin pode desativar enforce: nunca confundir rollback com remoção de proteção; monitoramento de versão e teste de contenção são condições de rollout.

Fontes: [Entra ID claims](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference), [groups e app roles](https://learn.microsoft.com/security/zero-trust/develop/configure-tokens-group-claims-app-roles), [SCIM](https://learn.microsoft.com/en-us/entra/identity/app-provisioning/use-scim-to-provision-users-and-groups), [revogação](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access), [WP tokens](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/), [VIP cache](https://docs.wpvip.com/caching/object-cache/), [VIP cron](https://docs.wpvip.com/wordpress-on-vip/cron-control/). Conceitos documentados, testes ainda não executados.
