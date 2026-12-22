# Stage 00 — Questões abertas e decisões

**Data:** 21/12/2026. A versão customizada em produção não está disponível. O Stage 00.A revalidou a baseline upstream local com SHA informado e hashes de todos os arquivos. Seus riscos não comprovam vulnerabilidades na XP. Muitos controles são dependentes da configuração de cada projeto.

P0 = bloqueia aceite integral ou exige triagem urgente; P1 = decisão necessária antes de arquitetura/POC; P2 = antes de implantação.

| ID | Prioridade | Responsável sugerido | Pergunta / evidência necessária | Impacto |
|---|---|---|---|---|
| Q01 | P0 para triagem do legado XP | Dono legado / Engenharia | Upstream local disponibilizado e inventariado no Stage 00.A (SHA informado pelo ZIP). Quando possível, recuperar ZIP original para confronto de checksum e histórico. Obter fork XP saneado/diff com commit/versão do deploy, sem credenciais. Qual patch VIP/cache foi aplicado? | Inventário local concluído. Autenticidade residual e aplicabilidade em produção pendentes. Não bloqueia avaliação de alternativas. |
| Q02 | P0 | IAM / dono legado | Quais endpoints e versão Graph, fluxo OAuth, app registrations, permissões e assignments existem por projeto? Há dependência Azure AD Graph? | Continuidade e riscos da API retirada. |
| Q03 | P0 | Cybersecurity / WP | Existe procedimento atual de desligamento que revoga sessões WP e credenciais alternativas? Quais tempos medidos? | Incidente de acesso residual e prioridade de conter. |
| Q04 | P0 | IAM / Cybersecurity | Quais tenant(s) autorizados e definição de colaborador ativo? Como identificar guests/B2B, pessoais, convidados excepcionais, service principals e terceiros? | Política deny-by-default e identificação estável. |
| Q05 | P0 | Dono legado / Cybersecurity | Quais sites usam UPN/alias, auto-provisioning, fallback roles, permissões de admin, listener de logs, debug e login local? Existe controle compensatório? | SEC-01/03/04/10 e alcance. |
| Q06 | P1 | IAM | Application Assignment requerido para cada app? App Roles ou grupos vinculados a quem, com aprovação e expiração? Grupos transitive/nested/overage? | Modelagem de autorização. |
| Q07 | P1 | IAM / licenciamento | Quais licenças P1/P2/ID Governance e provisionamento SCIM, access reviews, PIM, Lifecycle Workflows disponíveis? Custos incrementais? | Viabilidade e TCO. |
| Q08 | P1 | IAM / plataforma | Há mecanismo central de evento e fan-out de desligamento/revogação? Quais garantias, identidade do emissor, reprocessamento e confirmação? | SLO normal/emergencial. |
| Q09 | P1 | IAM / Cybersecurity | Quais permissões Graph de leitura mínima/admin consent aprováveis para jobs? Certificado, identity/workload ou secret? Quem rotaciona? | Superfície de diretório e disponibilidade. |
| Q10 | P1 | Cybersecurity | Aprovar ou ajustar p95/máximos de 5/15 min e 60 s/2 min, TTL para roles, timeout e fail-closed. Aceitação de degradação? | Arquitetura de revogação e custo. |
| Q11 | P1 | Donos WP / IAM | Quem pode criar WP_User e gerir roles? Teto manual/gerido, conflitos, admins e super admins? | Menor privilégio e precedência. |
| Q12 | P1 | Donos WP / dados | Inventário saneado de WP_User por site com ID/vínculo/role, contas órfãs, colisões/UPNs reciclados, histórico. Política de retenção? | Migração segura e autoria. |
| Q13 | P1 | VIP | OIDC custom pode ser aceito com quais condições de suporte, ou SAML é requisito contratual? Plugins e bibliotecas certificados pelo fornecedor? | Matriz comparativa e risco operacional. |
| Q14 | P1 | VIP / plataforma | Como cumprir conta local, acesso suporte por proxy, 2FA, XML-RPC/Jetpack com corp SSO-only e clientes independentes? | Exceções de acesso sem bypass corporativo. |
| Q15 | P1 | Plataforma / VIP | PHP/WP e multisite reais por aplicação, topology, object cache, page cache, sessão PHP, Cron Control, secrets, limites de HTTP e ingressos protegidos? | Runtime, cache e jobs. |
| Q16 | P1 | Donos WP / plataforma | Quais outros plugins usam authenticate, REST, XML-RPC, JWT, cookies, reset, Application Passwords ou clientes/assinantes? | Cobertura de mecanismos alternativos. |
| Q17 | P1 | Cybersecurity | Política MFA/Conditional Access, contas emergenciais, auditoria, SOC, retenção, PII e responsabilidade de plantão? | Controle de sessão e alertas. |
| Q18 | P1 | Donos XP / arquitetura | Quantos projetos, usuários e sites, SLAs e orçamento, equipe responsável por plugin/release, estratégia de distribuição e rollback? | Dimensionamento de custo e operação. |
| Q19 | P2 | Cybersecurity / Engenharia | Laboratório sintético aprovado para reproduzir SEC-06 (OpenSSL), SEC-05 (tokens), fixation, ataques negativos e migração? | Evidência runtime, sem tráfego real. |
| Q20 | P2 | IAM / plataforma | Como recontratação com novo oid, mudança de nome/área, remoção e restorations devem atualizar vínculos sem herdar roles? | Consistência de identidade. |

## Aprovações e pré-condições

- Stage 00.A complementou Q01 quanto à fonte local, linhas e dependências. A pendência de evidência do fork XP não impede a avaliação de alternativas, mas condiciona qualquer afirmação de aplicabilidade em produção. Ver [checklist](STAGE_00_ACCEPTANCE.md).
- Q02 a Q05 são triagem prioritária da equipe do legado. A investigação não requer envio de informação sensível a terceiros. Usar configurações saneadas e evidência autorizada.
- Stage 01 depende de aprovação humana e alinhamento dos requisitos essenciais. Seleção de protocolo, modelo de sincronização e alternativa de plugin continuam pendentes. POCs e mudanças em ambientes reais requerem autorização específica.
