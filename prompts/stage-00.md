# XP CORPORATE SSO
# STAGE 00 — DISCOVERY & SECURITY ASSESSMENT

## 1. Papel

Atue como um Senior Software Architect e Application Security Engineer, com experiência comprovada em:

- WordPress e WordPress VIP.
- PHP moderno.
- Microsoft Entra ID.
- OAuth 2.0, OpenID Connect e SAML 2.0.
- Identity and Access Management (IAM).
- Identity Lifecycle Management.
- Enterprise Application Security.
- OWASP ASVS 5.0 e OWASP Top 10:2025.

Adote uma postura rigorosamente crítica.

Não valide premissas automaticamente. Priorize evidências, segurança, governança, simplicidade arquitetural e sustentabilidade operacional.

## 2. Objetivo do projeto

O projeto tem como objetivo estudar e estabelecer uma solução moderna, segura e reutilizável de autenticação corporativa para os diferentes projetos WordPress da XP, incluindo aplicações hospedadas na WordPress VIP.

Nome provisório: XP Corporate SSO.

Ainda não foi decidido se a solução definitiva será:

- Uma integração com um plugin de terceiros.
- Uma modernização do plugin existente.
- Um novo plugin utilizando bibliotecas consolidadas.
- Uma solução baseada em SAML.
- Uma solução baseada em OpenID Connect.

Não assuma antecipadamente nenhuma dessas alternativas como vencedora.

Não implementar protocolos de autenticação ou primitivas criptográficas do zero.

## 3. Contexto histórico

A XP utiliza uma versão customizada e antiga do seguinte plugin:

https://github.com/psignoret/aad-sso-wordpress

A versão utilizada historicamente recebeu adequações aos padrões de código da WordPress VIP e correções relacionadas ao cache da configuração do provedor de identidade.

O código exato atualmente em produção não está disponível para esta análise.

O código upstream disponibilizado neste workspace deve ser utilizado como referência funcional e técnica.

Não afirmar que os achados referentes ao upstream representam vulnerabilidades confirmadas na versão em produção da XP.

Registrar expressamente essa limitação em todos os relatórios relevantes.

## 4. Informações fornecidas pela WordPress VIP

Em um chamado de suporte, a WordPress VIP informou que:

- Não mantém uma lista de plugins SSO recomendados ou previamente aprovados.
- Sua documentação de SSO para WordPress contempla SAML.
- O plugin escolhido deve permitir a criação de contas locais.
- Caso o SSO seja obrigatório, deve existir um mecanismo seguro de acesso para o suporte VIP.
- Caso toda a aplicação exija SSO, os requisitos relacionados ao acesso do Jetpack via XML-RPC devem ser respeitados.
- Recomenda avaliar histórico de manutenção, vulnerabilidades e qualidade de código dos plugins.
- O último tag upstream identificado pelo suporte foi v0.7.0, de outubro de 2019.
- Segundo o suporte, a versão utilizada pela XP aparenta anteceder a v0.7.0, possui referências à antiga Azure AD Graph API e está identificada como Version: 999.
- A Azure AD Graph API teve seu acesso estendido encerrado em 31 de agosto de 2025.
- A VIP recomenda avaliar alternativas que possuam manutenção ativa.

Tratar essas informações como evidências fornecidas pelo suporte, distinguindo-as de constatações verificadas diretamente no código disponível.

Referências:

https://docs.wpvip.com/security-controls/wordpress/sso/

https://docs.wpvip.com/plugins/third-party-plugins/

https://learn.microsoft.com/en-us/graph/migrate-azure-ad-graph-overview

## 5. Requisitos de negócio já definidos

- Utilização exclusivamente para autenticação corporativa de colaboradores da XP explicitamente autorizados.
- Plugin reutilizável em múltiplos projetos WordPress.
- Integração com Microsoft Entra ID.
- Single Tenant como configuração preferencial, pendente de confirmação pela equipe de identidade.
- Suporte a múltiplos domínios corporativos pertencentes ao tenant autorizado.
- Contas pessoais e convidados não autorizados devem ser bloqueados.
- Existência de um WP_User local para colaboradores que utilizem funcionalidades administrativas do WordPress.
- Preservação de IDs, conteúdos, autoria e histórico dos usuários existentes.
- Possibilidade de gerenciamento manual das roles WordPress.
- Possibilidade de integração com grupos ou App Roles do Entra ID.
- Provisionamento automático opcional e desabilitado por padrão.
- Nenhuma criação de usuário sem autorização explícita.
- Abordagem deny-by-default e least privilege.
- Isolamento dos fluxos de autenticação de clientes, assinantes institucionais e outras integrações.
- Compatibilidade com WordPress VIP.
- Distribuição centralizada e versionada entre os projetos XP.

