# Stage 00 — Requisitos de governança de identidades

**Data:** 21/12/2026. Proposta para discussão com IAM, Cybersecurity e responsáveis WordPress. A referência upstream, revalidada na cópia local no Stage 00.A, contém matching e atribuição de roles no login. A implementação customizada da XP não foi disponibilizada. A análise de riscos do upstream não comprova comportamento ou vulnerabilidades em produção.

## 1. Princípios e modelo de identidade

GOV-01. O Entra é fonte autoritativa para identidade, status funcional e direito de acesso à aplicação corporativa. A equipe IAM define tenant, política para convidados, critérios de vínculo ativo, requirements de MFA/Conditional Access, assignment e grupos/App Roles. O WordPress mantém autorização local, capabilities, sessão, auditoria das ações e histórico. Uma autenticação bem-sucedida somente habilita acesso após avaliação de autorização com escopo do projeto.

GOV-02. Single tenant é preferencial e requer confirmação. Validar autoridade/issuer exatos e tenant autorizado, origem de token e identidade imutável. Para OIDC Entra, propor chave de vínculo `(tid, oid)`, com validação de `sub` no contexto do client; para SAML avaliar identificador imutável emitido e namespace do issuer equivalente. UPN, e-mail e atributos de domínio são mutáveis e servem a exibição/conciliação supervisionada. Domínios corporativos múltiplos pertencentes ao tenant não constituem autorização independente. Guests/B2B, conta pessoal, service principals e membros não colaboradores exigem política explícita; deny by default. [Referência de claims](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference).

GOV-03. Para cada projeto/rede/site, vínculo único de identidade externa ao WP_User e registro de cada concessão. Identidades de corp, clientes, assinantes, integrações, contas de serviço e suporte têm política apropriada. Nenhuma conta externa existente pode ser apropriada por coincidência de e-mail. Bloqueio corporativo vale em qualquer canal, inclusive se o plugin estiver parcialmente indisponível, observando a estratégia operacional.

GOV-04. Estados propostos: sem vínculo, pendente de aprovação, ativo, suspenso, desligado/inativo, revogado emergencialmente e órfão/em investigação. Cada transição tem causa, responsável, instante, geração de política e evidência. Bloqueio emergencial prevalece sobre sincronização ordinária; reativação exige aprovação e verificação de identidade/assignment. Evento anterior ou fora de ordem não pode reativar bloqueio mais recente.

## 2. Ciclo de vida

| Evento | Ação IAM/RH | Ação WordPress / responsável do projeto |
|---|---|---|
| Admissão | Criar identidade, vínculo de empregado, MFA e regras de conta. | Estado sem acesso; sem criação automática por padrão. |
| Concessão | Aprovação, assignment da aplicação e escopo mínimo. | Verificar autorização, criar vínculo aprovado ou WP_User por provisionamento opt-in, atribuir role mínima, registrar. |
| Mudança de área | Remover direitos antigos, conceder novos após aprovação, reavaliar grupos/roles. | Atualizar capabilities por projeto, revogar sessões quando privilégio diminuir e exigir nova avaliação. |
| Elevação | Aprovação temporária quando possível, segregação de funções e MFA. | Permitir apenas mapeamento aprovado, expiração e reautenticação reforçada para operações sensíveis. |
| Remoção de privilégio | Remover role/grupo ou assignment específico. | Remover capabilities geridas e exceções que excedam a política, invalidar sessão relevante e confirmar enforcement. |
| Suspensão | Desabilitar ou revogar assignment temporário e registrar causa. | Bloquear imediatamente ao receber estado, invalidar sessões e credenciais alternativas. |
| Desligamento | Evento autoritativo RH/IAM, desabilitar identidade e revogar refresh/sign-in sessions conforme runbook. | Bloquear corp em todos canais e projetos, revogar tokens, manter WP_User e autoria. |
| Recontratação | Confirmar identidade original ou novo oid, novo assignment e aprovações. | Revisar vínculo anterior. Se mudou oid, processo supervisionado de reconciliação; não herdar permissões antigas automaticamente. |
| Emergência | Cybersecurity dispara bloqueio global, IAM desabilita e revoga no Entra. | Bloqueio com prioridade, fan-out com confirmação dos projetos, revogação imediata e escalonamento de falhas. |
| Conta órfã / drift | IAM investiga ausência, atributo inconsistente, concessão divergente. | Quarentena do vínculo corp, preservar histórico, resolver com responsável, nunca excluir em massa automaticamente. |

