# Stage 01 — Checklist de aceite e próximos gates

**Data:** 22/12/2026. **Resultado recomendado:** aceitar a avaliação documental e autorizar Stage 02 condicionalmente; não considerar arquitetura aprovada para produção. O Codex não deixou documentos parciais segundo responsável. A avaliação foi feita sobre requisitos, fontes públicas e baseline fornecida, sem repetir testes de vulnerabilidades, sem acesso a sistemas reais, sem instalação ou implementação.

## 1. Entregáveis

- [x] ALTERNATIVES_ASSESSMENT — A, B e C, candidatos, bibliotecas, limites, RFI e TCO.
- [x] PROTOCOL_COMPARISON — SAML vs OIDC, documentação VIP e recomendação condicional.
- [x] GOVERNANCE_ARCHITECTURE_OPTIONS — topologias, cenários, estados e SLO propostos.
- [x] DECISION_MATRIX — gates eliminatórios, matriz de evidências, análise de sensibilidade condicional.
- [x] RECOMMENDED_APPROACH — ADR-001 proposta, riscos e contrapontos.
- [x] STAGE_01_ACCEPTANCE — evidências, lacunas e questões.
- [x] Atualizar PROJECT_STATE.
- [x] Preservar requisitos anteriores, baseline e IDs de achados.
- [x] Registrar correspondência dos 26 arquivos com ZIP original, não autenticação externa do upstream.
- [ ] Fixar versões, comparar binários completos, licenças premium, SCA e revisão do candidato. Stage 02/03.
- [ ] Escolher definitivamente protocolo/estratégia e biblioteca após validar gates da POC.
- [ ] Aprovar arquitetura/risco de produção; não está no escopo.
- [ ] Aprovação do responsável para Stage 02.

## 2. Limitações explícitas

Pesquisa documental pública em 22/12/2026: listagens de versões indexadas não são artefatos autenticados; divergências entre representações não foram resolvidas por checkout. Não houve exame de binário de terceiros ou edição premium, inventário transitivo atualizado nem teste de qualidade desses produtos. Changelog do fornecedor é evidência de manutenção declarada, não de ausência de risco. Preços comerciais podem variar, sem cotação real. Não há custo confiável de equipe, licenças do adotante, runtime efetivo nem quantidade de projetos.

Os testes Stage 00.A são registros anteriores; não reexecutados. Os 16 achados não comprovam aplicação em produção do adotante. A indisponibilidade do fork XP é pendência para diagnóstico/migração real, não para avaliação de produto genérico.

## 3. Decisões e questões para responsáveis de adoção

Preservar OPEN_QUESTIONS Stage 00 (Q01..Q20), sem inventar respostas. Agrupamento da prioridade para a próxima etapa:

| Responsável | Questões | Impacto |
|---|---|---|
| Mantenedor | Aprovar hipótese C + B1 concorrente, OIDC-first, matriz e licença do produto | Decide o escopo de Stage 02, não adoção |
| IAM | Q04,Q06,Q07,Q08,Q09: tenant, guests, assignment, App Roles, grupos, licenças, escopos, fonte/evento e fan-out | Viabilidade da política e revogação |
| AppSec | Q03,Q10,Q17,Q19: SLO, TTL, falha fechada, MFA, contas de contingência, auditoria, critérios de segurança e revisão | Limites de risco e evidência de aceitação |
| VIP/plataforma | Q13,Q14,Q15,Q16: registrar distinção entre suporte documentado SAML e uso atual OIDC; runtime e multisite, suporte, Jetpack, segredos, cron, cache e compatibilidade | Risco operacional e implantação, sem veto apriorístico OIDC |
| Donos WP/dados | Q01,Q02,Q05,Q11,Q12,Q20: mapa de acessos atuais, vínculo, migração de IDs, roles e recontratação | Migração real sem reativação indevida |
| Arquitetura/produto | Q18: N projetos/usuários, esforço, licenças, distribuição, suporte e plantão | TCO e operação durável |
| Fornecedor B1/B2 | RFI da avaliação de alternativas; edição, licença, SBOM, SLO, sessões, hooks e egress | Validação alternativa B e custo |

Enquanto não houver adoção, todas as dependências da empresa são hipóteses; construir e estudar apenas com dados sintéticos. Q01 parcialmente resolvida quanto à baseline fornecida; não resolvida quanto a fork real e autenticidade Git.

## 4. Gate Stage 02 (proposta)

- Aceite humano do escopo, hipótese principal e alternativa concorrente.
- Diagrama de contexto/fronteiras, modelo identidade/autorização/lifecycle, contratos de adapters e decisão local, mecanismo de revogação, falhas e cache.
- Threat model defensivo, abuse cases descritos pelo controle esperado, registro de riscos, rastreabilidade SEC-01..16 e GOV-T01..09, ASVS e requisitos mínimos por canal.
- Matriz de runtimes, biblioteca candidata e avaliação de licenças/dependências; plano de POC comparativa com fixtures autorizadas.
- Não iniciar produção. Primeira validação real de WordPress local e IdP de teste no Stage 03, com sucesso/falha medidos e guardrails definidos.
- Se o produto B1 fechar gates com menor custo sustentável, revisar ADR em vez de seguir C por inércia.

## 5. Resumo de aceite

O Stage 01 está documentalmente completo no escopo executado. Revisão 1: a prioridade de OIDC foi revista com base no uso atual em VIP informado pelo responsável, continuidade e adequação técnica; SAML não é requisito estabelecido pelo ticket. A confirmação de suporte formal específico não é condição prévia de desenvolvimento; compatibilidade da nova solução deve ser testada na POC. Não há garantia de SLO, protocolo homologado ou solução vencedora certificada. Avançar para Stage 02 como análise/detalhamento, não como compromisso irreversível. Aprovação humana exigida; nenhuma etapa seguinte iniciada.
