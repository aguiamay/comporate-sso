# XP Corporate SSO — Estado do projeto

**Atualização:** 23/12/2026. **Stage atual:** 03.B — POC modular implementada, contrato OIDC e governança WP real validados; autenticação ponta a ponta do Keycloak bloqueada até configurar segredo local do cliente e vínculos UUID das identidades fictícias. Fundação 03.A.1 aceita pelo responsável conforme prompt. Facile-it 1.2.0 permanece candidato condicional; composer check verde (8 testes/88 assertions). Stage 03.C não iniciado.

## Contexto e objetivos

A XP utiliza um fork antigo de aad-sso-wordpress, customizado historicamente para WordPress VIP e cache da configuração do IdP. O objetivo é estabelecer um plugin genérico de autenticação corporativa moderna, reutilizável e com governança de identidades entre projetos WordPress e VIP. O desenvolvimento ocorre em ambiente pessoal, com dados sintéticos; a XP é um cenário de adoção corporativa, não dependência técnica nem fonte de credenciais. O plugin deve integrar Microsoft Entra ID, limitar acesso a colaboradores explicitamente autorizados, preservar usuário local, autoria e histórico, e permitir revogação efetiva de acesso após alteração ou desligamento.

O código customizado em produção não está disponível. O suporte informou versão 999 aparentemente anterior a v0.7.0, com referências Azure AD Graph. A referência pública examinada declara 0.7.2 no master. No Stage 00.A foi localizada a cópia local em docs/references/aad-sso-wordpress-master, versão 0.7.2, revisão informada 741dde044584c3386ab1745a496491514ff40d60. Os 26 arquivos têm hashes registrados, e o arquivo JWT corresponde à base firebase/php-jwt 4.0.0 após normalização. Na revisão 00.A, a cópia do ZIP original fornecida pelo responsável foi confrontada: os 26 arquivos e manifesto coincidem, SHA-256 do ZIP 6b911b5249c0a3a1c70bf4db5d5592143de0247975bf11f70a3166a644f9565f. A correspondência não autentica o commit independentemente no GitHub. Achados da referência pública não representam vulnerabilidades confirmadas em produção XP.

## Decisões e requisitos já estabelecidos

- Microsoft Entra ID, reutilização multi-projeto, distribuição central/versionada, compatibilidade WordPress VIP e autorização explícita deny-by-default.
- Single tenant preferencial, a confirmar com IAM. Aceitar domínios corporativos autorizados do tenant e bloquear pessoais/convidados não autorizados.
- Preservar WP_User e IDs, conteúdo, autoria e histórico; auto-provisionamento opcional e desabilitado por padrão; role manual e avaliar grupos/App Roles.
- Governança do ciclo de vida, revogação de sessões e caminhos alternativos para corp, segregação dos fluxos de outros públicos, contas de serviço e suporte.
- Protocolo/criptografia por bibliotecas consolidadas. POO/modularidade, DI/PSR-4 e PHP moderno, qualidade e segurança by design são requisitos da futura implementação.
- Stages 00–02 são investigação e planejamento; hipóteses atuais: OIDC-first, plugin próprio concorrendo com WPO365 OIDC, monólito modular, identidade tenant + oid, grant por escopo e bloqueio durável dominante; single-site POC, D1→D2, provisionamento OFF. Qualquer escolha definitiva ou alteração de código depende de aprovação humana e evidências.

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
| Aceite Stage 01 R1 | Avaliação documental aceita para desenho Stage 02; todos candidatos ainda com gates pendentes. |
| Aceite Stage 02 | Arquitetura/threat model propostos, rastreabilidade SEC/GOV, critérios de biblioteca e POC. Execução do Stage 03.A solicitada pelo responsável. |
| Aceite Stage 03.A | Seis verificações manuais confirmadas pelo responsável conforme prompt Stage 03.A.1. Instalação e revisão da fundação autorizadas. |
| Aceite Stage 03.A.1 | Fundação e isolamento validados, 3 testes/7 assertions e composer check verde. Aceite humano confirmado no prompt 03.B. |
| Aceite Stage 03.B | Contratos OIDC e governança WP real verdes, E2E Keycloak ainda bloqueado por segredo e UUIDs. Revisão humana pendente. |

## Próximas etapas propostas

1. Configurar segredo local de `wordpress-lab` e vincular identidades fictícias pelos UUIDs do realm.
2. Executar o guia de validação real e fechar gates pendentes P02–P10/P14/P19 do Stage 03.B.
3. Revisar evidências e aprovar Stage 03.B.
4. Stage 03.C: validar WPO365 com edição disponível/legítima, comparar gates e revisar ADR. Se edição indisponível, registrar limitação, não declarar B1 tecnicamente refutado.
5. Após seleção fundamentada e aceite, implementação, testes, revisão independente, migração, rollout e operação; implementação de D2 e validações IAM/AppSec/VIP quando pertinentes à adoção real.

## Limitações registradas