GOV-05. Não excluir WP_User como padrão. Preservar ID, conteúdos, autorias, referências e registros de auditoria. Identidade desligada permanece indisponível para autenticação e uso de capabilities. Definir retenção/anonimização com responsáveis por dados, sem quebrar integridade histórica. Bibliotecas/provisionadores que enviem DELETE/active=false precisam convergir para desativação local coerente.

## 3. Responsabilidades propostas (RACI)

R executa; A responde pela política/resultado; C consultado; I informado. Responsabilidades finais pendentes de acordo.

| Processo | RH | IAM | Cybersecurity | Dono do projeto WP | Plataforma WP/VIP |
|---|---|---|---|---|---|
| Status de colaborador | A/R | R | I | I | I |
| Assignment, tenant, MFA, grupos/App Roles | C | A/R | C | C | I |
| Direito de negócio por aplicação | I | R | C | A/R | I |
| Vínculo local e roles por site | I | C | C | A/R | R |
| Revogação padrão | R | A/R | C | R | R |
| Revogação emergencial | I | R | A/R | R | R |
| Reconciliação e discrepâncias | C | A/R | C | R | R |
| Auditoria e alertas | I | R | A | R | R |
| Acesso de suporte e contingência | I | C | C | A | R |
| Governança do release, rollback | I | C | C | A | R |

## 4. Concessões e autorização efetiva

GOV-06. Considerar Application Assignment exigido na Enterprise Application. Verificar usuários/grupos diretamente atribuídos, scoping e limitações de grupos aninhados/licenciamento. AuthN do tenant nunca basta como aprovação de negócio. Definir aplicação por ambiente/projeto ou escopos equivalentes com blast radius controlado, sem compartilhar secretos/cookies indiscriminadamente. [Assignment](https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/assign-user-or-group-access-portal).

GOV-07. Avaliar três modos mutuamente explícitos por projeto:

- Manual: IAM permite entrada, administrador WP aprova localmente e atribui roles. A remoção de autorização central bloqueia o uso de qualquer role, inclusive manual.
- Gerido: valores de App Roles ou IDs de grupos aprovados mapeiam capabilities mínimas. Preferir avaliar App Roles para desacoplar código de GUIDs de grupos e permitir política consistente entre projetos. Grupos, claims overage e associação transitiva exigem contrato definido.
- Composto: role manual só pode conceder dentro de teto permitido pelo direito IAM. Definir precedência para remoção, conflitos e super admin. Proibir elevação automática a admin/super admin por configuração não aprovada.

