# Stage 01 — Matriz de decisão

**Data:** 22/12/2026. Instrumento de decisão documental, não ranking de segurança comprovada. Legenda: **E** evidência no escopo documental; **C** caminho mediante desenvolvimento/complemento; **P** pendente comprovação (não é falha demonstrada); **N** comprovadamente não atende na configuração descrita; **NA** não aplicável. Gating na adoção exige evidência concreta: código/versão, testes, revisão ou aceite pertinente. A = modernizar baseline; B1 = WPO365 OIDC + INTEGRATE; B2 = miniOrange SAML + SCIM; B3 = OIDC Generic + camada; C = novo plugin, OIDC-first (revisão 1).

## 1. Requisitos eliminatórios

| Gate | A | B1 | B2 | B3 | C | Evidência exigida antes de adoção |
|---|---|---|---|---|---|---|
| G01 Grant explícito por projeto e deny-by-default | C | P | P | C | C | Assignment IdP + gate local, negar sincronia desconhecida; caso identidade válida não atribuída |
| G02 Vínculo imutável + preservação de usuário/autoria | C | P | P | P | C | Tenant/ID; migração supervisionada; mesmo ID com rename; nenhuma associação por e-mail; autoria preservada |
| G03 Remover privilégio e revogar sessões/canais | C | P | P | C | C | Sessões abertas e vias alternativas bloqueadas com timestamps, inclusive downgrade |
| G04 Governança central, emergência e reconciliação | C | C | C | C | C | Revogação em N destinos, fonte confiável, prova de frescor, alerta; SCIM isolado = N para SLO proposto |
| G05 Bloqueio dominante/rollback seguro | C | P | P | C | C | Retry, atraso e restore não recuperam grant; política de rollback e contenção |
| G06 Protocolo seguro, Entra | C | E/P | E/P | E/P | C | Integração declarada não demonstra segurança: biblioteca/versão e testes de contrato |
| G07 Compatibilidade técnica com VIP e requisitos operacionais | P | P | P | P | P | OIDC já funciona na instalação relatada; documentação VIP explicita suporte SAML, ticket não exige protocolo. Validar cada plugin, configuração WP, cron, cache, acesso de suporte e restrições; não excluir OIDC por ausência de documentação específica |
| G08 Segregação fluxos e suporte | C | P | P | P | C | Usuários externos/serviços/suporte preservados sem reabrir acesso corporativo |
| G09 Cadeia de dependências e revisão independente | C | P | P | P | C | SBOM, licença, versão, advisories, revisão código inclusive edição premium, updates |
| G10 Testabilidade de regras e regressão | C | P | P | P | C | Unit/regressão de lifecycle sem WP + integração do produto, evidência de canais e SLO |
| G11 Operação e privacidade | C | P | P | P | C | Segredos/logs, dados a terceiros, auditoria e acessos, proprietário da operação |

E/P em G06: existência de integração/protocolo documentada pelo fornecedor, validação real pendente. Todos têm gates P/C não fechados. Nenhuma solução plenamente aprovada; não compensar esse fato com nota. Não há veto de protocolo: A, B1, B3 e C podem ser avaliados em OIDC, B2 em SAML; a documentação VIP é diferença de suporte operacional, não requisito eliminatório. O uso atual de OIDC relatado não homologa versões novas; testar runtime e requisitos operacionais de cada alternativa antes de adoção. Fontes por candidato em ALTERNATIVES_ASSESSMENT, critérios de governança no Stage 00.

## 2. Comparação qualitativa após o filtro

