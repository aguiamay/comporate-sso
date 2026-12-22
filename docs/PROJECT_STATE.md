# XP Corporate SSO — Estado do projeto

**Atualização:** 21/12/2026. **Stage atual:** 00 — Discovery & Security Assessment. Documentação entregue com aceite integral pendente. [Relatório de descoberta](stage-00/DISCOVERY_REPORT.md) e [checklist](stage-00/STAGE_00_ACCEPTANCE.md).

## Contexto e objetivos

A XP utiliza um fork antigo de aad-sso-wordpress, customizado historicamente para WordPress VIP e cache da configuração do IdP. O objetivo é estabelecer autenticação corporativa moderna, reutilizável e com governança de identidades entre projetos WordPress e VIP. O plugin deve integrar Microsoft Entra ID, limitar acesso a colaboradores explicitamente autorizados, preservar usuário local, autoria e histórico, e permitir revogação efetiva de acesso após alteração ou desligamento.

O código customizado em produção não está disponível. O suporte informou versão 999 aparentemente anterior a v0.7.0, com referências Azure AD Graph. A referência pública examinada declara 0.7.2 no master. O upstream local estava ausente e a consulta Git remota falhou por DNS; leitura por navegador não garante um snapshot por SHA. Achados da referência pública não representam vulnerabilidades confirmadas em produção XP.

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
| Protocolo | SAML e OIDC em avaliação; confirmar suporte VIP para alternativa OIDC custom. |
| Estratégia de implementação | Terceiro mantido, modernização do fork ou novo plugin com biblioteca. |
| IAM | Tenant oficial, definição de colaborador, convidados, assignment/App Roles/grupos, licença e menor privilégio Graph/SCIM. |
| Ciclo de vida | Sincronização e mecanismo central de revogação, operação e responsáveis. Propostas de SLO/TTL pendentes de aprovação. |
| Migração | Vínculo imutável, tratamento de colisões/órfãos, escopo de sites e roles. |
| Qualidade/deploy | Matriz PHP/WP/VIP, distribuição, CI/CD, observabilidade e critérios de suporte. |
| Aceite Stage 00 | Checkout upstream completo identificado, complemento de inventário, evidências de linhas e dependências. |

## Próximas etapas propostas

1. Fechar as lacunas do Stage 00 com upstream local identificado e informações saneadas da equipe do legado. Rever prioridades e aplicabilidade de cada finding.
2. Aprovar Stage 01 — análise comparativa de alternativas e arquitetura, com critérios de negócio, segurança, governança e requisitos VIP. Aprovação humana prévia.
3. Em estágios posteriores, que serão definidos e aprovados, validar POCs em lab sintético, implementar estratégia escolhida e testar, planejar migração preservando IDs, piloto, rollout, operação, métricas e resposta a incidentes.

## Limitações registradas

Sem Git válido no workspace, sem checkout local, sem SHA verificável da referência master, parte das subárvores inacessível, versão exata JWT não determinada, configuração e código XP ausentes. Teste local da semântica OpenSSL/PHP efetuado com chave sintética; sem teste runtime, lint ou scanner do plugin. A skill OWASP foi consultada via web com snapshot do documento principal identificado e referências main, sem cópia local revisada. O resultado é avaliação preliminar documentada, não certificação ASVS nem comprovação de vulnerabilidade em produção.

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
| [STAGE_00_ACCEPTANCE](stage-00/STAGE_00_ACCEPTANCE.md) | Checklist, evidências e pendências |
