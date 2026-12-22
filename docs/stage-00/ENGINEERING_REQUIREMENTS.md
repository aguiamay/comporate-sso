# Stage 00 — Requisitos de engenharia e qualidade

**Data:** 21/12/2026. Requisitos para alternativas futuras e decisão de arquitetura. A referência pública foi revalidada localmente no Stage 00.A; o fork XP não está disponível. Achados técnicos do upstream não comprovam vulnerabilidades na versão em produção. Nenhuma arquitetura foi selecionada e não há implementação nesta etapa.

## 1. Princípios obrigatórios

| Requisito | Aplicação e evidência esperada |
|---|---|
| POO, SOLID, Separation of Concerns | Classes coesas, responsabilidade explícita, módulos com contratos e testes por comportamento. Mudança de protocolo/Graph/WordPress não deve exigir reescrever a política de autorização. |
| Dependency Injection e Composition over Inheritance | Construção/configuração explícita; composição dos serviços de identidade, política, sessões, persistência e telemetria; mocks/stubs nos limites necessários. |
| Namespaces e autoload PSR-4 via Composer | Autoload versionado, nomes exclusivos e build/deploy reprodutível. Avaliar isolamento de dependências que conflitam entre plugins WP. |
| PHP moderno e contratos | Versões suportadas por XP/VIP reconhecidas, strict_types nos módulos próprios, interfaces e tipos claros, validação de fronteira de entrada; sem implementar crypto/protocolo do zero. |
| Modularidade, coesão e baixo acoplamento | Dependências unidirecionais, sem ciclos; regras de negócio isoladas de infraestrutura, WordPress e protocolo. |
| Estado | Minimizar globals, Singletons, estáticos e serviço locator. Contexto de request e configuração imutável por ambiente; persistência e concorrência explícitas. |
| KISS/DRY/YAGNI | Reutilizar APIs core e bibliotecas consolidadas, manter menor conjunto de abstrações com benefício comprovado; não generalizar para cenários fora dos requisitos. |
| Segurança e observabilidade by design | Threat model, deny-by-default, validação de entrada, secrets, log seguro e auditoria, trilha de revogação, falhas fechadas, fluxo alternativo controlado. |

O upstream tem classes relativamente pequenas, mas acopla autenticação, provisionamento, roles e UI à classe principal, usa singletons, helpers estáticos e sessão global. Preservar contratos úteis de hooks e experiência funcional quando necessário, sem reproduzir acoplamentos que inviabilizem testes e governança.

## 2. Arquitetura a avaliar

Clean Architecture e Ports and Adapters são referências para reduzir acoplamentos que efetivamente mudam. Avaliar preferencialmente limites entre regra de autorização/lifecycle, mecanismo de autenticação (SAML ou OIDC), fonte de autorização (IAM/Graph/SCIM/eventos), armazenamento WP e gerenciamento de sessões/capabilities, interfaces de entrada (hooks, admin, sincronização) e observabilidade. Uma alternativa de terceiro pode satisfazer boa parte do escopo com adaptadores mínimos. Testar o custo de extensão e patching antes de optar por fork.

Critérios objetivos: política de acesso testável sem bootstrap WordPress, camada WordPress com testes integrados reais, biblioteca de protocolo substituível quando necessário, zero ciclo de dependência, tratamento previsível de erro, tempo de resposta aceitável e facilidade de manutenção. Comparar complexidade de módulos com necessidade concreta, reduzir interfaces de item único quando não isolam dependência real. Stage 01 decidirá estrutura e tecnologia após comparar alternativas.

## 3. Segurança de software e execução de testes

