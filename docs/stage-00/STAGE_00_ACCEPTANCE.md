# Stage 00 — Checklist de aceite

**Atualização:** 22/12/2026, após Stage 00.A. **Situação:** critérios técnicos de discovery cumpridos para a referência local fornecida; recomendação de aceite humano e prosseguimento para avaliação de alternativas. Os achados do upstream não constituem confirmação de vulnerabilidades na versão XP de produção, que não foi disponibilizada.

## 1. Verificação dos critérios do prompt

| Critério | Estado | Evidência e pendência |
|---|---|---|
| Código upstream inventariado | Atendido | Referência local versão 0.7.2, SHA informado 741dde044584c3386ab1745a496491514ff40d60; 26 arquivos e hashes. ZIP original e autenticidade independente não verificados. [Dependências](DEPENDENCY_INVENTORY.md), [inventário](LEGACY_FUNCTIONAL_INVENTORY.md). |
| Fluxos de autenticação mapeados | Atendido | Sequência, hooks, persistência, admin, template, sessões e caminhos alternativos da baseline. |
| Auditoria OWASP documentada | Atendido | [Auditoria](SECURITY_AUDIT.md) com 16 findings (13 revalidados e três novos), hipóteses, controles e testes propostos. Skill pública consultada; cópia local revisada indisponível. |
| Dependências identificadas | Atendido na baseline | JWT código-base 4.0.0 (comparação normalizada), manifestos, lock vazio/desatualizado, versão WordPress/PHP declarada, ativos e advisories. Proveniência criptográfica integral e runtime XP pendentes. |
| Riscos críticos classificados com evidências | Atendido | 4 altas, 10 médias, 2 baixas. SEC-05/06 reproduzidos no helper com entradas controladas, sem bypass Entra real demonstrado. |
| Governança definida | Atendido como proposta | [Governança](IDENTITY_GOVERNANCE_REQUIREMENTS.md) preserva lifecycle, RACI, alternativas, medidas e critérios. Decisões humanas pendentes. |
| Revogação de sessões analisada | Atendido | Sessões WP e Entra independentes, alternativas, TTL/SLO, canais, concorrência e emergency block. Role local residual confirmada em teste com WP_User simulado. |
| Exigências VIP documentadas | Atendido | [Avaliação VIP](WORDPRESS_VIP_ASSESSMENT.md), suporte, APIs, cache, cron, secrets, multisite, Jetpack. |
| Limitação de produção explícita | Atendido | Todos os relatórios registram a ausência do fork XP. |
| Questões para IAM/Cybersecurity/VIP | Atendido | [Questões abertas](OPEN_QUESTIONS.md), 20 questões preservadas; Q01 parcialmente resolvida. |
| Nenhuma alteração de código-fonte | Atendido | 26/26 hashes originais conferidos após análise e manifesto antes/depois idêntico. Somente documentação editada dentro do escopo. |
| Requisitos de engenharia | Atendido | [Engineering](ENGINEERING_REQUIREMENTS.md), sem arquitetura definitiva ou implementação. |
| Stage 01 não iniciado | Atendido | Avaliação de alternativas recomendada após aprovação humana. |

## 2. Checklist complementar e histórico da limitação