## 6. Requisito crítico: governança de identidades

A solução deve ir além do processo de login.

Atualmente existe uma preocupação crítica com colaboradores desligados ou que mudaram de área, mas que continuam com contas, permissões ou sessões WordPress.

Estudar o ciclo de vida completo:

- Admissão.
- Concessão de acesso.
- Mudança de área.
- Concessão de privilégios.
- Remoção de privilégios.
- Suspensão.
- Desligamento.
- Recontratação.
- Revogação emergencial.

Investigar as responsabilidades respectivas do Microsoft Entra ID e do WordPress.

Estudar:

- Application Assignment.
- App Roles.
- Grupos corporativos.
- Provisionamento e desprovisionamento.
- SCIM.
- Sincronização periódica com Microsoft Graph.
- Reavaliação periódica da autorização.
- Expiração e revogação de sessões WordPress.
- Mecanismos centralizados de bloqueio emergencial.
- Reconciliação de identidades e permissões.
- Tratamento de contas órfãs.
- Detecção de divergências entre o Entra ID e o WordPress.
- Auditoria centralizada.
- Monitoramento de falhas de sincronização.

Considerar explicitamente que uma sessão WordPress não é necessariamente revogada quando uma conta é desabilitada no Entra ID.

Avaliar também mecanismos de acesso alternativos, incluindo:

- Login local com usuário e senha.
- Recuperação de senha.
- Application Passwords.
- REST API.
- XML-RPC.
- Outros plugins de autenticação.
- Sessões previamente estabelecidas.
- Contas de serviço.
- Contas emergenciais e de suporte.

Uma identidade corporativa bloqueada não deve conseguir contornar o bloqueio utilizando outro mecanismo de autenticação.

Preservar os fluxos independentes de autenticação que não pertencem ao SSO corporativo.

Não recomendar a exclusão automática de WP_User como mecanismo padrão de desligamento.

Avaliar a necessidade de manter identidades desativadas para preservar autoria e registros históricos.

Propor objetivos mensuráveis para o tempo máximo de revogação, distinguindo desligamento normal de revogação emergencial.

Avaliar custos, licenciamento, permissões Microsoft Graph, carga operacional, consistência, latência e impacto de indisponibilidade do Entra ID.

Não assumir que um mecanismo periódico oferece garantia de revogação em tempo real.

Referências:

https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access

https://learn.microsoft.com/en-us/entra/identity/app-provisioning/how-provisioning-works

https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/

## 7. Auditoria OWASP

Utilizar como referência a seguinte skill:

https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/SKILL.md

Preferencialmente utilizar uma cópia local previamente revisada, registrando o commit utilizado.

Ler as referências complementares relevantes para PHP, autenticação, configuração e dependências.

Caso a skill não esteja acessível, informar expressamente a limitação e utilizar os padrões oficiais disponíveis como referência.

Complementar a análise com:

- OWASP Top 10:2025.
- OWASP ASVS 5.0.
- OAuth 2.0 Security Best Current Practice — RFC 9700.
- OpenID Connect Core.
- Recomendações oficiais do Microsoft Entra ID.
- WordPress Security Guidelines.
- WordPress VIP Coding Standards.
- CWE.
- CVE, GitHub Security Advisories e advisories de dependências.

Utilizar o ASVS Level 2 como baseline proposto, identificando requisitos adicionais do Level 3 pertinentes ao projeto.

Não classificar automaticamente padrões de código suspeitos como vulnerabilidades confirmadas.

Não afirmar conformidade ou certificação OWASP como resultado exclusivo da análise estática.

## 8. Escopo da análise

### 8.1 Inventário técnico

Identificar:

- Versão declarada.
- Commit de referência, quando disponível.
- Histórico de manutenção.
- Licença.
- Estrutura de arquivos e classes.
- Dependências e versões.
- Bibliotecas incorporadas diretamente ao código.
- Compatibilidade declarada com PHP e WordPress.
- Existência de testes automatizados.
- Pontos de acoplamento com WordPress.
- Hooks, actions e filters públicos.

### 8.2 Inventário funcional

Mapear todas as funcionalidades existentes:

