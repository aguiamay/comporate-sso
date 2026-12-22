# Stage 02 — Plano de POC (Stage 03) e estratégia de testes

**Status:** plano, não testes executados. Objetivo: reduzir incertezas G01..G11, não construir plugin completo ou lançar. Laboratório pessoal, dados/fakes próprios, sem sistemas corporativos, credenciais ou dados de produção. O usuário aprova execução e instalações. OIDC-first R1; WPO365 OIDC mantém possibilidade concorrente. Registrar bloqueadores e resultados não executados como tal. Não iniciar Stage 04 automaticamente.

## 1. Decisão de sequência

**Stage 03.A — Laboratório e seleção de candidato:** WordPress local em container/VM isolado (DDEV ou Docker Compose conforme preferência), PHP 8.3 como proposta, versão WP estável suportada a verificar, DB MySQL/MariaDB compatível, Composer/PHPUnit; ambiente HTTPS/hostname de desenvolvimento necessário para cookies e IdP. Registrar versões e lock, WordPress single-site, dois perfis de conta corp e independente, IdP OIDC de laboratório autocontido/fixture em rede local, sem IdP real. Escolher IdP local consolidado com OIDC (ex. Keycloak em container, versão estável e licenças a verificar); não escrever IdP simplificado para testes integrados. O IdP genérico de laboratório precisa emitir identidade/claims fictícias que correspondam ao contrato tenant + oid; use configuração isolada de claims próprias do lab, issuer específico confiável e perfil de teste separado. Não afrouxar validações da configuração Entra real. Um POC em Keycloak valida o fluxo OIDC e a integração WP, não comprova comportamento específico Entra. Contratos unitários usam doubles, sem depender de uma rede. Nenhum segredo real nem valores de laboratório commitados.

**Stage 03.B — POC vertical efêmera C:** testar uma biblioteca pinada após gates, integração mínima com WordPress para iniciar/concluir autenticação OIDC e decisão de acesso explícita, WP_User existente e preservação de identidade, política e revogação local com fonte sintética e ciclo de vida básico. POC descartável, não arquitetura completa nem plugin pronto; aplicar SOLID onde útil e documentar limitações. Opcionalmente usar IdP próprio de desenvolvimento Entra somente com autorização do usuário, configuração independente e sem credenciais fornecidas ao assistente; não é indispensável para 03.A.

**Stage 03.C — Validação e contraponto B1:** solicitar respostas do fornecedor WPO365 (RFI Stage 01) e edição disponível/legítima, testar mesmo conjunto de gates em ambiente isolado se acesso à edição necessária for autorizado. Se não disponível, registrar P (desconhecido) e proceder condicionalmente com C, não declarar produto B1 inseguro nem inferior por falta de licença. Sem compra ou instalação externa não autorizada.

Não iniciar simultaneamente duas implementações próprias nem construir Graph completo, SCIM, evento de production IAM, broker central, UI administrativa final, suporte multisite ou migração real. Fonte de autorização simulada no D1. Teste de Graph real/SCIM/múltiplos sites e validação VIP são subsequentes, não implicitamente aprovados.

## 2. Casos de aceite planejados

Cada caso reporta PASS/FAIL/BLOCKED/NOT RUN, versão do software, tipo de teste, evidência sanitizada, pré-condições, efeitos esperados e observados. Testes abaixo descritos pelo comportamento esperado, usando fixtures sintéticas fornecidas pelo lab; não é procedimento de exploração. POC inicial precisa priorizar P01..P10, P14, P16 e P19 (os demais podem ficar condicionados a fases posteriores com registro). Todos são obrigatórios antes de adoção conforme escopo.

