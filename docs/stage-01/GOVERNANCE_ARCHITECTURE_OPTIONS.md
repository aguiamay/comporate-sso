# Stage 01 — Alternativas de governança de identidades

**Data:** 22/12/2026. Proposta de produto genérico em laboratório. Requisitos de Stage 00 preservados; hipóteses, SLO e responsáveis precisam validação para adoção corporativa. Ainda não é desenho detalhado ou implementação.

## 1. Invariantes e modelo lógico

Separar autenticação, identidade e autorização. Autoridade externa (Entra/IAM) controla se e onde a identidade pode acessar; WordPress projeta a decisão em uma conta local sem destruir autoria. Identidade Entra: tenant + oid validado; atributo de exibição mutável não faz vínculo. Levar em conta convidados/B2B, contas não humanas e usuários de outros fluxos, negando por padrão quem não é elegível. Modelar projeto/site explicitamente, incluir site no escopo de grant.

Estados conceituais: desconhecido, pendente de aprovação, ativo (grant explícito + validade), suspenso, revogado. Registro de decisão com identidade, escopo, role autorizada, versão/epoch, expiração, origem, responsável e timestamp. Uma decisão de bloqueio conhecida prevalece sobre informações positivas atrasadas, até reautorização explícita por fonte legítima e mais recente. Não tratar falta de dado como permissão.

Cada requisição protegida verifica decisão local válida, sem depender de uma chamada Graph síncrona em toda página. Invalidação de sessões complementa a verificação de autorização; impedir reutilização do cookie antigo e reentrada por outros canais corporativos. Contas de clientes, serviço, suporte VIP e break-glass independentes continuam segregadas; exceções de serviço não ampliam acesso de colaboradores. Revogação preserva WP_User, IDs, autoria, posts e auditoria; retenção conforme política de adoção. Recontratação com outro oid exige novo vínculo/revisão, não recuperação automática de privilégios.

## 2. Fontes de autorização e sincronização

| Mecanismo | Benefício | Limitação e validação |
|---|---|---|
| Assignment por Enterprise App + App Roles | Permissão por projeto e roles sem usar e-mail/domínio | Token é snapshot; não fecha sessões WP existentes; licença/configuração de grupo e mapping precisam validar |
| Claims de grupos | Facilita integração com grupos já existentes | Overage, nested groups, diretório e política; não considerar claim ausente como grant; eventual resolução Graph permitida |
| Graph polling / delta | Incremental, reconciliar estado de objetos sem consultar diretório completo a cada request | Confirmar endpoints específicos para assignment, appRole, elegibilidade e grupo; delta não garante cobertura de todo vínculo; throttling, paginação, token de delta, consistência eventual, segredo/consent |
| Graph notifications | Indicar mudança e acelerar revalidação | Evento é sinal, não decisão final; recursos suportados, permissões, renovação, atraso, perda/duplicação, endpoint e replay; reconciliação obrigatória |
| SCIM por projeto | Provisionamento/desprovisionamento interoperável pelo IdP; destino menor, pode manter ID | Microsoft documenta ciclos ~40 min em non-gallery; não suficiente sozinho para máximo normal de 15 min ou emergência 2 min. Validar licença e suporte a usuários/grupos do candidato |
| Evento IAM corporativo | Revogação de origem confiável com possibilidade de fan-out e confirmação | Disponibilidade não comprovada; garantir autenticação, escopo, entrega, idempotência, auditoria, reprocessamento |
| Operação emergencial | Bloqueio com autorização e confirmação independente do polling | Controle de privilégios, autenticação robusta, trilha, destinos offline e falhas; não declarar êxito sem confirmação |
| Serviço central de autorização | Uma projeção e fan-out para muitos destinos; menor duplicação de leitura Graph | Novo serviço crítico, disponibilidade, credenciais, custos, observabilidade e plantão; só se necessidade/capacidade forem comprovadas |