| Critério | Peso proposto | A | B1 | B2 | B3 | C |
|---|---:|---|---|---|---|---|
| Segurança | 25% | Base com 16 achados; remediação ampla | Changelog ativo, inspeção edição necessária | Changelog ativo, edição premium não inspecionada | Código público, changelog de correções e account linking | Biblioteca mantida + responsabilidade pelo restante; só hipótese |
| Governança/lifecycle | 25% | Exige subsistema novo | Melhor cobertura documental SCIM/Graph/roles; sessões e prazo P | SCIM declarada; extensão/privilégios P | Sem lifecycle abrangente comprovado | Projetado para requisitos exatos, mas não construído |
| VIP | 15% | OIDC em uso relatado; novo fork P | OIDC declarado, implantação P | SAML declarado e suporte documentado, implantação P | OIDC declarado, implantação P | OIDC-first; implantação P |
| Manutenibilidade | 10% | Forte esforço próprio + código legado | Vendor atual; review edição e extensão | Vendor atual; contratos/updates | Núcleo aberto; extensão e upgrades | Controle próprio; equipe/atualização indispensável |
| Testabilidade | 10% | Refatoração ampla | Hooks/testes internos premium P; extensão pode isolar domínio | Hooks declarados, cobertura premium P | Código público, integração WP e extensão | Separação proposta, testes próprios a implementar |
| TCO 3 anos | 10% | Desconhecido, esforço alto | Cotação e esforço desconhecidos | Cotação e esforço desconhecidos | Licença aberta, custo extensão desconhecido | Esforço de engenharia e operação desconhecido |
| Operação/vendor | 5% | Sem fornecedor comercial, risco legado | Licença e egress/plantão P | Licença e egress/plantão P | Menor lock-in, manter extensão | Maior responsabilidade própria, pode evitar serviço novo |

Não há base para nota observada por candidato, principalmente TCO, testes, implantação VIP e capacidade real de revogação. A matriz ponderada quantitativa abaixo é **apenas análise de sensibilidade condicional**, não medição. Reapreciar pesos com usuário/IAM/AppSec; nenhum peso derroga os gates.

## 3. Sensibilidade — cenários de planejamento, não pontuação factual

Escala hipotética 0–5, em que 5 representa ajuste excelente **se** evidências futuras cumprirem critérios, 3 aceitável com complemento, 1 alto esforço/desvantagem. Não atribuir valor observado a itens desconhecidos. Avaliar somente B1 vs C, as duas opções prioritárias de investigação. Quando um gate falhar, a opção é removida independentemente dos números. A/B2/B3 não são ranqueados numericamente por insuficiência de evidências; A preterida por remediação, B2 reserva, B3 alternativa com maior complemento de lifecycle.

Hipótese H1: ambos fecham todos os gates; B1 exige apenas adaptador limitado; C entrega política e biblioteca com qualidade, mas assume manutenção e custo. Vetores ilustrativos na ordem dos critérios da tabela: B1 = [4,4,4,4,3,4,3]; C = [4,5,4,3,5,2,3]. Racional: mesma hipótese de segurança/VIP; B1 manutenção fornecedor e TCO mais favoráveis, C flexibilidade e teste unitário de domínio; governança C ajustada ao produto; operação semelhante. Isso NÃO presume segurança comprovada.

| Cenário (pesos somam 100%) | B1 /5 | C /5 | Consequência |
|---|---:|---:|---|
| Base 25/25/15/10/10/10/5 | 3,85 | 4,00 | C ligeiramente favorecida sob as hipóteses |
| Custo/operação priorizados 20/20/15/10/5/20/10 | 3,85 | 3,65 | B1 pode vencer |
| Governança/testabilidade priorizadas 25/35/10/5/15/5/5 | 3,80 | 4,30 | C favorecida |
| Se B1 demonstrar governança e testabilidade 5/4 em vez de 4/3, pesos base | 4,20 | 4,00 | B1 pode vencer sem alterar pesos |
| B1 não demonstra revogação de sessão ou bloqueio dominante | Eliminada para adoção | Só se C fechar gates | A nota é irrelevante |

Fórmula: soma(peso × nota hipotética)/100. Confirmar todos os pesos e recalcular com dados verificáveis. A diferença pequena em H1 não sustenta decisão definitiva. O exercício mostra quais evidências podem inverter a escolha: sessões e revogação, custo de extensão do produto, testabilidade e custo operacional. Decisão procedimental: C como hipótese de arquitetura, B1 como validação concorrente, B2 reserva; não iniciar implementação de produção com base na nota.