| ID | Caso / camada | Resultado esperado | Rastreabilidade |
|---|---|---|---|
| P01 | Ambiente/build local | Runtime e dependências pinadas, HTTPS lab, WP saudável, logs sem segredo; nenhuma conexão XP | G09 |
| P02 | Unit/contract OIDC válido e inválido | Cliente biblioteca conclui fluxo válido; tokens/claims/transações inválidas são rejeitados, sem conta ou sessão | TM-03/04, SEC-05/06/07 |
| P03 | Login com tenant/membership/assignment não autorizado | negar, sem novo WP_User, sem sessão | GOV-T01, G01/G06 |
| P04 | Login autorizado para projeto A, scope B não autorizado; role allowlist | sessão A apenas, B negado, role sem elevação implícita | GOV-T01/09, G01/G08 |
| P05 | Identidade imutável e rename, mesma conta; conflito e novo oid | preservar WP ID e autoria, não religar por email; conflito nega | GOV-T02, G02 |
| P06 | Auto-provision OFF, depois opt-in condicionado; concorrência | sem grant não criar; criação única após autorização, consistente | GOV-T03 |
| P07 | Revogar corp ativo em dois browsers e sessões simultâneas no WP lab | bloqueio durável, sessão anterior não autoriza nova requisição; reduzir role e invalidar; timestamps e auditoria | GOV-T04, G03 |
| P08 | Ação protegida, REST/admin e tentativas de login alternativo corp; controles para contas independentes | negar somente corp bloqueado e caminhos inválidos; clientes/assinantes/serviço/suporte lab mantêm acesso esperado | GOV-T04/09, G08 |
| P09 | Evento duplicado/atrasado com block ativo, callback concorrente | idempotência, sem reativação; confirmar efeito ou alertar | GOV-T05, G05 |
| P10 | IdP/fonte/cache/job indisponível, grant expirado, leitura concorrente | novo login ou grant desconhecido nega; stale após TTL nega; públicos independentes intactos | GOV-T06 |
| P11 | Reconciliar vínculos e conflitos, snapshot parcial | listar divergência/órfão, não excluir autoria, não tratar erro como remoção em massa; reativar só aprovado | GOV-T07 |
| P12 | Multiprojeto, multisite, sessões alternativas/Jetpack e suporte real controlado | scope e efeito colateral medidos; outros sites/usuários preservados; se não testar, suporte multisite pendente | GOV-T04/09, G03/G08 |
| P13 | Estado preservado após rollback compatível, versão sem enforcement | não reativar grant; release sem enforce impedida por controle de deploy; procedimento não testado é blocker adoção | GOV-T05, G05 |
| P14 | Logs, erros e segredos de teste | sem marcadores de token/código/credencial nos logs/telas/DB; audit correlacionado e redigido | GOV-T08, G11 |
| P15 | Operador e roles/caps, admin local e import falho | menor privilégio, grant não elevado sem autoridade, configuração íntegra, trilha | GOV-T09, TM-12/16 |
| P16 | Qualidade e dependências | lint/SCA/PHPCS/PHPStan/testes reais, versões e limitações registrados; sem baixar scripts não aprovados | G09/G10 |
| P17 | Revogação D2 normal/emergência e carga multi-destino | medir p95/máximo e pior destino, confirmações, falhas; não afirmar cumprimento se simulação limitada | GOV-T04/05/06/08, G04 |
| P18 | WPO365 concorrente (se edição disponível) | mesma régua de G01–G11 e P03–P17; documentar complementos/limites/licença | B1 |
| P19 | Cache/rotação de chaves e contrato HTTP | fail-closed seguro, rotação válida preserva acesso elegível, sem endpoints arbitrários; retry controlado | TM-08/09 |
| P20 | Suite integração e contrato de todos os SEC-01..16 | status individual com correlação TM, testes defensivos de decisão | SECURITY_AUDIT Stage 00 |

## 3. Qualidade e evidência

Unit: política pura sem WP, relógio fake, state machine e invariantes; resultado determinístico. Integration: WordPress real local, WP_User/roles/cookies/canais, storage/constraints, hooks e UI/CLI. Contract: adapter OIDC biblioteca, fonte de grants/fixture, HTTP, evento, schema, erros. Security: casos negativos definidos por comportamento esperado e revisão independente. Resiliência concorrente: medir cache, persistência, retry, TTL, corrida. Cobertura é auxiliar: priorizar invariantes e branch coverage de decisões de deny; não premiar percentual vazio. Mutation testing opcional em regras puras após base estável. Manter testes pequenos e reproduzíveis sem rede real, integration isolada.

Propor PHPUnit como referência base e Pest apenas se compatível com ambiente e bootstrapping WP. Configurar phpcs.xml.dist com WPCS/VIPCS e PHPCompatibilityWP conforme runtime, PHPStan para src, CI com composer validate/audit, SBOM e secret scanning. Não instalar ou executar nada nesta fase. Ferramenta não disponível deve registrar NOT RUN. Code coverage driver PCOV ou Xdebug só se disponível, não confundir resultado de unit com integration.

Entregáveis Stage 03.A: compose/DDEV e instruções, versões, checklist de biblioteca, fixtures/identidades, relatório de setup. Stage 03.B/C: POC local mínima em ramo separado, relatórios de testes/evidências, riscos/Gates e revisão ADR. Não incluir credenciais, tokens ou banco corporativo. Artefato POC não é release. Gate de aprovação: P01–10/P14/P16/P19 com resultado reproduzível ou bloqueador explicitamente registrado; P19 é requisito de escolha de biblioteca. Se POC não fecha controles críticos (vínculo/autorização/revogação), não avançar implementação como solução pronta. P17 SLO real e outros gates de adoção não provados pelo lab.

## 4. Testes manuais que o responsável poderá executar

1. Abrir WordPress local e confirmar login nativo de conta independente.
2. Acionar SSO de identidade sintética autorizada e verificar role e WP ID.
3. Tentar identidade sintética não autorizada por meio da experiência normal de login; deve negar sem criação de conta.
4. Abrir duas sessões com conta corp e revogar grant através do mecanismo administrativo de laboratório autorizado; ao recarregar, verificar que ambas perdem acesso, sem afetar conta independente.
5. Reautorizar explicitamente em fixture e validar novo login autorizado; evento antigo não deve reativar sozinho.
6. Simular fonte indisponível com fixture, aguardar/avançar relógio no teste; verificar TTL e relatório.
7. Exportar relatório com tempos e testes PASS/FAIL/NOT RUN, sem tokens.

Não confundir esses passos com testes de produção, pen test ou homologação VIP. Em 03.A primeiro montaremos o ambiente e selecionaremos biblioteca; 03.B só após revisão do setup.
