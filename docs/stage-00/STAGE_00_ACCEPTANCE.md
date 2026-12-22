# Stage 00 — Checklist de aceite

**Data:** 21/12/2026. **Situação:** entregáveis documentais elaborados; aceite integral pendente. Os achados da versão pública upstream não constituem confirmação de vulnerabilidades na versão XP de produção, que não foi disponibilizada.

## 1. Verificação dos critérios do prompt

| Critério | Estado | Evidência e pendência |
|---|---|---|
| Código upstream inventariado | Parcial | Raiz, classes e biblioteca consultadas via web. Sem checkout, SHA, subárvores completas, hash ou diff; [inventário](LEGACY_FUNCTIONAL_INVENTORY.md). |
| Fluxos de autenticação mapeados | Atendido na referência acessível | Sequência, hooks, persistência, admin, sessão e caminhos alternativos. Revisão completa de templates e outros mecanismos requer checkout/configuração. |
| Auditoria OWASP documentada | Atendido na referência acessível | [Auditoria](SECURITY_AUDIT.md) com 13 findings detalhados e triagem de hipóteses; baseline L2 e L3 seletivo. |
| Dependências identificadas | Parcial | [Inventário](DEPENDENCY_INVENTORY.md) com manifest JWT, versões declaradas e advisories; versão exata do fork embutido, dependências completas e SBOM pendentes. |
| Riscos críticos classificados com evidências | Atendido no escopo acessível | 4 altas, 8 médias, 1 baixa; potencial de comprometimento crítico condicionado em SEC-05/06, não demonstrado. A ausência de crítica confirmada não exime a triagem. |
| Governança definida | Atendido como proposta | [Requisitos](IDENTITY_GOVERNANCE_REQUIREMENTS.md) com ciclo de vida, RACI, alternativas, medidas e critérios. Decisões humanas pendentes. |
| Revogação de sessões analisada | Atendido | Sessões WP e Entra independentes, alternativas, TTL/SLO, canais, concorrência e emergency block. |
| Exigências VIP documentadas | Atendido | [Avaliação VIP](WORDPRESS_VIP_ASSESSMENT.md), suporte, APIs, cache, cron, secrets, multisite, Jetpack. |
| Limitação de produção explícita | Atendido | Todos os relatórios registram ausência do fork XP e diferença entre referência pública e vulnerabilidade confirmada em produção. |
| Questões para IAM/Cybersecurity/VIP | Atendido | [Questões abertas](OPEN_QUESTIONS.md), 20 questões e responsáveis sugeridos. |
| Nenhuma alteração de código-fonte | Atendido no workspace | Workspace inicialmente sem código. Somente arquivos Markdown em docs criados. Não houve alteração de upstream ou código XP. |
| Requisitos de engenharia | Atendido | [Engineering](ENGINEERING_REQUIREMENTS.md), sem decisão arquitetural definitiva ou implementação. |
| Stage 01 não iniciado | Atendido | Recomendação para etapa futura condicionada a aceite e aprovação humana. |

## 2. Checklist complementar