App Roles/grupos em token retratam a autorização no instante de emissão. A atualização posterior requer reavaliação. [App Roles](https://learn.microsoft.com/en-us/azure/active-directory/develop/howto-add-app-roles-in-apps), [RBAC](https://learn.microsoft.com/entra/identity-platform/custom-rbac-for-developers).

GOV-08. Provisionamento desabilitado por padrão. Mesmo se habilitado, o ingresso requer assignment e aprovação explícita antes de qualquer escrita. Criar vínculo/conta/capabilities de modo idempotente; segurança em concorrência, colisões e falhas parciais. Contas novas ficam inativas até conclusão segura. Não reutilizar conta por e-mail ou atribuir role de default como concessão implícita.

GOV-09. Migração do legado: exportação autorizada e minimizada de IDs locais, roles, escopo e identificadores de IAM; reconciliação offline; classificar conflito, convidados, contas pessoais/serviço e órfãos; decisão manual para ambíguos; simular plano, registrar evidências e commit lógico por lote. Preservar IDs e relações existentes; teste de rollback e snapshot das associações. Tratamento de usuários que ainda não têm vínculo: acesso corporativo pendente até validação, continuidade do fluxo independente definido pelo dono.

## 5. Revogação, sessão e consistência

O cookie de sessão WordPress é controlado pela aplicação depois do login. Invalidar sessões/fatores no Entra não invalida automaticamente cookies locais. A Microsoft documenta essa divisão de responsabilidades. [Revogação Entra](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access).

GOV-10. Em cada acesso protegido corporativo, verificar estado de bloqueio, vínculo, escopo do site e validade temporal da autorização local, antes de capabilities/sinks relevantes. Rejeitar se suspenso, desligado, órfão ou estado expirado. Em alterações de acesso, aplicar bloqueio ou nova política antes de confirmar revogação, invalidar todos os tokens locais do WP_User via API de sessões (`WP_Session_Tokens::get_instance(id)->destroy_all()` ou mecanismo suportado), remover/desativar Application Passwords e outros tokens associados conforme política, limpar caches e invalidar sessões PHP/transações pendentes. [Sessões WordPress](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/), [Application Passwords](https://developer.wordpress.org/reference/classes/wp_application_passwords/delete_all_application_passwords/).

GOV-11. Sessões prévias: levantar mecanismos e status, invalidar sessões de corp inativo e sem vínculo no instante do cutover, exigir login/reavaliação para reemissão, sessões dos outros públicos seguem seus contratos. Retirar privilégios locais geridos no desligamento quando aplicável e preservar registro do histórico. Bloqueio antecede a remoção de tokens para fechar a corrida com login concorrente. Callback deve conferir versão de autorização antes da emissão e o acesso subsequente deve reavaliá-la. Jobs concorrentes não podem reintroduzir role removida.

GOV-12. Bloqueio central emergencial persistente, auditado, acionado por operadores com MFA e autorização específica, idempotente, confirmação por cada destino e retries. Se algum projeto estiver inacessível, o objetivo de emergência é violado até se demonstrar bloqueio efetivo; sinalizar incidente e acionar contenção autorizada do plano de operação. Definir dependências, fallback local e processo de acesso break-glass. O produto pode usar um serviço central, API ou mecanismo IAM existente, decisão para Stage 01.

### Objetivos mensuráveis propostos (sujeitos à validação IAM/VIP)

| Operação | Objetivo | Como medir |
|---|---|---|
| Revogação normal e redução de role | p95 ≤ 5 min, máximo operacional ≤ 15 min | t0 evento autoritativo efetivo, t1 detecção, t2 write e invalidation, t3 primeira negativa confirmada em todos sites/canais. Usar t3-t0 e pior destino. |
| Revogação emergencial | p95 ≤ 60 s, máximo operacional ≤ 2 min | t0 comando autenticado aceito pelo mecanismo de emergência, confirmar acesso negado nos projetos ativos e alertar falta de confirmação. |
| Autorização desatualizada | TTL máximo 15 min para corp normal, ≤ 2 min para privilégios sensíveis se a fonte de autorização puder sustentar a carga | Testar relógio, perda de conectividade e stale cache; vencimento bloqueia novo acesso protegido até renovação. |
| Sessão administrativa | Proposta de inatividade 30 min e vida absoluta 8h; reautenticação para operação crítica, sem remember-me corporativo longo | Medir em sessão ativa/ociosa com cookie real no lab; ajustar de acordo com política VIP/IAM. |
| Reconciliação | Incremental ≤ 5 min quando estratégia comportar, completa diária; alerta em falha ou atraso além do limiar | Relatório de cobertura por site, backlog, drift, última execução bem-sucedida, divergências resolvidas. |
| Contenção de falha | Alerta crítico em até 2 min após perda do SLO emergencial; alerta normal antes de vencimento da autorização | Simulação de job, Graph throttling, indisponibilidade e incidente. |

São objetivos de negócio a negociar, não garantias dos serviços. Decompor orçamento normal entre publicação do evento (ex. 3 min), coleta/processamento (5 min), propagação/cache (5 min) e verificação (2 min). SCIM padrão com ciclos de aproximadamente 40 min não atende sozinho aos 15 min. Um polling a cada 5 min também pode atrasar devido a propagação, indisponibilidade, throttling e execução. Medir desde evento autoritativo e desde registro do evento RH para evidenciar atrasos de origem. Não prometer revogação em tempo real. Sessões existentes após revalidação só permanecem se autorizadas.

### Disponibilidade e degradação

- Se Entra não autentica, novo login corporativo falha fechado. Se Graph/serviço de policy fica indisponível, utilização de último estado comprovadamente ativo tem prazo máximo explícito e restrito. Vencido o prazo, negar acesso corporativo e sinalizar incidente. Bloqueio conhecido nunca é substituído por estado stale positivo.
- Falta de informação não concede privilégio, nem cria usuário. Falha parcial, página incompleta de delta, resposta inválida e rate limit não equivalem a snapshot de ausência. Evitar desativação em massa por erro de fetch; comparar watermark/versões, detectar tombstones e só aplicar decisões consistentes. Mesmo assim, TTL de autorização deve vencer.
- Retentativas respeitam Retry-After, backoff e jitter, com checkpoint durável e reprocessamento idempotente. Atualização do status precisa ser visível em todos nós antes de confirmação. Caches são efêmeros; autorização e bloqueio precisam de fonte durável ou mecanismo equivalente.
- Contingência break-glass e suporte VIP usa identidades separadas, privilégio mínimo, MFA, prazo, auditoria e aprovação. Clientes, assinantes e contas de serviço independentes não sofrem bloqueio corporativo genérico.

## 6. Alternativas para sincronização e revogação

| Alternativa | Abrangência/latência | Custos, permissões e operação |
|---|---|---|
| Só Assignment + autenticação/reavaliação no login | Bom gate de novo login; sessão já emitida permanece até reavaliação | Menor carga Graph; carece de mecanismo de revogação e prova de autorização atual para sessões. |
| Claims App Roles/grupos + reautenticação curta | Aplicação pode reavaliar a cada ciclo; depende emissão e disponibilidade IdP | UX/Conditional Access e escalabilidade. Group overage exige política explícita; roles no token podem ficar velhas. |
| Provisionamento Entra via SCIM 2.0 | Ingresso, alteração e desativação assíncronos; ciclo incremental típico ~40 min | Licença/entitlement e configuração por app, endpoint autenticado e protegido, schema, segredo/rotatividade, logs, quarantine, compatibilidade VIP. Desativar local e preservar WP_User; mapear DELETE/active=false. |
| Polling Graph full/delta | Latência aproximadamente intervalo + propagação + processamento/retries | Credencial application-only para trabalho assíncrono, consentimento admin, permissões mínimas, paginação, delta token, limites, reprovisionamento e custo operacional. |
| Eventos Graph / pipeline IAM | Menor latência potencial; entrega pode atrasar, duplicar, cair ou expirar | Contrato de autenticação e entrega, subscriptions suportadas para recursos específicos, renewals, Webhook/serviço externo e reconciliação. Validar cobertura de appRoleAssignments e remoções antes de depender dos eventos. |
| Bloqueio central de emergência + reconciliação | Fan-out rápido para sites e confirmação; fallback quando Graph/SCIM atrasa | Infra/integração e equipe de plantão, RBAC, auditoria, credenciais segregadas, controle de eventos atrasados e consumo idempotente. |
| Combinação (a avaliar) | Assignment + política local + mecanismo de sincronização + revogação emergencial; cobre lifecycle e cookies | Mais integração, pode reutilizar IAM existente. Comparar custo/licença, SLO verificado e operação multi-projeto no Stage 01. |

Fontes: [Provisionamento Entra](https://learn.microsoft.com/en-us/entra/identity/app-provisioning/how-provisioning-works), [SCIM](https://learn.microsoft.com/en-us/entra/identity/app-provisioning/use-scim-to-provision-users-and-groups), [Delta Graph](https://learn.microsoft.com/en-us/graph/delta-query-overview), [Throttling](https://learn.microsoft.com/en-us/graph/throttling).

### Graph e licenciamento

Confirmar contrato/licenças P1/P2 ou suite disponível para assignments por grupos e provisionamento. Access Reviews, PIM e Lifecycle Workflows podem ter pré-requisitos/licenças próprias. Não foi consultado contrato da XP, portanto custos monetários e disponibilidade não determinados. Usar conta/identidade de aplicação específica para sincronização, permission application-only separada do client de login, consentimento e rotação sob IAM. Começar com classificação de dados e endpoints necessários: estado de usuário/oid/tid, assignment ou membership do grupo autorizado e mapeamento. Avaliar User.Read.All ou permissões mais restritas aplicáveis para estado de usuário, GroupMember.Read.All para membership, permissões de leitura de service principals/assignments conforme endpoint. São candidatas a validar na documentação de cada método, evitando Directory.Read.All e permissões de escrita por conveniência. Delegated User.Read para perfil do usuário atual é diferente de leitura de diretório por job.

Estimativa ilustrativa: 10 projetos × 1.000 vínculos × uma requisição individual por vínculo a cada 5 min implica 2.000 chamadas/minuto antes de grupos/paginação/retries; consolidar por conjunto autorizado, delta/agrupamento e distribuição de mudanças reduz carga. Não dimensionado para produção. Medir rate limits, custo de infraestrutura, tempo p95 e efeito de indisponibilidade.

## 7. Todos os mecanismos de autenticação

| Canal | Política para corp bloqueado | Verificação / preservação |
|---|---|---|
| SSO login/callback | negar e impedir provisioning/vínculo | Token válido e usuário bloqueado; conta autorizada passa. |
| Usuário/senha local | negar corp bloqueado; avaliar desabilitar local para todos corp | Testar credencial correta sem SSO; cliente local passa. |
| Recuperação de senha | não emitir reset ou efetivar para corp sem autorização ou SSO-only | Testar solicitação e uso de token de reset antigo; não enumerar conta. |
| Application Passwords | negar emissão e utilização conforme policy; revogar existentes | REST/XML-RPC com senha de app anterior; serviço independente válido passa. |
| REST API | enforcement para cookies, nonce, senha de app e autenticações customizadas | API privada e pública, operações de leitura/escrita; cliente segue fluxo próprio. |
| XML-RPC | negar credencial corp; regras VIP/Jetpack específicas | Endpoint e métodos necessários para Jetpack e integrações permitidas, corp negado. |
| Outros plugins, JWTs, endpoints customizados, AJAX | enforcement antes de ação protegida, inclusive autenticação que bypassa authenticate | Inventário de plugins/requisições e teste negativo por mecanismo. |
| Sessões previamente estabelecidas | destruir todas as sessões WP e bloquear em cada requisição | Dois browsers, múltiplas instâncias, sessão PHP, REST e concorrência. |
| Contas de serviço | separar identidade não humana, secrets, escopo, dono, expiração | Job permitido e conta humana bloqueada não aproveita credencial de serviço. |
| Suporte VIP e break-glass | mecanismo dedicado, proxy/controle acordado, role mínima, MFA, uso temporário | Exercício com autorização, trilha de auditoria e revogação de acesso excepcional. |

## 8. Observabilidade, auditoria e reconciliação

GOV-13. Registrar eventos de login aceito/negado, vínculo/conflito, mudança de role, concessão, suspensão, revogação, reset/role admin, execução de sync e resultado por aplicação. Campos mínimos: timestamp UTC, correlação, identificador interno pseudonimizado, ator/autorizador, tenant/app/site, ação, causa, versão da política, resultado, status de downstream. Não emitir tokens, segredos, claims brutas ou PII desnecessária. Encaminhar ao monitoramento corporativo com retenção e acesso aprovados, integridade, relógios sincronizados. Reconciliar relatórios IAM x WP para detectar órfãos, vínculos duplicados, capabilities fora do teto, autorizações vencidas, site que não confirma revogação. Alertar backlog, job pausado/quarentena, tempo de revogação, taxa de erros e anomalias.

## 9. Critérios de aceitação mensuráveis

- GOV-T01: 100% dos casos negativos de tenant incorreto, convidado/pessoal não autorizado e usuário não assigned bloqueados, sem novas contas.
- GOV-T02: mudanças de UPN preservam o mesmo ID com vínculo imutável; reutilização por outro oid e colisões não concedem acesso. Todos os IDs/autorias da amostra histórica preservados.
- GOV-T03: auto-provisioning desligado inicialmente, criação apenas após aprovação no modo opt-in. Falha parcial e concorrência mantêm estado consistente.
- GOV-T04: para todas as aplicações piloto, ensaios de desligamento e remoção de role cumprem max/p95 propostos, medidos com ao menos duas sessões por usuário e canais da seção 7. Reportar n e distribuição; sem dispensar piores casos.
- GOV-T05: revogação emergencial idempotente propagada, confirmação explícita e alerta de destino indisponível; tentativa de reativação por evento atrasado negada.
- GOV-T06: testes de perda de Graph/Entra/cache/job impedem acesso vencido e preservam públicos independentes; nenhum stale positivo para identidades bloqueadas.
- GOV-T07: reconciliar 100% dos vínculos do piloto e emitir divergências/órfãos, sem exclusão de histórico. Reativar somente com aprovação.
- GOV-T08: evidência de auditoria de todas as transições, ausência de marcadores de secrets/tokens sintéticos nos logs e alertas dentro dos limiares.
- GOV-T09: matriz de roles/capabilities manual/gerida validada por responsáveis, inclusive super admin, redução e conflitos; suporte/Jetpack/contas de serviço verificados.

## 10. Perguntas para IAM e Cybersecurity

Aprovar identificadores, definição de colaborador/guest, autoridade da revogação, assignment obrigatório, roles/grupos, licenças, Graph app permissions, disponibilidade de SCIM/eventos e contrato do mecanismo emergencial. Aprovar SLO, TTL, política de offline e logs, equipe que assume alertas, condições de break-glass e tratamento de dados históricos. Ver [Open Questions](OPEN_QUESTIONS.md) para responsáveis, prioridade e impacto das decisões.
