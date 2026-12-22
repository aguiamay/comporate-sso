# Stage 02 — Threat modeling defensivo e rastreabilidade

**Data:** 22/12/2026. **Status:** modelo de ameaças proposto, não auditoria da implementação ou prova de exploração. Nenhuma implementação existe. Escopo: login OIDC, identidade, autorização, provisioning, lifecycle, sessão, integração WordPress, persistência, configuração, dependências, operação. Todos os testes futuros em laboratório próprio, fixtures sintéticas e permissões explícitas. Referências: [OWASP ASVS 5.0.0](https://asvs.owasp.org/), [OIDC Core](https://openid.net/specs/openid-connect-core-1_0.html), [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html), [WordPress Security](https://developer.wordpress.org/apis/security/), [VIP Security](https://docs.wpvip.com/security-controls/wordpress/sso/). Aplicar ASVS L2 como baseline e L3 selecionado para funções privilegiadas; mapear requisitos individuais verificáveis ao iniciar implementação, sem alegar conformidade/certificação.

## 1. Ativos, objetivos e limites

Ativos: identidade validada, grant/role e bloqueio, sessão WP, segredos de cliente/serviço, dados pessoais mínimos, histórico/autoria, trilha de auditoria e disponibilidade. Propriedades: autenticidade, integridade, autorização explícita, confidencialidade, disponibilidade segura, rastreabilidade e isolamento por site. Ameaças por fronteira: usuário/navegador não confiável, entrada de login, terceiro IdP/fonte externa, administrador/operador, estado concorrente, dependência, deploy e outros plugins. Controle de host/DB/deploy é risco operacional distinto: não prometer que plugin impede quem pode editar ou desativar seu código. Dados em sistemas reais fora do escopo.

## 2. Registro de ameaças (STRIDE como classificação)

Prioridade P0 = requisito de segurança bloqueante para POC/adoção; P1 = alto impacto, validar antes de adoção; P2 = operacional/defesa em profundidade. Não são severidades de vulnerabilidades observadas; risco residual só após controles implantados e comprovados. Cada requisito futuro deve ligar código, teste e evidência.

| ID | Classe / ameaça | Controle preventivo esperado | Evidência negativa/aceite em lab | Prioridade |
|---|---|---|---|---|
| TM-01 | Spoofing: identidade, tenant, issuer/client não autorizados | Biblioteca valida transação e token, issuer, audience, tenant, oid; eligibility e grant explícito | Identidades fora do tenant/sem grant/rejeitadas não criam conta nem sessão | P0 |
| TM-02 | Elevation: vínculo incorreto após rename, duplicidade e reutilização de email | Chave imutável e unicidade, migração supervisionada; conflito nega | Rename mantém WP ID; novo oid não herda conta, roles ou autoria | P0 |
| TM-03 | Tampering: falha de validação criptográfica, chave/algoritmo inadequado ou claims ausentes | Biblioteca versão aprovada, rejeição estrita de qualquer falha, tipo de chave/algoritmo compatível | Fixtures de contrato com tokens inválidos/expirados retornam falha sem sessão | P0 |
| TM-04 | Tampering: transação de login inválida/reutilizada ou cross-site | state, nonce, PKCE, correlação ao browser/tenant/redirect fixo, consumo atômico, TTL | Contratos negativos genéricos de transação e duplicidade; nenhuma sessão; erro não expõe trace | P0 |
| TM-05 | Elevation: provisionamento e excesso de privilégios | Deny-by-default, auto-provision OFF, role allowlist/teto, assignment por escopo | Sem grant nenhuma conta; usuário comum não cria grants; role manual não supera teto | P0 |
| TM-06 | Elevation: sessão persistente após offboarding/downgrade | Bloqueio durável dominante, política contínua, invalidação de sessão, remoção de caps | Sessões abertas, REST/admin e demais canais negam após revogação; medir tempo | P0 |
| TM-07 | Elevation: canal alternativo do corp | Identidade classificada, corp SSO-only, recuperação e Application Passwords governadas, hooks verificados | Credenciais alternativas corp não reabrem sessão; serviço/suporte independentemente operam | P0 |
| TM-08 | Tampering: configuração de descoberta/endpoint e chaves indevidas | Origem tenant/config allowlist, HTTPS, validação metadata, cache de chave escopado com validade, operações autenticadas | Metadados não autorizados e falha de rede resultam em rejeição segura, sem URL arbitrária | P0 |
| TM-09 | DoS: refresh, throttling, cache/job indisponível | Cache descartável, locks/retry/backoff, timeout, limites, health e TTL, sem chamada Graph em cada request | Falhas e estado vencido negam corp; público independente continua; sem tempestade de retry | P1 |
| TM-10 | Disclosure: segredo/token/PII em tela, DB, logs ou mensagens | Segredos por ambiente, redaction e allowlist de campos, sem armazenamento de token desnecessário, erro genérico | Marcadores sintéticos sensíveis ausentes em saída/log/DB e export de diagnóstico | P0 |
| TM-11 | Tampering: eventos atrasados/duplicados, snapshot incompleto, concorrência com login | Dedup, versão, block dominante, CAS, reconciliação e rechecagem de política | Duplicação/idempotência, out-of-order e rollback não reativam; erro não apaga massa | P0 |
| TM-12 | Elevation: administração indevida de configuração e migração | Capability específica, verificação de intenção CSRF, validação, operações críticas protegidas, audit | Operador sem permissão não altera config/grants; import inválido preserva dados; ação de reautorização registrada | P0 |
| TM-13 | Repudiation: negação de responsabilidade por concessão/remoção | Auditoria de actor/source, scope, state, epoch, timestamp, correlation; trilha sem segredos | Transições podem ser reconstruídas; falha do sink alerta; não liberar privilégio sem evidência exigida | P1 |
| TM-14 | Supply chain: pacote comprometido ou incompatível | Composer lock, versões, provenance, licença, SBOM/SCA, revisão e isolamento de namespace | Scan report real, versão pinada, dependências transitivas e artefato verificados; não confiar em popularidade | P0 |
| TM-15 | Elevation: bypass de governança via drift, desativação rollback/deploy | Propriedade operacional, monitorar versão/enforcement, compatibilidade de schema, contenção independente | Rollback compatível mantém bloqueio; versão sem enforcement não é liberada; operador alertado | P0 para adoção |
| TM-16 | Disclosure/DoS: superfícies de erros e manutenção fora do escopo | Saída escapada e mensagens mínimas, handler autenticado, limpeza/TTL, rate limits | Texto de erro sintético não executável; sem path/segredo; imports falhos não alteram DB | P1 |
| TM-17 | Isolation: corp revogado bloqueia cliente independente, ou acesso cruza projetos | Tipagem de conta e scope, autorização local por projeto, multisite testado antes de uso | Acesso fora de scope negado; outros públicos preservados, exceções suporte delimitadas | P0 |
| TM-18 | Availability/integrity: autorização servida desatualizada por réplica ou cache | Fonte durável, consistência de leitura, cache positivo persistente desabilitado inicialmente, versão/TTL | Estado bloqueado não se torna ativo após cache clear, concorrência ou atraso simulado | P0 |

## 3. Rastreabilidade dos findings anteriores

Os SEC-01..16 são findings da baseline upstream, não vulnerabilidades comprovadas no novo código ou no fork real. Não reproduzir exploits; usar condições de teste defensivas e comportamento esperado. Mapeamento ao threat model e capítulos ASVS, sem fabricar IDs granulares que ainda precisam ser selecionados do padrão oficial.

| Finding | Controle/threat | Família ASVS 5.0 proposta |
|---|---|---|
| SEC-01 associação mutável | TM-01/02, GOV-T01/02 | Autenticação, autorização, OAuth/OIDC |
| SEC-02 sessão/role persistente | TM-06/11/18, GOV-T04/05/06 | Sessões, autorização |
| SEC-03 canais alternativos | TM-07/17, GOV-T04/09 | Autenticação, sessão, autorização |
| SEC-04 autorização/provision inadequados | TM-05/17, GOV-T01/03/09 | Autorização |
| SEC-05 validação de ID token | TM-01/03 | Tokens autocontidos, OAuth/OIDC |
| SEC-06 tratamento de verificação | TM-03/14 | Criptografia, tokens |
| SEC-07 transação | TM-04 | OAuth/OIDC, sessão |
| SEC-08 atualização pública discovery | TM-08/09/12 | Configuração, comunicações, autorização |
| SEC-09 metadata/confiança | TM-08 | Configuração, OAuth/OIDC |
| SEC-10 log | TM-10/13, GOV-T08 | Proteção de dados, logs/erros |
| SEC-11 secrets/session | TM-10/06 | Dados, configuração, sessões |
| SEC-12 JWT vendorizado | TM-14 | Arquitetura/configuração e dependências |
| SEC-13 admin/nonce | TM-12 | Autorização e validação |
| SEC-14 mensagens HTML | TM-16 | Validação, encoding, erros |
| SEC-15 migração inválida | TM-12/16 | Validação, integridade, autorização |
| SEC-16 avisos administrativos | TM-16/12 | Erros, configuração, autorização |

| Critério anterior | Controle | Caso POC |
|---|---|---|
| GOV-T01 | TM-01/05/17 | P03/04 |
| GOV-T02 | TM-02 | P05 |
| GOV-T03 | TM-05/11 | P06 |
| GOV-T04 | TM-06/07/17 | P07/08/12 |
| GOV-T05 | TM-11/15 | P09/13 |
| GOV-T06 | TM-09/18 | P10 |
| GOV-T07 | TM-11/13 | P11 |
| GOV-T08 | TM-10/13 | P14 |
| GOV-T09 | TM-05/07/12/17 | P04/08/12/15 |

## 4. Riscos que não se eliminam pela arquitetura

- IdP legítimo comprometido, credenciais privilegiadas e atacante que controla runtime/deploy. Mitigação complementar por IAM, MFA/Conditional Access, RBAC e resposta a incidente.
- Latência de origem, Graph ou SCIM, jobs e impacto no SLO; não possível garantir entrega em prazo sem medir e controlar infraestrutura. Falha fechada pode bloquear trabalho de colaboradores autorizados. Equilibrar com fonte confiável, alertas e política de contingência.
- Hooks de terceiros podem alterar ordem de autenticação e roles; uma conta WP compartilhada entre públicos pode causar efeitos colaterais. Modo coexistência e multisite exigem integração específica.
- Revisão documental da biblioteca não comprova sua implementação. Ações de supply chain e segurança precisam evidência de versão e testes.
- Logs e dados de identidade representam privacidade e retenção: política de adoção ainda não determinada. Não persistir mais dados do que o necessário.
- Cliente/IdP não autorizados para teste não pertencem à POC. Revisão independente do código produzido antes da adoção; não tratar skill ou IA como aprovação.

## 5. Critérios de revisão

Manter rastreabilidade IDs TM/SEC/GOV, casos negativos, evidência automatizada e risco residual registrado para cada release. Nenhum gate P0 pendente na adoção. Separar status desenho, testado, não testado, condicionado e não aplicável. Não atribuir CVSS a ameaças conceituais. Aceite humano e revisão independente antes de implantação.