- [x] Ler prompt, inventariar workspace, verificar disponibilidade de código, metadados e instruções locais.
- [x] Consultar fontes públicas do upstream, releases, readme, licença, classes centrais, JWT, manifest e uninstall.
- [ ] Registrar SHA exato do snapshot completo e hash de arquivos (checkout não disponível).
- [x] Ler skill OWASP pública e referências PHP, checklist, configuração/supply chain. Consultar fontes oficiais OWASP, OIDC, RFC 9700, Microsoft, PHP, WordPress e VIP.
- [ ] Preservar versão local revisada de toda a skill e referências no mesmo SHA (ausente; snapshot principal bfaf257b2859986a6a84d2b7491e1fab2218cd53 consultado, referências main disponíveis).
- [x] Identificar entradas, fronteiras de confiança, itens suspeitos, condicionantes, mitigação e testes propostos.
- [ ] Inspecionar localmente todas as subárvores, templates, classes de exceção, outros assets e completar referências físicas de JWT/SettingsPage.
- [x] Consultar advisories e histórico acessível, distinguir CVEs do pacote de vulnerabilidade do plugin.
- [ ] Identificar versão e alterações exatas da cópia JWT e dependências transitivas.
- [ ] Executar lint/scan/testes em runtime autorizados, se necessários para esclarecer findings. Requer checkout e laboratório (a auditoria inicial é estática).
- [x] Documentar mecanismos alternativos, revogação, reconciliação e responsabilidades.
- [x] Documentar todos os 10 entregáveis obrigatórios, incluindo PROJECT_STATE e ENGINEERING_REQUIREMENTS.
- [x] Abster-se de deploy, alterações em código, ataques, credenciais reais, scripts externos e envio externo de informação corporativa.

## 3. Registro de ferramentas efetivamente usadas

| Ferramenta e versão | Uso e resultado |
|---|---|
| Shell bash, versões utilitários locais não aferidas | pwd, ls, find, cat, mkdir, sed, comandos de leitura e criação Markdown; inventário do workspace. |
| Git 2.53.0 | git status falhou, diretório .git vazio/montado sem metadados. git ls-remote para os dois repositórios públicos falhou por DNS. Sem checkout, hash ou diff. |
| ripgrep 16.0.0 | rg --files para localizar prompt, código e documentos. |
| PHP CLI 8.5.4, OpenSSL 3.5.5 | php --version e teste isolado de openssl_verify com chave RSA 2048 sintética e assinaturas inválidas; retorno 1 para assinatura correta, 0 para três inválidas, conversão de -1 em true. Nenhum caso gerou -1 no OpenSSL; nada do plugin foi executado. |
| Composer 2.11.3 | composer --version executado. Sem install/update/audit. |
| Python 3.14.4 | python3 --version e verificação documental local; não foi usado para reproduzir exploração do plugin. |
| Ferramenta de consulta web (versão não disponibilizada) | Leitura pública das URLs citadas em cada relatório. Limitações de indexação/caching, erros de acesso a alguns paths, raw parcial, APIs GitHub e NVD sem conteúdo útil. Sem requisições a ambientes XP. |

PHPCS/WPCS/VIPCS, PHPStan, Pest/PHPUnit, Composer Audit e scanners não executados. Ausência de código local e manifest completo impediu análise automatizada e testes integrados. Nenhum resultado dessas ferramentas foi presumido. A análise da skill não equivale a certificação OWASP.

## 4. Bloqueadores e ações necessárias

| Bloqueador | Ação necessária |
|---|---|
| Workspace sem source local; shell sem DNS para GitHub | Disponibilizar cópia do upstream com SHA ou tag e origem. Repetir inventário faltante com linha física e versão de dependências. |
| Versão exata da biblioteca e manutenção do master não confirmadas | Diff em relação às tags oficiais, histórico, hashes e análise de manifest/lock; atualizar triagem de advisory. |
| Código XP e configurações reais indisponíveis | Solicitar cópia/diff saneados e respostas do legado/IAM. Produção fora do escopo de acesso desta etapa. |
| Falta de ambiente local representativo | Montar apenas após obter fonte, com fixtures/identidades/tokens/certificados sintéticos, avaliar PHP/WP alvo. |
| Decisões humanas Stage 01 | Requisitos de IAM, licenças, apoio VIP, modelos de autorização/revogação, SLOs e arquitetura aguardam aprovação. |

O item 12 do prompt exige inventário do upstream e identificação de dependências. O material da web permite diagnóstico substancial, mas não cobre integralmente esses critérios. O aceite completo deve aguardar complementação das pendências do checkout. Nenhuma aprovação de risco foi presumida; a comparação de alternativas do Stage 01 não foi iniciada.