A cópia extraída foi identificada e verificada por hashes; Git do workspace está disponível, mas sem histórico próprio de upstream. Correspondência dos arquivos com ZIP original verificada em revisão; autenticidade independente do commit no GitHub continua pendente. Cópia JWT identificada por correspondência normalizada, manifesto Composer inconsistente. Código e configuração XP ausentes. PHP lint 12/12 e testes CLI isolados com funções simuladas, sem WordPress real. PHPCS/WPCS/VIPCS e análise estática automatizada especializada indisponíveis. A skill OWASP foi usada como referência pública, sem cópia local revisada. Essas limitações ficam registradas para validações futuras, sem bloquear a avaliação de alternativas. Não há certificação ASVS ou confirmação de vulnerabilidade em produção. Stage 01 (revisão 1) reconsiderou a prioridade do protocolo a partir da evidência operacional relatada pelo responsável; OIDC já está em uso em VIP, sem inspeção do ambiente nem confirmação de suporte contratual. Stage 01 foi pesquisa documental pública; não instalou, executou nem auditou os plugins candidatos ou a biblioteca candidata. Preços e versões exigem validação e todos os gates de adoção seguem pendentes. Stage 02 propõe arquitetura, controles e testes; não fixou biblioteca, não executou WordPress, não aferiu compatibilidade VIP ou SLO. A biblioteca facile-it 1.2.0 foi observada documentalmente, PKCE integral não confirmado; jumbojett alternativo com S256 documentado. Runtimes e versões exatas verificar no Stage 03.A.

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


### Stage 02

| Documento | Conteúdo |
|---|---|
| [ARCHITECTURE_DESIGN](stage-02/ARCHITECTURE_DESIGN.md) | Componentes, fluxos, fronteiras, contratos, ADRs propostas |
| [IDENTITY_AND_LIFECYCLE_DESIGN](stage-02/IDENTITY_AND_LIFECYCLE_DESIGN.md) | Política, identidade, estado, revogação e SLO |
| [THREAT_MODEL](stage-02/THREAT_MODEL.md) | Riscos defensivos e rastreabilidade SEC/GOV |
| [DEPENDENCY_EVALUATION](stage-02/DEPENDENCY_EVALUATION.md) | Shortlist biblioteca e gates de escolha |
| [POC_AND_TEST_PLAN](stage-02/POC_AND_TEST_PLAN.md) | Plano Stage 03, casos e evidências |
| [STAGE_02_ACCEPTANCE](stage-02/STAGE_02_ACCEPTANCE.md) | Checklist e pendências |
| [STAGE_03A_PROMPT](stage-02/STAGE_03A_PROMPT.md) | Prompt de setup do laboratório local |

### Stage 03.A

| Documento | Conteúdo |
|---|---|
| [ENVIRONMENT_REPORT](stage-03a/ENVIRONMENT_REPORT.md) | Inventário e correções DDEV |
| [LOCAL_LAB_SETUP](stage-03a/LOCAL_LAB_SETUP.md) | Keycloak, configuração e operação |
| [DEPENDENCY_EVALUATION](stage-03a/DEPENDENCY_EVALUATION.md) | Comparação e gates |
| [TOOLCHAIN_SETUP](stage-03a/TOOLCHAIN_SETUP.md) | Ferramentas propostas |
| [VALIDATION_REPORT](stage-03a/VALIDATION_REPORT.md) | Evidências e checklist |

### Stage 03.A.1

| Documento | Conteúdo |
|---|---|
| [ENGINEERING_FOUNDATION](stage-03a1/ENGINEERING_FOUNDATION.md) | Estrutura, Composer e build runtime |
| [LAB_ISOLATION_REPORT](stage-03a1/LAB_ISOLATION_REPORT.md) | Montagens DDEV e validação do lab |
| [DEPENDENCY_REPORT](stage-03a1/DEPENDENCY_REPORT.md) | Lock, licenças e findings |
| [TOOLCHAIN_REPORT](stage-03a1/TOOLCHAIN_REPORT.md) | Ferramentas e regras de qualidade |
| [TESTING_STRATEGY](stage-03a1/TESTING_STRATEGY.md) | Suítes e testes reais |
| [VALIDATION_REPORT](stage-03a1/VALIDATION_REPORT.md) | Resultados e aceite |

### Stage 03.B

| Documento | Conteúdo |
|---|---|
| [IMPLEMENTATION_REPORT](stage-03b/IMPLEMENTATION_REPORT.md) | Arquitetura, marcos e mudanças |
| [OIDC_CONFORMANCE_REPORT](stage-03b/OIDC_CONFORMANCE_REPORT.md) | Gate biblioteca, RS256, PKCE e transporte |
| [AUTHORIZATION_AND_LIFECYCLE_REPORT](stage-03b/AUTHORIZATION_AND_LIFECYCLE_REPORT.md) | Grant, bloqueio e sessões |
| [TEST_REPORT](stage-03b/TEST_REPORT.md) | Resultados observados e gates pendentes |
| [MANUAL_VALIDATION_GUIDE](stage-03b/MANUAL_VALIDATION_GUIDE.md) | Configuração e testes browser |
| [STAGE_03B_ACCEPTANCE](stage-03b/STAGE_03B_ACCEPTANCE.md) | Checklist de aceite |