Baseline OWASP ASVS 5.0 L2, com seleção de L3 para funções privilegiadas, tratamento de escopos mínimos (10.2.3) e confirmação reforçada para operações muito sensíveis (7.5.3); mapear demais requisitos aplicáveis após threat model. OIDC usar RFC 9700/OIDC Core/CVE atuais, SAML biblioteca e perfil de segurança consolidados. Avaliar requisitos de XML e assertions se SAML. APIs de WordPress para operações locais e chamadas externas. [ASVS](https://owasp.org/www-project-application-security-verification-standard/), [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html).

| Camada de qualidade | Escopo |
|---|---|
| Pest e PHPUnit | Avaliar Pest para ergonomia e PHPUnit como base; escolher versões compatíveis com PHP e WordPress PHPUnit test suite. |
| Unitários | Política de convite/tenant/assignment, vínculo estável, mapeamento manual/gerido, estados e precedência, TTL e transições, serialização e redaction. |
| Integração | WordPress real, WP_User/capabilities, sessões, reset, Application Passwords, REST/XML-RPC, multisite, settings, object cache, jobs e outros hooks. |
| Contratos | Clientes OIDC/SAML, metadata/keys, Graph ou SCIM, mensagens/eventos de revogação, respostas 429/5xx, paginação/versão/schema. Dobles com entradas sintéticas e, em etapa aprovada, IdP de laboratório. |
| Segurança e negativos | Claim inválida/ausente, assinatura 0/-1/false, issuer/audience/tenant divergentes, replay, CSRF, race, URLs inválidas, segredos/log, bypass de credenciais, overage, fallbacks e indisponibilidade. |
| Regressão | Cada SEC-01 a SEC-16 e GOV-T01 a GOV-T09 rastreado para cenário automatizado e evidência. Migração conserva ID/autoria e rollback não reativa corp bloqueado. |
| Carga/resiliência | Rollover, cache stampede, concorrência, indisponibilidade de nó, atraso/retries, volume típico e pico, latência e SLO revogação. |
| Mutation Testing | Avaliar ferramenta (ex. Infection) e aplicar em regras críticas determinísticas, como negar sem assignment, expiry, bloqueio dominante, identificação e mapeamento. Mutantes sobreviventes relevantes exigem revisão. |

Componentes de authN, authZ, provisionamento, reavaliação e revogação têm testes específicos; critérios de eficácia incluem casos negativos, falhas parciais e invariantes de dados. Cobertura percentual pode auxiliar diagnóstico, não é evidência única.

## 4. Quality gates propostos para CI/CD

| Gate | Condição de aprovação |
|---|---|
| Ambiente/build | PHP/WP/Composer definidos por matriz alvo e compatibilidade VIP, dependências travadas, pacote reproduzível e identificável por versão/commit, licenças e SBOM gerados. |
| Lint e análise | PHP lint e PHPStan em nível acordado com equipe, sem novos erros; baseline legado se inevitável documentado e com plano de redução. |
| Coding standards | PHPCS com WPCS e WordPress-VIP-Go; sem erros bloqueantes, warnings avaliados e exceções pontuais justificadas. [VIP PHPCS](https://docs.wpvip.com/php_codesniffer/run-against-code/). |
| Testes | Unitários, integração, contrato, segurança e regressão obrigatórios; nenhuma falha em posição crítica; testes de lifecycle/canais/SLO e suporte com fixtures de lab. |
| Supply chain | Composer Audit e inventário de dependências incorporadas (não cobertas automaticamente), advisories/CVEs com alcance, nenhum risco alto/crítico explorável aberto sem tratamento formal da equipe responsável. |
| Segurança e implementação | Revisão independente de diff sensível, threat model atualizado, política de logs e secrets, ASVS mapeado com evidência/teste/NA justificado; decisão de riscos residuais registrada. |
| Release e operação | Versionamento semântico, changelog, configuração por ambiente, aprovação de release, piloto, compatibilidade com migração, rollback ensaiado, monitoramento e dono de plantão. Preservar ID e bloqueio ao reverter versão. |

Propor pipeline central que publique artefatos versionados e acompanhe qual versão/configuração está em cada projeto. Avaliar mecanismo de distribuição e identidade de pacote per WP VIP sem atualização automática não controlada. Segregar segredos do build e evitar scripts de origem não verificada. Nenhuma instalação de ferramentas, CI ou configuração será feita neste estágio.

## 5. Critérios de decisão do Stage 01

Comparar: integração com terceiro mantido, modernização/fork legado, novo plugin com biblioteca mantida, SAML e OIDC. Definir matriz de requisitos obrigatórios, custo total de propriedade (licenças, manutenção de dependências, IAM, SOC e plantão), cobertura de revogação/migração, compatibilidade VIP e interoperabilidade. Rejeitar alternativa sem caminho verificável para requisito de segurança/governança essencial. Executar somente POCs autorizadas após aprovação humana do estágio; nenhuma decisão definitiva aqui.
