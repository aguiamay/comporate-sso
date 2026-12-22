# XP Corporate SSO — Stage 00 Discovery & Security Assessment

**Data:** 21–22/12/2026. **Status:** Stage 00 e verificação complementar 00.A concluídos tecnicamente; aceite humano e início do Stage 01 aguardam aprovação. [Validação da baseline](STAGE_00A_VALIDATION_REPORT.md).

## 1. Sumário executivo

O objetivo é viabilizar autenticação corporativa reutilizável em múltiplos projetos WordPress e VIP da XP, com autorização explícita e revogação efetiva de acessos. A arquitetura futura precisa preservar WP_User, IDs, autoria e histórico e coexistir com fluxos independentes de clientes, assinantes e integrações.

Na execução inicial, o workspace não continha o upstream e a consulta Git via shell falhou por DNS. No Stage 00.A a cópia local de 26 arquivos foi disponibilizada em docs/references/aad-sso-wordpress-master, versão 0.7.2 e SHA informado pelo ZIP 741dde044584c3386ab1745a496491514ff40d60. Os hashes de todos os arquivos foram registrados; ZIP original e autenticidade do SHA permanecem sem verificação independente. O fork customizado Version: 999 informado pelo suporte e suas configurações de produção não foram disponibilizados. Os findings da referência pública não comprovam vulnerabilidades no ambiente XP.

A referência consultada implementa login OAuth/OIDC code flow, consulta Microsoft Graph, matching por UPN/unique_name, auto-provisionamento e mapeamento opcionais. Há lacunas relevantes na validação e na governança. As prioridades de risco são confirmar se a produção possui os mesmos caminhos, garantir bloqueio efetivo de sessões e credenciais corporativas, avaliar a associação de contas e revisar validação de token, inclusive o tratamento de erro OpenSSL. A referência pública tem release formal antiga e dependência JWT legada vendorizada, identificada na base 4.0.0. SEC-05/06 tiveram aceite indevido de tokens reproduzido em testes isolados (certificados sintéticos, inclusive EC sob RS256). Também foram confirmados caminhos de migração/avisos defeituosos (SEC-15/16) e passagem de markup de erro de autenticação ao WordPress, com risco de XSS dependente do core (SEC-14). A VIP documenta suporte SAML e requer acesso de suporte e contas locais; a situação de suporte para OIDC custom precisa de confirmação.

## 2. Evidências e limites do diagnóstico técnico

