# Stage 02 — Aceite do desenho e próximos gates

**Data:** 22/12/2026. Proposta de aceite documental para revisão humana. Stage 01 R1 foi aceito para prosseguimento pelo responsável; OIDC-first é hipótese principal. Não foi executada POC, não houve instalação, código upstream ou corporativo alterado, nem auditoria de biblioteca no runtime. Pesquisa pública e requisitos anteriores fundamentam o desenho. A fonte governança da XP, licenças, runtime, suporte, autorização de adoção e fork XP permanecem desconhecidos; desenvolvimento pessoal independente.

## 1. Entregáveis

- [x] ARCHITECTURE_DESIGN: contexto, fronteiras, ADRs propostas, componentes, contratos, fluxo de login, VIP.
- [x] IDENTITY_AND_LIFECYCLE_DESIGN: política, estados, persistência, revogação, scopes, SLO e falhas.
- [x] THREAT_MODEL: ameaças defensivas e rastreabilidade SEC-01..16/GOV-T01..09.
- [x] DEPENDENCY_EVALUATION: shortlist OIDC e gates de seleção.
- [x] POC_AND_TEST_PLAN: POCs, casos, ferramentas e evidências.
- [x] STAGE_02_ACCEPTANCE: gates do próximo estágio e decisões pendentes.
- [x] STAGE_03A_PROMPT: próximo trabalho no ambiente pessoal somente após aceite.
- [x] PROJECT_STATE atualizado sobre a revisão Stage 01 R1.
- [ ] Aprovação humana das decisões propostas.
- [ ] Fixação de versão de biblioteca e verificação de dependências no lab.
- [ ] Executar testes/medir e comparar B1 vs C; nenhuma alternativa aprovada definitivamente.
- [ ] Aceite de implantação e riscos operacionais (futuro).

## 2. Decisões propostas a aprovar

- OIDC-first, perfil servidor confidencial + PKCE S256; sem SAML paralelo.
- Hipótese plugin próprio C, biblioteca consolidada, WPO365 OIDC concorrente.
- Monólito modular, domínio isolado do WordPress, DI explícita e portas reais; sem serviço externo novo.
- Política deny-by-default, identidade tenant + oid, grant por projeto, vínculo durável, preservação WP_User.
- Manual explícito e fonte simulada primeiro, gestão Entra por grupos/App Roles em evolução; auto-provision OFF default.
- Bloqueio durável dominante, sessões geridas e política de autorização contínua; nenhum cache positivo persistente na baseline até prova.
- POC inicial single-site e lab próprio; multisite e outros mecanismos devem ser verificados antes de adoção.
- PHP 8.3 como baseline proposta, sem afirmar runtime VIP do projeto; confirmar versão suportada e compatibilidade.
- SLO proposto Stage 00 permanece meta de adoção, não promessa do laboratório.

## 3. Gate Stage 03.A

Aprovação humana e ambiente pessoal disponível. Montar lab isolado (DDEV/Docker), WordPress local, banco, HTTPS, runtime, ferramentas de testes e IdP lab consolidado ou opção documentada; não usar informações sigilosas. Escolher biblioteca depois de verificação de versão, licença, perfil OIDC/PKCE, dependências e compatibilidade. Evidence report: comandos reais, versões, status, login WP local e suite mínima; se ambiente indisponível, registrar blocker. Não executar Stage 03.B antes de aceite do setup. Não executar POC de produção e não declarar segurança certificada. POC B1 concorrente dependente de licença/edição disponíveis, lacuna não invalida por si só a opção de terceiro.

## 4. Questões remanescentes

| Questão | Status | Impacto |
|---|---|---|
| Biblioteca OIDC | facile-it 1.2.0 observada, PKCE não confirmado documentalmente; jumbojett alternativa com S256 documentado, implementação P | Bloqueia fixação e fluxo OIDC real, não setup |
| Perfil Entra e claims | tenant/eligibilidade/assignment e app roles reais por confirmar | Não impede fixture local; bloqueia integração real |
| Ciclo de vida | D1 lab; D2 origem/fan-out e confirmação não definidos | Não garante SLO; bloqueia rollout até validação |
| Source manual vs Entra | manual explícito inicial e gerenciado futuro; grant source e precedência | Revisar concretamente no Stage 03 |
| Tabelas e multisite | modelo lógico, consistência real não testada | Gate posterior para rede e VIP |
| Compatibilidade VIP | OIDC em uso relatado; suporte SAML documentado e ticket sem protocolo exigido | Testar implantação e limites, não veta OIDC a priori |
| Outras vias e suporte | hooks candidatos, concorrência e Auth0/Jetpack não provados | Gate antes de adoção real |
| Licenças e distribuição | licença produto e SBOM/fornecedor a validar | Escolha e release |
| Revisão independente | ainda não feita sobre novo código inexistente | Secure SDLC e aprovação de adoção |
| TCO | estimativas não verificadas de implementação/operação | Decisão final C vs B1 |
| Fork XP | indisponível | Diagnóstico/migração legado, não bloqueia produto genérico |

Gates G01–G11 (Stage 01) e Q01–Q20 (Stage 00) preservados. Sem evidências de execução não atribuir PASS. A arquitetura pode mudar com resultados da POC; revisão deve preservar identificadores e documentar mudanças. Nenhuma ferramenta de IA, skill ou verificação de documentos comprova segurança.

## 5. Recomendação

Aprovar o Stage 02 **apenas como arquitetura candidata e plano de POC**. Próximo passo 03.A local, o primeiro estágio que necessita WordPress funcionando. O usuário deve confirmar o setup e biblioteca antes de começar 03.B. Nenhuma adoção real da XP ou outro ambiente foi autorizada. Não iniciar automaticamente nenhuma fase posterior.