- [x] Stage 00: ler prompt, inventariar workspace e consulta pública da referência, releases, skill, referências oficiais e advisories.
- [x] Stage 00.A: localizar a cópia local sob docs/references, registrar SHA indicado pelo ZIP e hashes de todos arquivos.
- [ ] Verificar checksum do ZIP e autenticidade independente da revisão upstream. ZIP indisponível; limitação de proveniência documentada, sem impedir avaliação comparativa.
- [x] Revisar subárvores, template, exceções, assets, tradução, metadados e manifests, completar referências físicas.
- [x] Identificar código-base JWT 4.0.0, divergência do package.xml 3.0.0, avaliar advisories e lock vazio.
- [x] Revalidar SEC-01 a SEC-13, identificar SEC-14 a SEC-16, contabilizar mudanças, priorizar mitigação e regressão.
- [ ] Cópia local revisada e versionada da skill completa. Não encontrada; metodologia e snapshot público documentados.
- [x] PHP lint de todos os 12 PHP, análise estática manual/textual e ensaios CLI isolados do código original com funções simuladas.
- [ ] PHPCS/WPCS/VIPCS, PHPStan/Psalm: ferramentas indisponíveis, sem autorização para instalar. Executar em etapas futuras de avaliação/implementação conforme aplicável.
- [x] Composer validate/audit --locked tentados sem instalação; resultados não aprovados por lock e ausência de pacotes. Triagem por versão-base e GHSA/CVE documentada.
- [ ] Testes de integração WordPress/VIP e IdP de laboratório futuros; Stage 00.A expressamente não inicia WordPress.
- [x] Documentar governança e todos os mecanismos alternativos, incluindo responsabilidades, SLO, revogação e reconciliação.
- [x] Atualizar entregáveis originais e criar [STAGE_00A_VALIDATION_REPORT.md](STAGE_00A_VALIDATION_REPORT.md).
- [x] Preservar o upstream, abster-se de deploy, alteração de código, uso de segredos reais e testes contra ambientes XP.
- [ ] Aceite humano para prosseguir ao Stage 01.

## 3. Evidências de ferramentas

O registro de execução completa, comandos, versões e resultados está no [relatório Stage 00.A](STAGE_00A_VALIDATION_REPORT.md#3-ferramentas-e-comandos). Resumo:

| Etapa | Ferramentas e resultados |
|---|---|
| Stage 00 | Git remoto falhou por DNS, inventário parcial via web; PHP 8.5.4/OpenSSL 3.5.5, Composer 2.11.3, Git 2.53.0, Python 3.14.4 e ripgrep 16.0.0 identificados. Teste isolado de retorno OpenSSL com RSA, inválidas retornaram 0; truthy(-1) demonstrado. PHPCS/scanners/Composer Audit não executados por ausência de fonte. |
| Stage 00.A | Git workspace acessível, PHP lint 12/12, rg/análise manual, Python inventário/.mo, comparação por web com tag JWT 4.0.0 e consulta GHSA/Packagist. composer validate exit 2 (lock inconsistente) e audit --locked exit 1 (nenhum pacote para auditar). |
| Stage 00.A | Testes CLI reproduziram aceite de claims e assinaturas indevidas sob condições sintéticas, matching por UPN, ausência de revogação de role, state/nonce, atualização metadata, token/log, erro de login, migração e aviso administrativo. Sem ambiente WordPress. |
| Integridade | SHA-256 de todos os 26 arquivos antes e depois, sha256sum -c 26/26 OK e cmp dos manifestos exit 0. |

A análise OWASP não comprova conformidade integral ASVS. A baseline com SHA informado não prova autenticidade independente do ZIP.

## 4. Bloqueadores e pendências

| Item | Impacto e encaminhamento |
|---|---|
| Aprovação humana | Bloqueador real para iniciar Stage 01. A recomendação técnica é prosseguir após aceite. |
| ZIP original e histórico Git upstream | Pendência de proveniência complementar quando o ZIP estiver disponível. Cópia local inventariada e identificada permite análise comparativa. |
| Fork XP e configuração real | Pendência importante para confirmar aplicabilidade dos findings, incidentes e remediação do legado; não bloqueia avaliar novas soluções e alternativas. |
| Ferramentas especializadas e laboratório WP/VIP | Pendências futuras para validação, adoção/migração/implantação. Lint e testes CLI cumpridos no escopo autorizado desta etapa. |
| Requisitos IAM/Cybersecurity/VIP | Decisões e validações de licenças, tenant, mecanismos de autorização e revogação, SLO, suporte e custo serão tratadas na avaliação 01. |

Os condicionantes do aceite inicial sobre inventário e código local foram resolvidos para a cópia fornecida. Recomenda-se o aceite de Stage 00/00.A e a autorização humana para Stage 01 como avaliação comparativa, sem seleção prévia de protocolo ou arquitetura.
