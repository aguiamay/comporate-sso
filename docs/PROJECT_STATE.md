# XP Corporate SSO — Estado do projeto

**Atualização:** 22/12/2026. **Stage atual:** 01 — Architecture Alternatives Assessment concluído no escopo documental; recomendação condicional aguardando aceite humano. Stage 00/00.A aprovados pelo responsável para avaliação de alternativas. Nenhuma implementação ou POC iniciada. [Descoberta](stage-00/DISCOVERY_REPORT.md), [validação 00.A](stage-00/STAGE_00A_VALIDATION_REPORT.md) e [checklist](stage-00/STAGE_00_ACCEPTANCE.md).

## Contexto e objetivos

A XP utiliza um fork antigo de aad-sso-wordpress, customizado historicamente para WordPress VIP e cache da configuração do IdP. O objetivo é estabelecer um plugin genérico de autenticação corporativa moderna, reutilizável e com governança de identidades entre projetos WordPress e VIP. O desenvolvimento ocorre em ambiente pessoal, com dados sintéticos; a XP é um cenário de adoção corporativa, não dependência técnica nem fonte de credenciais. O plugin deve integrar Microsoft Entra ID, limitar acesso a colaboradores explicitamente autorizados, preservar usuário local, autoria e histórico, e permitir revogação efetiva de acesso após alteração ou desligamento.

O código customizado em produção não está disponível. O suporte informou versão 999 aparentemente anterior a v0.7.0, com referências Azure AD Graph. A referência pública examinada declara 0.7.2 no master. No Stage 00.A foi localizada a cópia local em docs/references/aad-sso-wordpress-master, versão 0.7.2, revisão informada 741dde044584c3386ab1745a496491514ff40d60. Os 26 arquivos têm hashes registrados, e o arquivo JWT corresponde à base firebase/php-jwt 4.0.0 após normalização. Na revisão 00.A, a cópia do ZIP original fornecida pelo responsável foi confrontada: os 26 arquivos e manifesto coincidem, SHA-256 do ZIP 6b911b5249c0a3a1c70bf4db5d5592143de0247975bf11f70a3166a644f9565f. A correspondência não autentica o commit independentemente no GitHub. Achados da referência pública não representam vulnerabilidades confirmadas em produção XP.

## Decisões e requisitos já estabelecidos

- Microsoft Entra ID, reutilização multi-projeto, distribuição central/versionada, compatibilidade WordPress VIP e autorização explícita deny-by-default.
- Single tenant preferencial, a confirmar com IAM. Aceitar domínios corporativos autorizados do tenant e bloquear pessoais/convidados não autorizados.
- Preservar WP_User e IDs, conteúdo, autoria e histórico; auto-provisionamento opcional e desabilitado por padrão; role manual e avaliar grupos/App Roles.
- Governança do ciclo de vida, revogação de sessões e caminhos alternativos para corp, segregação dos fluxos de outros públicos, contas de serviço e suporte.
- Protocolo/criptografia por bibliotecas consolidadas. POO/modularidade, DI/PSR-4 e PHP moderno, qualidade e segurança by design são requisitos da futura implementação.
- Stage 00 é investigação e documentação; qualquer escolha arquitetural definitiva ou alteração de código depende de aprovação humana.

## Decisões pendentes

| Tema | Estado |
|---|---|
| Protocolo | OIDC-first como hipótese após revisão do responsável: OIDC já funciona no ambiente VIP informado. Suporte SAML documentado é consideração operacional, não requisito eliminatório. Protocolo condicionado à POC. |
| Estratégia de implementação | C (novo plugin com biblioteca) hipótese principal; B1 WPO365 OIDC rival prioritário; escolha definitiva após POC e gates. |
| IAM | Tenant oficial, definição de colaborador, convidados, assignment/App Roles/grupos, licença e menor privilégio Graph/SCIM. |
| Ciclo de vida | Sincronização e mecanismo central de revogação, operação e responsáveis. Propostas de SLO/TTL pendentes de aprovação. |
| Migração | Vínculo imutável, tratamento de colisões/órfãos, escopo de sites e roles. |
| Qualidade/deploy | Matriz PHP/WP/VIP, distribuição, CI/CD, observabilidade e critérios de suporte. |
| Aceite Stage 00/00.A | Inventário local, hashes e referências físicas concluídos, 16 findings (13 revalidados + 3 novos), lint 12/12 e provas isoladas. Aceite humano concedido para Stage 01. |
| Aceite Stage 01 | Avaliação documental concluída, todos candidatos ainda com gates pendentes. Stage 02 exige aceite humano da hipótese. |

