# Stage 03.B — OIDC & Identity Governance Proof of Concept

## 1. Contexto

Estamos desenvolvendo um plugin WordPress independente e reutilizável para autenticação corporativa OIDC e governança de identidades.

Os Stages 00, 00.A, 01, 02, 03.A e 03.A.1 foram concluídos.

O responsável aprovou os testes manuais do Stage 03.A.1.

O ambiente existente possui:

- WordPress em DDEV.
- Keycloak local.
- PHP 8.3 e 8.4.
- Composer e dependências versionadas.
- PHPUnit, PHPCS, WPCS, VIPCS e PHPStan configurados.
- Plugin mínimo ativo.
- Biblioteca facile-it/php-openid-client 1.2.0 fixada experimentalmente.

O objetivo deste stage é construir uma POC funcional e avaliar a viabilidade técnica da arquitetura proposta. Não se trata de uma release de produção.

## 2. Contextualização obrigatória

Antes de implementar:

- Ler AGENTS.md, quando existente.
- Ler docs/PROJECT_STATE.md.
- Revisar docs/stage-02/.
- Revisar docs/stage-03a/ e docs/stage-03a1/.
- Verificar git status e preservar alterações existentes.
- Consultar especialmente POC_AND_TEST_PLAN.md, ARCHITECTURE_DESIGN.md e IDENTITY_AND_LIFECYCLE_DESIGN.md.
- Executar composer check para confirmar a baseline.

Se houver divergência relevante ou falha na baseline, registrar e solicitar orientação.

## 3. Arquitetura

Implementar incrementalmente a arquitetura modular estabelecida no Stage 02.

Separar responsabilidades entre:

- Domain
- Application
- Infrastructure
- WordPress
- Bootstrap

Requisitos:

- Orientação a objetos.
- SOLID.
- Injeção explícita de dependências.
- Domínio independente de WordPress e Keycloak.
- Interfaces nas fronteiras relevantes.
- Testabilidade.
- Componentes pequenos e coesos.
- Evitar abstrações desnecessárias.
- Não acessar diretamente serviços globais a partir do domínio.

Criar classes conforme responsabilidades reais identificadas.

## 4. Gate inicial da biblioteca OIDC

Antes de estabelecer qualquer sessão WordPress:

- Revisar as APIs públicas da versão instalada.
- Identificar as responsabilidades da biblioteca e da integração.
- Confirmar suporte ao perfil Authorization Code Flow com PKCE S256 e cliente confidencial.
- Confirmar os mecanismos necessários de validação da identidade e da transação.
- Definir explicitamente a política de algoritmos permitidos.
- Confirmar que a integração pode respeitar os requisitos de transporte HTTP e TLS.
- Registrar os resultados com evidências.

Considerar especificamente as dependências transitivas web-token/jwt-unsecured e web-token/jwt-rsa15 identificadas no Stage 03.A.1.

A presença dessas dependências não deve ser tratada isoladamente como vulnerabilidade, mas a política de validação precisa restringir a utilização aos mecanismos aprovados.

Não implementar criptografia ou validadores JWT próprios.

Caso a biblioteca não consiga satisfazer os requisitos com segurança utilizando suas APIs suportadas, interromper a implementação do fluxo e documentar o impedimento.

Não enfraquecer requisitos para obter uma POC funcional.

## 5. Integração OIDC

Implementar um fluxo mínimo de autenticação utilizando exclusivamente o Keycloak local.

Requisitos:

- Perfil OIDC de laboratório explicitamente separado do futuro perfil Entra ID.
- Provedor e configurações previamente definidos.
- Authorization Code Flow e PKCE S256.
- Gerenciamento seguro da transação de autenticação.
- Validação obrigatória da identidade.
- Validação de assinatura, issuer, audience, nonce, subject e claims temporais conforme o perfil definido.
- Tratamento adequado de erros e indisponibilidade.
- Comunicação HTTPS com validação de certificados.
- Integração de transporte compatível com os objetivos WordPress VIP.
- Nenhum armazenamento desnecessário de tokens.
- Nenhum segredo em código, Git ou relatórios.

A interface de domínio deve receber somente uma identidade previamente validada, sem depender de tokens brutos ou objetos específicos da biblioteca.

Não considerar Keycloak como comprovação de compatibilidade com Entra ID.

## 6. Integração WordPress

Adicionar à interface de login existente um botão de autenticação SSO para utilização no laboratório.

Implementar:

- Entrada do fluxo de autenticação.
- Retorno OIDC.
- Integração com o usuário WordPress existente.
- Estabelecimento seguro da sessão local após autorização explícita.
- Logout local.
- Mensagens de erro apropriadas.