| Tema | Constatação |
|---|---|
| Proveniência | Cabeçalho público 0.7.2; release v0.7.0 (commit indicado 905db3a) migra Azure AD Graph → Microsoft Graph. Readme PHP 5.6 / WP 4.1 mínimo, tested 5.2.3. [Upstream](https://github.com/psignoret/aad-sso-wordpress), [Releases](https://github.com/psignoret/aad-sso-wordpress/releases). |
| Contexto XP informado | Fork Version: 999 possivelmente pré-v0.7.0, referências Azure AD Graph, alteração VIP/cache. Nenhuma comparação efetiva por falta de código XP. |
| API Microsoft | Azure AD Graph teve encerramento do acesso estendido em 31/08/2025; upstream master usa Microsoft Graph v1.0 por default. [Microsoft](https://learn.microsoft.com/en-us/graph/migrate-azure-ad-graph-overview). |
| Arquitetura | Arquivo principal concentra hooks, login, matching, provisionamento e roles; classes auxiliares e singleton settings, dependência JWT manual, estado em sessão, options e transient. |
| Segurança positiva observada | Authorization code flow, allowlist RS256, comparação de state/nonce, exp/nbf/iat quando presentes, auto-provision desativado por padrão, erro explícito para grupos quando API retorna erro e nonce para reset/migração. |
| Segurança incompleta | Matching mutável, ausência de política de lifecycle no fluxo lido, fallback local, claims incompletas, verificação OpenSSL truthy, PKCE ausente, atualização pública de metadata, dados de identidade em logs e secrets/tokens persistidos. |
| Suporte VIP | [SSO](https://docs.wpvip.com/security-controls/wordpress/sso/) e [plugins de terceiros](https://docs.wpvip.com/plugins/third-party-plugins/) confirmam requisitos e avaliação caso a caso. |
| Verificação | Código local completo inventariado, 12/12 PHP lint aprovados. Comparação normalizada JWT 4.0.0, Composer validate falha por lock desatualizado e audit sem pacote no lock. Testes CLI com chaves/tokens e funções WP simuladas. PHPCS/VIPCS/PHPStan indisponíveis; sem runtime WordPress ou ambiente real. [Validação](STAGE_00A_VALIDATION_REPORT.md). |

## 3. Riscos priorizados

| Prioridade de ação | Risco | Recomendação |
|---|---|---|
| Imediata | Sessão/capability local persistente e fallback após desligamento (SEC-02/03) | Levantar população de contas corporativas e mecanismos, verificar revogação local e runbook de emergência. |
| Imediata | Associação mutável de identidades e autorização implícita (SEC-01/04) | Revisar tenant/assignment, convidados, aliases, role defaults e colisões. Planejar vínculo estável preservando ID. |
| Imediata | Validação de token e verificação de erro OpenSSL (SEC-05/06) | Comparar fonte XP, testar retorno -1 e tokens negativos em lab sintético. Aceite indevido demonstrado no helper sob certificados/tokens sintéticos, sem prova de bypass remoto. |
| Alta | Metadata, CSRF/replay e supply chain (SEC-07 a 09, 12) | Identificar biblioteca, revisão completa do fluxo e dependências, impedir refresh anônimo e controlar origem/trust. |
| Alta | Exposição de dados e secrets (SEC-10/11) | Revisar debug/hook, configuração e rotação de segredo, logging minimizado. |
| Alta | Erros de login e HTML não escapado (SEC-14) | Validar versão/core e escaping; evitar mensagem de erro controlada pelo cliente. |
| Operacional | Azure AD Graph no histórico XP, requisitos VIP, migração, reset e avisos (SEC-13/15/16) | Confirmar interface atual, política de suporte, migração e recuperação auditáveis. |

Contagem do [relatório de auditoria](SECURITY_AUDIT.md) (16 findings, 13 revalidados e três novos):

| Severidade | Total |
|---|---:|
| Crítica | 0 |
| Alta | 4 |
| Média | 10 |
| Baixa | 2 |

Confiança: 11 confirmados no código local analisado, 4 dependentes de configuração, 1 defense-in-depth, 0 prováveis, 0 classificados como dependente de runtime e 0 não aplicáveis. SEC-12 elevou confiança de provável para confirmado. Severidades originais preservadas. Testes CLI comprovam caminhos específicos, enquanto exploração WordPress/Entra real e aplicabilidade à XP continuam sem demonstração. Não há CVE atribuída à XP nem certificação OWASP.

## 4. Diagnóstico de governança

Autenticação e autorização precisam ser reavaliadas durante o ciclo de vida. Entra controla identidade, assignments e políticas centrais. WordPress controla o próprio cookie de sessão, capabilities, credenciais locais e histórico. Se o colaborador é desligado ou perde role, a validade da sessão WP pode persistir. Proposta descrita em [IDENTITY_GOVERNANCE_REQUIREMENTS.md](IDENTITY_GOVERNANCE_REQUIREMENTS.md):

- Vínculo imutável do tenant/identidade por projeto, aprovação explícita e processo de migração reconciliado.
- Provisionamento opcional desabilitado inicialmente, autorização deny-by-default e least privilege, modo manual ou gerido com precedência definida.
- Estado de bloqueio durável, enforcement em todas as entradas corporativas, revogação de cookies e credenciais alternativas, preservação de WP_User.
- Objetivos sujeitos à aprovação: desligamento normal p95 ≤ 5 min e máximo operacional 15 min; emergência p95 ≤ 60 s e máximo operacional 2 min. SCIM típico ~40 min, polling e claims por si só não garantem esses prazos. Avaliar integração IAM, sincronização e serviço de emergência, com confirmação por projeto.
- Auditoria, reconciliação de órfãos/desvios, alertas e comportamento em falha sem impacto indevido nos públicos independentes.

## 5. Recomendações à equipe responsável pelo legado

Prioridades propostas para avaliação autorizada da equipe XP:

1. Obter fonte/tag do legado efetivamente implantado e configurações saneadas, confirmar versão incorporada de php-jwt, endpoints Microsoft, consentimentos e patch de cache. Comparar ao upstream.
2. Verificar imediatamente desligamentos/transferências, sessões locais, credenciais locais, Application Passwords, endpoints REST/XML-RPC e plugins alternativos. Estabelecer procedimento emergencial de bloqueio por identidade e por projeto com responsáveis.
3. Conferir tenant, assignment obrigatório, convidados, matching por alias/UPN, fallback e auto-provisionamento em cada configuração. Tratar colisões e contas não vinculadas de forma supervisionada.
4. Reproduzir a validação de tokens e OpenSSL em lab, avaliar risco e mitigação sob controle de mudanças. Revisar metadados, cache, logging e segredos. Trocar bibliotecas/fluxos obsoletos conforme plano aprovado.
5. Confirmar requisitos da VIP e compatibilidade com Jetpack/suporte, MFA e tráfego independente. Reconciliar acessos e definir métricas de tempo de revogação antes da migração.

Nenhuma alteração executada sobre o legado.

## 6. Recomendação fundamentada para Stage 01

Após aprovação humana da baseline validada no Stage 00.A, realizar **avaliação comparativa de alternativas e desenho de arquitetura**, orientados pela governança e suporte VIP. Não escolher protocolo antes da análise:

| Alternativa | Pontos a testar | Desvantagens e riscos a ponderar |
|---|---|---|
| Plugin de terceiro mantido | Suporte SAML/OIDC Entra, hooks de autorização, compatibilidade VIP, licença, atualizações, revogação e migração | Vendor lock-in, recursos pagos, extensão limitada e controle de sessões/atributos. |
| Modernização do legado | Preservação de contratos e migração de WP_User, substituição de biblioteca/protocolo e camada de lifecycle | Dívida, fork, tamanho do esforço e responsabilidade de manutenção; evitar corrigir apenas sintomas. |
| Novo plugin com biblioteca consolidada | Controle de segregação, modularidade e governança centralizada | Custo de engenharia e operação; responsabilidades de segurança e compatibilidade. |
| SAML | Suporte explícito VIP, metadata e certificados, validação de assertion, atributo estável, fluxo/SSO e logout | Gerência de certificados, condições SAML e XML, necessidade independente de lifecycle. |
| OIDC | Integração nativa Microsoft identity platform, biblioteca mantida, claims e code flow moderno com PKCE | Ausência de suporte VIP documentado a tecnologias além de SAML (exceto Jetpack SSO), validação forte e necessidade de lifecycle independente. |

Combinar caminhos de aquisição com protocolo, avaliar obrigatório versus desejável e pontuar com evidências. Propor pesos para discussão: segurança/lifecycle 40%, compatibilidade/suporte VIP 20%, manutenção/engenharia 15%, migração/isolamento 15%, custo total 10%. Qualquer alternativa sem atendimento comprovável de requisito essencial permanece pendente ou inelegível independente da pontuação. Comparar TCO, permissões/licenças, maturidade da biblioteca e SLO testável. POC sintética de revogação e de migração e análise ASVS aplicável são necessárias antes de uma decisão. Confirmar questões com IAM, Cybersecurity, VIP e responsáveis WordPress.

## 7. Entregáveis e estado

- [Estado do projeto](../PROJECT_STATE.md)
- [Inventário funcional](LEGACY_FUNCTIONAL_INVENTORY.md)
- [Auditoria](SECURITY_AUDIT.md)
- [Governança](IDENTITY_GOVERNANCE_REQUIREMENTS.md)
- [Avaliação VIP](WORDPRESS_VIP_ASSESSMENT.md)
- [Dependências](DEPENDENCY_INVENTORY.md)
- [Requisitos de engenharia](ENGINEERING_REQUIREMENTS.md)
- [Questões abertas](OPEN_QUESTIONS.md)
- [Checklist e limitações](STAGE_00_ACCEPTANCE.md)
- [Validação Stage 00.A](STAGE_00A_VALIDATION_REPORT.md)

O Stage 00.A encerra a pendência de fonte local e inventário para o propósito de comparar alternativas. As lacunas restantes (autenticidade independente do ZIP, histórico, fork de produção, scans especializados e testes de integração) foram registradas, com ações para estágios posteriores. A recomendação é prosseguir para Stage 01 após aceite humano. A decisão arquitetural permanece pendente.