## Próximas etapas propostas

1. Revisar entregáveis Stage 01, aprovar ou ajustar hipótese OIDC-first, C e B1 concorrente. Obter evidências do fornecedor antes de esforço irreversível.
2. Stage 02: arquitetura e threat modeling condicional, contratos, riscos e critérios de POC; não implementar produção.
3. Stage 03: POC WordPress local com identidades sintéticas, validar gates, biblioteca, B1 versus C, prazo de revogação e compatibilidade.
4. Após seleção fundamentada, implementação, testes, revisão independente, migração, rollout e operação. Decisões de IAM/AppSec/VIP para adoção real permanecem pendentes.

## Limitações registradas

A cópia extraída foi identificada e verificada por hashes; Git do workspace está disponível, mas sem histórico próprio de upstream. Correspondência dos arquivos com ZIP original verificada em revisão; autenticidade independente do commit no GitHub continua pendente. Cópia JWT identificada por correspondência normalizada, manifesto Composer inconsistente. Código e configuração XP ausentes. PHP lint 12/12 e testes CLI isolados com funções simuladas, sem WordPress real. PHPCS/WPCS/VIPCS e análise estática automatizada especializada indisponíveis. A skill OWASP foi usada como referência pública, sem cópia local revisada. Essas limitações ficam registradas para validações futuras, sem bloquear a avaliação de alternativas. Não há certificação ASVS ou confirmação de vulnerabilidade em produção. Stage 01 (revisão 1) reconsiderou a prioridade do protocolo a partir da evidência operacional relatada pelo responsável; OIDC já está em uso em VIP, sem inspeção do ambiente nem confirmação de suporte contratual. Stage 01 foi pesquisa documental pública; não instalou, executou nem auditou os plugins candidatos ou a biblioteca candidata. Preços e versões exigem validação e todos os gates de adoção seguem pendentes.

## Documentação

| Documento | Conteúdo |
|---|---|
| [DISCOVERY_REPORT](stage-00/DISCOVERY_REPORT.md) | Sumário, riscos e direção proposta |
| [LEGACY_FUNCTIONAL_INVENTORY](stage-00/LEGACY_FUNCTIONAL_INVENTORY.md) | Estrutura, fluxos, hooks e destino funcional |
| [SECURITY_AUDIT](stage-00/SECURITY_AUDIT.md) | Findings, severidade, confiança, evidências e testes propostos |
| [IDENTITY_GOVERNANCE_REQUIREMENTS](stage-00/IDENTITY_GOVERNANCE_REQUIREMENTS.md) | Lifecycle, sessões, objetivos de revogação, canais e responsabilidades |
| [WORDPRESS_VIP_ASSESSMENT](stage-00/WORDPRESS_VIP_ASSESSMENT.md) | Suporte, plataforma e critérios |
| [DEPENDENCY_INVENTORY](stage-00/DEPENDENCY_INVENTORY.md) | Versões, proveniência, advisories |
| [ENGINEERING_REQUIREMENTS](stage-00/ENGINEERING_REQUIREMENTS.md) | Arquitetura, testes e qualidade |
| [OPEN_QUESTIONS](stage-00/OPEN_QUESTIONS.md) | Decisões por responsável |
| [STAGE_00A_VALIDATION_REPORT](stage-00/STAGE_00A_VALIDATION_REPORT.md) | Baseline, revisões, testes e aceite técnico |
| [STAGE_00_ACCEPTANCE](stage-00/STAGE_00_ACCEPTANCE.md) | Checklist, evidências e pendências |


### Stage 01

| Documento | Conteúdo |
|---|---|
| [ALTERNATIVES_ASSESSMENT](stage-01/ALTERNATIVES_ASSESSMENT.md) | Alternativas, fornecedores, bibliotecas, RFI e custo |
| [PROTOCOL_COMPARISON](stage-01/PROTOCOL_COMPARISON.md) | SAML versus OIDC |
| [GOVERNANCE_ARCHITECTURE_OPTIONS](stage-01/GOVERNANCE_ARCHITECTURE_OPTIONS.md) | Lifecycle, sincronização, revogação e cenários |
| [DECISION_MATRIX](stage-01/DECISION_MATRIX.md) | Gates e sensibilidade |
| [RECOMMENDED_APPROACH](stage-01/RECOMMENDED_APPROACH.md) | ADR proposta, riscos e contrapontos |
| [STAGE_01_ACCEPTANCE](stage-01/STAGE_01_ACCEPTANCE.md) | Checklist e pendências |