Preservar o login nativo das contas independentes.

Não forçar SSO globalmente nesta POC.

Utilizar APIs nativas do WordPress sempre que apropriado.

## 7. Identidade e autorização

Implementar o núcleo mínimo de política de acesso estabelecido no Stage 02.

Utilizar:

- Identidade externa imutável.
- Perfil de organização e escopo do laboratório.
- Associação explícita com WP_User.
- Grant de acesso explícito.
- Deny-by-default.
- Bloqueio com precedência sobre concessões.
- Separação entre autenticação e autorização.

Não associar automaticamente contas existentes por e-mail.

Manter auto-provisionamento desabilitado.

Preparar usuários fictícios para representar:

- Colaborador explicitamente autorizado.
- Colaborador autenticado, mas não autorizado.
- Colaborador com acesso revogado.
- Usuário WordPress independente do SSO.

Utilizar exclusivamente dados sintéticos.

## 8. Governança e revogação

Implementar uma fonte de autorização local de laboratório.

Demonstrar o ciclo de vida básico:

- Conceder acesso explicitamente.
- Remover uma concessão.
- Bloquear a identidade.
- Invalidar as sessões WordPress correspondentes.
- Preservar o registro WP_User e seu histórico.
- Impedir que uma sessão anterior conserve acesso após revogação.
- Exigir nova autorização explícita para restabelecer acesso.
- Preservar o funcionamento das contas independentes.

A fonte local representa uma simulação do futuro mecanismo integrado ao IAM corporativo.

Não implementar ainda Microsoft Graph, SCIM ou serviços centrais de sincronização.

Não declarar qualquer SLA de revogação corporativa como comprovado.

## 9. Observabilidade

Registrar eventos mínimos e seguros:

- Autenticação concluída.
- Autorização concedida ou negada.
- Alteração de concessão.
- Revogação de acesso.
- Invalidação de sessões.
- Falhas de integração.

Utilizar identificadores de correlação e informações estritamente necessárias.

Não registrar tokens, credenciais, cookies ou outros segredos.

## 10. Estratégia de implementação e testes

Dividir internamente o stage em três marcos:

A. Contrato OIDC e identidade validada.
B. Integração WordPress e autorização explícita.
C. Governança, revogação e isolamento das contas.

Executar verificações e testes após cada marco.

Manter separadas as suítes:

- Unit: regras puras de domínio.
- Contract: comportamento esperado da biblioteca e dos adaptadores.
- Integration: WordPress e Keycloak locais.

Utilizar os critérios P01–P10, P14, P16 e P19 do Stage 02 como referência de aceite.

Registrar cada caso como PASS, FAIL, BLOCKED ou NOT RUN, com evidências observadas e limitações.

Priorizar testes de comportamento e requisitos, não porcentagem artificial de cobertura.

Executar composer build-runtime quando necessário e composer check ao concluir.

Não eliminar testes existentes para obter resultados aprovados.

## 11. Experiência visual mínima

Criar apenas os elementos necessários para executar e compreender a POC:

- Botão Entrar com SSO.
- Feedback de autenticação.
- Feedback de acesso negado.
- Mecanismo administrativo local e controlado para configurar as concessões e revogações fictícias.

A interface definitiva do plugin não pertence a este stage.

## 12. Restrições

- Somente ambiente local e contas fictícias.
- Não conectar infraestrutura corporativa.
- Não alterar o plugin legado.
- Não modificar configurações de produção.
- Não desabilitar verificações TLS ou mecanismos de segurança.
- Não implementar Microsoft Graph ou SCIM.
- Não implementar suporte multisite.
- Não iniciar migração real de usuários.
- Não realizar commits automaticamente.
- Não declarar homologação VIP.
- Não iniciar o Stage 03.C.

## 13. Entregáveis

Criar docs/stage-03b/:

- IMPLEMENTATION_REPORT.md
- OIDC_CONFORMANCE_REPORT.md
- AUTHORIZATION_AND_LIFECYCLE_REPORT.md
- TEST_REPORT.md
- MANUAL_VALIDATION_GUIDE.md
- STAGE_03B_ACCEPTANCE.md

Atualizar docs/PROJECT_STATE.md.

O relatório final deve apresentar:

- Arquitetura e responsabilidades implementadas.
- Arquivos criados e modificados.
- Decisões técnicas e justificativas.
- Resultados de cada marco.
- Testes executados e evidências.
- Limitações, riscos e pendências.
- Checklist manual reproduzível.
- Recomendação fundamentada sobre a biblioteca OIDC.
- Critérios para continuidade.

Interromper ao concluir e aguardar revisão humana.