Fontes (consulta 22/12/2026): [App roles e group claims](https://learn.microsoft.com/security/zero-trust/develop/configure-tokens-group-claims-app-roles), [assignment](https://learn.microsoft.com/en-us/troubleshoot/entra/entra-id/app-integration/error-code-AADSTS50105-user-not-assigned-role), [SCIM Entra](https://learn.microsoft.com/en-us/entra/identity/app-provisioning/use-scim-to-provision-users-and-groups), [provisioning](https://learn.microsoft.com/en-us/entra/identity/app-provisioning/how-provisioning-works), [delta](https://learn.microsoft.com/en-us/graph/delta-query-overview), [notifications](https://learn.microsoft.com/en-us/graph/change-notifications-overview). A documentação confirma conceitos, não licenças do adotante, cobertura específica ou prazo garantido. [Revogação Entra](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access) explica que a sessão própria é responsabilidade da aplicação; [API WordPress destroy_all](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/) é componente útil, não prova que todos os canais sejam revogados.

## 3. Modelos de topologia

- **D1 — plugin por destino + fonte comum + sincronização periódica:** provisionamento opcional e desligado por padrão. Próprio plugin mantém projeção durável escopada, sessão e política; jobs de reconciliação com checkpoint e fonte Graph ou fixture. Simples e isolável em laboratório, mas leitura multiplicada por N e atraso do job; não promete emergência global.
- **D2 — plugin por destino + canal de revogação autoritativo, reconciliação:** evolução recomendada, caso já exista IAM capaz de fan-out. Eventos autenticados com confirmação, estado local e prazo de frescor; falha exige alerta e expiração protetiva. Não precisa criar microsserviço novo se o IAM já prover o canal.
- **D3 — serviço central novo + plugins locais:** centraliza ingestão Graph, políticas e fan-out; útil quando N e volume, limites ou disponibilidade justificarem custo. Dependência e risco operacional adicionais. Não introduzir antes de provar que D2 é inviável.
- **D4 — SCIM gerenciado + mecanismo de revogação complementar:** aplicável a WPO365/miniOrange, reaproveita manutenção de usuários mas exige garantia sobre sessões, evento rápido e stale state. Não usar somente SCIM para SLO proposto.

**Recomendação:** D1 como primeira hipótese de POC pessoal, evoluindo para D2 antes de adoção com exigência de revogação rápida. Não confundir D1 aprovado como demonstração com cumprimento do SLO corporativo. D4 é candidato se solução pronta passar nos gates. D3 é contingência arquitetural. VIP [Cron Control](https://docs.wpvip.com/wordpress-on-vip/cron-control/) executa jobs por infraestrutura própria e não recomenda cron como mecanismo de tempo real; usar para reconciliação, não prometer prazo emergencial apenas com scheduler. Em WordPress local prever agendamento externo confiável para integração. Cache pode acelerar, nunca ser única fonte do bloqueio.

## 4. Objetivos propostos (não aprovados)

| Operação | Proposta Stage 00 | Evidência para aceite futuro |
|---|---|---|
| Revogação/redução normal | p95 ≤5 min; máximo ≤15 min | t0 evento autoritativo, t1 detecção, t2 gravação/invalidação, t3 primeira negativa em todos os destinos/canais; medir pior destino |
| Emergência | p95 ≤60 s; máximo ≤2 min | t0 comando aceito, t3 negativa confirmada, alerta destino não confirmado |
| Frescor de autorização | TTL máx. 15 min normal, ≤2 min sensível se fonte sustentável | relógio, cache, erro, atraso, indisponibilidade, negar quando expirar |
| Sessão administrativa | 30 min inativa, 8h absoluta | timeout real, reautenticação conforme política |
| Reconciliação | incremental ≤5 min quando possível, completa diária | checkpoints, cobertura, drift, falha, retries e alertas |

TTL curto melhora contenção mas pode bloquear acesso em falha de infraestrutura: testar capacidade e negociar SLO/UX. Medir evento de RH separado de evento de IAM para evidenciar atrasos. Não usar polling de 5 min como garantia de 5 min; latência de origem + coleta + aplicação + confirmação. Eventos duplicados/fora de ordem tratados por identidade e versão, registro durável e idempotência; se fonte não oferece versão adequada, reconsulta autoritativa e bloqueio prevalecente. Um snapshot incompleto ou erro não significa retirar todos usuários em massa: marcar sincronização incompleta, alertar e deixar prazos de autorização vencerem.

## 5. Dez cenários comparativos de comportamento esperado

Todos os resultados abaixo são metas, não testes realizados. A = modernização em tese exige estes mesmos controles; B = WPO365/miniOrange a verificar ou complementar; C = produto próprio a provar em testes.

| Cenário | A — legado modernizado | B — pronto/adaptado | C — novo, D1→D2 |
|---|---|---|---|
| 1 Concessão explícita | Reescrever decisão e vínculo | Confirmar grant por projeto e matching imutável | Grant autorizado cria/associa usuário preservando ID; sem grant, nega |
| 2 Mudança de área | Remover role residual, não só adicionar | Confirmar downgrade fora do login e em sessão ativa | Atualiza role/caps efetivas e invalida sessões conforme decisão |
| 3 Desligamento ativo | Novo lifecycle e sessão | SCIM/soft delete documentados; sessão e prazo não comprovados | Bloqueio durável, remover privilégios, invalidar sessões, negar em todas as vias |
| 4 Emergência | Novo canal e confirmação | Exigir API/hook confiável e confirmação; SCIM só insuficiente | D2 fan-out autoritativo; confirmar destino e alertar falhas, D1 não garante |
| 5 IdP/Graph indisponível | Revisar cache e defaults | Verificar stale cache, expiração e defaults | Novos logins sem validação negados; não conceder a partir de estado desconhecido; expiração de grant e alertas |
| 6 Evento duplicado/atrasado | Novo controle | Evidência não encontrada | Idempotência; atualizar apenas decisão válida; bloqueio dominante |
| 7 Projeto perde sync | Novo monitor de frescor | Evidência não encontrada | Último checkpoint, alerta, negar acesso corporativo após validade |
| 8 Admin local devolve role | Reescrever precedência | Confirmar extensão e proteção de papéis geridos | Role manual limitada; bloquear autorização prevalece; drift auditado |
| 9 Rollback da versão | Migração/compatibilidade de estado | Validar fornecedor e extensão, rollback seguro | Estado de bloqueio preservado; rollback não pode reativar versão sem enforcement, prever contenção independente |
| 10 Identity válida sem grant de projeto | Novo filtro, autorização | Confirmar assignment e scope do WP, sem bypass por email ou login local | Deny-by-default, sem provisionamento, sem alteração de conta |

Em qualquer alternativa, proteger operações privilegiadas, REST, reset, Application Passwords, XML-RPC, cookies existentes e outros mecanismos utilizados pela instalação. Mapear caso específico de Auth0/assinantes/contas de serviço; não bloquear públicos independentes. Administrador com controle de deploy/banco é fronteira de confiança distinta: a solução não pode prometer proteção contra ator que controla integralmente o host/plugin; usar controles organizacionais e auditoria para essa fronteira.

## 6. Responsabilidades e decisão de adoção

No laboratório: mantenedor do plugin controla fixtures e identidades fictícias, sem dependência XP. Na adoção: IAM/RH como autoridade de vínculo e desligamento; donos dos sites aprovar grant por escopo; AppSec aprovar política, SLO e emergência; plataforma operar jobs, logs, incidentes; plugin aplica política e gera evidência. Confirmar licenças, claims, consent mínimo, autenticação de workload, limites, entrega/fan-out, auditoria e privacidade. Não conceder Directory.Read.All por conveniência, selecionar permissões mínimas por operação na arquitetura detalhada. Planejar teste de carga e revogação multiprojeto no Stage 03.