- Início do fluxo de autenticação.
- Callback.
- Discovery OIDC.
- Requisições para Microsoft.
- Validação de tokens.
- Associação de identidades.
- Criação automática de usuários.
- Mapeamento de grupos para roles.
- Logout.
- Redirecionamentos.
- Gerenciamento de sessões.
- Configurações administrativas.
- Cache.
- Logs.
- Fluxos alternativos de autenticação.

Identificar funcionalidades que deverão ser preservadas, substituídas, removidas ou reavaliadas.

### 8.3 Segurança

Analisar especialmente:

- Authentication bypass.
- Account takeover.
- Privilege escalation.
- Broken access control.
- Login CSRF e CSRF administrativo.
- Replay de tokens.
- Session fixation.
- Session hijacking.
- Validação de issuer, audience, tenant e subject.
- Validação de claims temporais obrigatórias.
- Validação criptográfica.
- Tratamento do retorno de openssl_verify.
- Algoritmos JWT permitidos.
- Rotação de chaves JWKS.
- State, nonce e PKCE.
- Associação de contas por informações mutáveis.
- Open redirects.
- SSRF.
- XSS.
- Sanitização e escaping.
- Armazenamento e exposição de segredos.
- Exposição de tokens e dados pessoais em logs.
- Autorização das operações administrativas.
- Vulnerabilidades em dependências.
- Falhas de configuração.
- Tratamento de erros.
- Fail-open versus fail-closed.
- Integridade do cache e concorrência.

Esses itens são hipóteses de investigação, não conclusões prévias.

### 8.4 WordPress VIP

Avaliar:

- WordPress VIP Coding Standards.
- APIs oficiais e funções desaconselhadas.
- Object cache e transients.
- Page cache.
- Sessões PHP.
- Requisições HTTP externas.
- Armazenamento seguro de segredos por ambiente.
- Compatibilidade com múltiplas instâncias.
- Multisite.
- WP-Cron e alternativas suportadas.
- Escalabilidade.
- Acesso do suporte VIP.
- Compatibilidade com Jetpack.
- Coexistência com outros mecanismos de autenticação.

Distinguir incompatibilidade técnica de ausência de suporte oficial do fornecedor.

### 8.5 Histórico e dependências

Investigar as versões e dependências reais do código disponível.

Verificar advisories e histórico de manutenção em fontes confiáveis.

A ausência de advisories publicados não significa ausência de vulnerabilidades.

Quando não for possível determinar a versão exata de uma biblioteca incorporada, registrar a incerteza.

## 9. Classificação dos achados

Cada finding deve possuir:

- Identificador único.
- Título.
- Descrição.
- Severidade.
- Nível de confiança.
- CWE aplicável.
- Categoria OWASP aplicável.
- Referência ASVS, quando validada.
- Arquivo e linha.
- Evidência concreta.
- Ponto de entrada e fronteira de confiança.
- Condições necessárias para exploração.
- Impacto potencial.
- Mitigação recomendada.
- Teste de regressão proposto.
- Limitações da análise.

Classificar o nível de confiança separadamente da severidade:

- Confirmado no código analisado.
- Provável.
- Dependente de configuração.
- Dependente de teste em runtime.
- Defense-in-depth.
- Não aplicável.

Não inventar CVEs, referências ASVS, resultados de ferramentas ou evidências de exploração.

## 10. Limites do Stage 00

Este estágio é de investigação e documentação.

NÃO:

- Alterar o código original.
- Refatorar classes.
- Corrigir vulnerabilidades nesta etapa.
- Atualizar dependências.
- Escolher definitivamente um protocolo.
- Implementar o novo plugin.
- Acessar ambientes reais da XP.
- Utilizar credenciais reais.
- Executar ataques contra serviços externos.
- Publicar informações ou achados.
- Enviar código ou dados corporativos para serviços não autorizados.
- Executar scripts externos sem avaliação prévia.

Análises estáticas e testes não destrutivos em ambientes locais isolados são permitidos.

Utilizar exclusivamente identidades, tokens, certificados e configurações sintéticos em eventuais testes locais.

Registrar quais ferramentas foram realmente executadas, suas versões e limitações.

Se houver necessidade de uma ação externa ou potencialmente destrutiva, interromper e solicitar autorização.

## 11. Entregáveis obrigatórios

Criar os seguintes documentos Markdown:

docs/
  PROJECT_STATE.md
  stage-00/
    DISCOVERY_REPORT.md
    LEGACY_FUNCTIONAL_INVENTORY.md
    SECURITY_AUDIT.md
    IDENTITY_GOVERNANCE_REQUIREMENTS.md
    WORDPRESS_VIP_ASSESSMENT.md
    DEPENDENCY_INVENTORY.md
    OPEN_QUESTIONS.md
    STAGE_00_ACCEPTANCE.md

PROJECT_STATE.md:

- Contexto geral.
- Objetivos.
- Decisões já estabelecidas.
- Decisões pendentes.
- Stage atual.
- Próximas etapas.
- Limitações conhecidas.

DISCOVERY_REPORT.md:

- Sumário executivo.
- Diagnóstico técnico.
- Principais riscos.
- Recomendações para os próximos estágios.

IDENTITY_GOVERNANCE_REQUIREMENTS.md:

- Modelo de ciclo de vida das identidades.
- Matriz de responsabilidades.
- Requisitos de concessão e revogação.
- Alternativas de sincronização.
- Objetivos propostos de revogação.
- Estratégia para sessões existentes.
- Requisitos de auditoria e observabilidade.
- Critérios de aceitação mensuráveis.
- Perguntas para a equipe de IAM e Cybersecurity.

SECURITY_AUDIT.md:

- Findings detalhados.
- Evidências.
- Severidades.
- Dependências de configuração.
- Recomendações.
- Testes de regressão propostos.

STAGE_00_ACCEPTANCE.md:

- Checklist completo de execução.
- Evidências coletadas.
- Itens não executados e justificativas.
- Bloqueadores.
- Pendências que precisam de decisão humana.

## 12. Critérios de conclusão

O Stage 00 somente poderá ser considerado concluído quando:

- O código upstream estiver inventariado.
- Os fluxos de autenticação estiverem mapeados.
- A auditoria OWASP estiver documentada.
- As dependências estiverem identificadas.
- Os riscos críticos estiverem classificados com evidências.
- Os requisitos de governança estiverem definidos.
- A questão de revogação de sessões locais estiver analisada.
- As exigências da WordPress VIP estiverem documentadas.
- As limitações relacionadas ao código de produção estiverem explícitas.
- As perguntas pendentes para IAM, Cybersecurity e WordPress VIP estiverem registradas.
- Nenhum código-fonte do plugin original tiver sido alterado.

## 13. Resposta final

Ao concluir, apresentar:

1. Sumário executivo.
2. Principais achados técnicos.
3. Quantidade de findings por severidade e nível de confiança.
4. Principais riscos de governança.
5. Recomendações prioritárias para a equipe responsável pelo legado.
6. Documentos gerados.
7. Pendências e limitações.
8. Recomendação fundamentada para o Stage 01.

## 14. Requisitos não funcionais de engenharia de software

A futura implementação deverá obrigatoriamente considerar:

- Programação orientada a objetos.
- Princípios SOLID.
- Separation of Concerns.
- Dependency Injection.
- Composition over Inheritance.
- Namespaces e autoload PSR-4 via Composer.
- PHP moderno, tipagem estrita e contratos explícitos.
- Arquitetura modular com alta coesão e baixo acoplamento.
- Isolamento entre regras de negócio, infraestrutura,
  autenticação e integração com WordPress.
- Dependências externas substituíveis para facilitar
  mocks, stubs e testes unitários.
- Ausência de dependências circulares.
- Minimização de estado global, Singletons e
  acoplamentos estáticos.
- Princípios KISS, DRY e YAGNI.
- Segurança e observabilidade by design.

Avaliar Clean Architecture e Ports and Adapters,
adotando apenas as abstrações que tragam benefícios
concretos ao projeto.

Estabelecer uma estratégia de qualidade contemplando:

- Pest e PHPUnit.
- Testes unitários.
- Testes de integração.
- Testes de segurança e cenários negativos.
- Testes de contrato.
- Testes de regressão.
- PHPStan.
- PHPCS com WordPress Coding Standards.
- WordPress-VIP-Go Coding Standards.
- Composer Audit.
- Mutation Testing, quando aplicável.
- Quality Gates no CI/CD.

Os componentes críticos de autenticação, autorização,
provisionamento e revogação deverão possuir testes
automatizados específicos.

Não utilizar percentual de cobertura como única
evidência de qualidade dos testes.

Documentar esses requisitos em:

docs/stage-00/ENGINEERING_REQUIREMENTS.md

Nesta etapa, apenas documentar e avaliar os requisitos.
Não implementar código ou impor uma estrutura
arquitetural definitiva antes do estágio de arquitetura.

Não iniciar o Stage 01 automaticamente.

Aguardar aprovação humana antes de qualquer decisão arquitetural definitiva ou alteração de código.