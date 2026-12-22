# Stage 01 — Avaliação de alternativas

**Data de referência:** 22/12/2026. **Status:** avaliação documental preliminar concluída; decisão condicionada à POC e a questões abertas, não homologação. Este é um projeto de desenvolvimento pessoal de plugin genérico de SSO corporativo; XP é cenário de adoção, não dependência técnica. Nenhuma informação sigilosa, credencial, sistema real, teste de exploração ou implementação foi utilizada. O inventário dos Stages 00/00.A é a baseline; os findings são requisitos defensivos, não comprovação de vulnerabilidades em produção. Não há checkout dos produtos candidatos nesta etapa. Evidências web descrevem o que apareceu nas respectivas páginas, podem ter versões indexadas divergentes e devem ser verificadas ao fixar a distribuição para POC.

## 1. Resumo executivo

A recomendação preliminar é construir uma camada corporativa própria, modular, delegando por inteiro o protocolo a uma biblioteca mantida, começando por OIDC moderno, dada a experiência operacional relatada no ambiente VIP, continuidade de integração Entra e adequação arquitetural. A alternativa de aquisição mais competitiva é WPO365 com SSO + governança, prioritariamente em modo OIDC. A documentação oficial VIP cobre SAML; o ticket não impõe esse protocolo. Compatibilidade e limites de suporte devem ser registrados como riscos operacionais, não veto prévio ao OIDC. Nenhum dos dois protocolos é inerentemente mais seguro. A solução miniOrange SAML + SCIM é candidata de reserva. OpenID Connect Generic é candidato a autenticação OIDC, não produto completo de governança. A manutenção do fork antigo não é recomendada como primeira opção; o valor principal do legado é o conhecimento de requisitos, não necessariamente seu código.

Os bloqueadores são os mesmos para todos: vínculo imutável; acesso explícito por projeto; retirada de privilégios e revogação de sessões; continuidade da autoria; segregação dos fluxos; suporte à VIP e controle de atualização. Não há candidato homologado e não se pode pressupor que nenhum plugin pronto revoga sessões existentes em todos os canais só porque promete desprovisionamento. Decisão final depende de testes e informações de adoção.

## 2. Alternativa A — modernizar aad-sso-wordpress existente

Base pública 0.7.2, ZIP com commit indicado 741dde044584c3386ab1745a496491514ff40d60, correspondência exata dos 26 arquivos com a baseline do Stage 00.A conferida a partir do ZIP do responsável. Não autentica a origem no GitHub. O fork de produção é desconhecido. O readme aponta stable tag 0.7.0 e WP testado até 5.2.3; a biblioteca JWT incorporada possui base 4.0.0 e metadados divergentes. Fonte: docs do Stage 00/00.A e [repositório](https://github.com/psignoret/aad-sso-wordpress).

| Área | Reaproveitamento e esforço provável |
|---|---|
| Experiência de login e hooks | Inventário útil, reavaliar contratos; não assumir dependência de hooks do legado |
| Autenticação, transação e cache | Substituir implementação por biblioteca mantida e integração WP; teste regressivo dos fluxos |
| Provisionamento e associação | Redesenhar modelo de identidade, migração, escopo e precedência |
| Revogação | Novo subsistema de lifecycle, estado durável, sessão e reconciliação |
| Configuração e logs | Revisar segredos, URLs, logs e operações administrativas |
| Arquitetura e qualidade | Separar política/infraestrutura, DI, PSR-4, testes, CI, dependências versionadas |
| VIP | Avaliar de novo, sem presumir que ajustes históricos continuam válidos |

**Proporção de reescrita:** qualitativamente grande parte das responsabilidades centrais, sem percentual de LOC, pois não existe desenho detalhado ou diff representativo. Inventariar por módulo, não contar linhas como proxy de prazo. Licença MIT da baseline e BSD-3-Clause do JWT segundo Stage 00.A; verificar obrigações em eventual redistribuição. A correção de 16 achados é necessária se houver reutilização, mas não suficiente para lifecycle. Não há prova de inviabilidade técnica; a alternativa fica preterida por custo de carregar um acoplamento que já teria de ser substituído. Reconsiderar se surgir componente isolado, atual e comprovadamente útil.

## 3. Alternativa B — soluções existentes

Evidência **D** = documentação pública, **C** = changelog ou repositório público, **P** = afirmação de produto/comercial, **?** = não comprovado. Nenhum produto foi instalado, não foram acessadas versões premium nem confirmada compatibilidade VIP. Versão e changelog observados não equivalem a audit independente ou ausência de CVEs. Pesquisar advisories por pacote/versão e componentes do binário final antes da POC.

| Candidato | Evidência de manutenção e requisitos | Capacidade declarada | Limites e decisão |
|---|---|---|---|
| WPO365 LOGIN + INTEGRATE (ou add-ons equivalentes) | Listing WordPress.org observou 46.0, PHP ≥7.4, WP ≥5.0, release recente; changelog reporta correções de SAML, OIDC e dependências (C) | SAML e OIDC; usuários locais; grupos, App Roles e roles WP, sync Graph e SCIM; desativação preservando conta possível (D/P) | SCIM de usuários, sem endpoint /groups documentado; precisa confirmar matching imutável, bloqueio dominante, invalidação de sessões e canais, segredo, SLO, licenças, VIP e acesso suporte. **Melhor alternativa B a validar primeiro** |
| miniOrange SAML SP + plano com SCIM | Listing pública observou 6.4.1, PHP ≥5.6, WP ≥3.7; changelog registra correções de segurança (C) | SAML Entra, developer hooks e auditoria em planos; SCIM no all-inclusive segundo site comercial (D/P) | Changelog informa identificação por username/email em recurso da distribuição pública; não assumir vínculo imutável. SCIM documentado apenas usuários; revogação de sessão, papéis, telemetria, código premium e licença não verificados. **Reserva SAML**, sujeita a demo e auditoria |
| OpenID Connect Generic Client, oidc-wp | Listing WordPress.org observou 3.12.1, PHP ≥8.2, WP ≥6.7; GitHub readme mostra correções de segurança e account linking (C); outras páginas tinham 3.11.x, não fixar versão por cache | OIDC code flow e criação/login de conta local; hooks e código público GPLv2+ (D/C) | Não encontrei evidência suficiente de lifecycle central, SCIM completo ou revogação multiprojeto independente de refresh. Requer camada adicional; OIDC na VIP relatado como funcional no ambiente atual; testar a nova solução em runtime equivalente, registrar limites de suporte documentado. **Candidato para componente de autenticação OIDC**, não compra pronta |
| Solução externa de IdP/broker + plugin | Não selecionada nesta revisão | Poderia abstrair protocolos | Adiciona dependência e custódia de identidade; custo e compatibilidade desconhecidos. Somente reconsiderar se IAM já fornecer plataforma adequada |

### Evidências e limites da triagem

- [WPO365 no diretório WP](https://wordpress.org/plugins/wpo365-login/) — manutenção, requisitos, recursos, changelog. [SCIM](https://docs.wpo365.com/article/59-wordpress-user-provisioning-with-azure-ad-scim) — desativação remove roles e bloqueia autenticação por credenciais locais segundo fabricante; não comprova interrupção de todas as sessões e canais. [Funcionalidades SCIM](https://www.wpo365.com/feature/connect-wordpress-to-entra-id-application-user-provisioning-scim/) — diferença entre add-on e criação gratuita, /groups ausente. [Username preference](https://docs.wpo365.com/article/187-username-preference) — UPN/e-mail usado como nome de usuário em configurações padrão; não prova mecanismo de associação. [Planos](https://www.wpo365.com/plugins-and-pricing/) — tabela comercial. O changelog relata backports da biblioteca SAML: pedir SBOM exato, versão, procedência, advisories e política de patches da edição adquirida.
- [miniOrange no diretório WP](https://wordpress.org/plugins/miniorange-saml-20-single-sign-on/) — manutenção e changelog da edição pública, não da premium; [SAML SP e planos](https://plugins.miniorange.com/wordpress-single-sign-on-sso) — extensão, auditoria e SCIM; [integração Entra/SCIM](https://plugins.miniorange.com/microsoft365-wordpress-integration-docs) — usuários, não grupos. Pedir edição exata, política de updates, processamento externo, comportamento no fim da licença e SBOM. Não assumir que uma licença paga fornece aprovação de AppSec.
- [OIDC Generic WP](https://wordpress.org/plugins/daggerhart-openid-connect-generic/) e [GitHub](https://github.com/oidc-wp/openid-connect-generic), [changelog](https://github.com/oidc-wp/openid-connect-generic/blob/develop/readme.txt). GPLv2+ conforme repositório. Refresh de token não substitui autorização de acesso contínua, particularmente revogação de assignment. Revisar código/versão e extensão disponível em POC.
- [WordPress VIP: avaliação de terceiros](https://docs.wpvip.com/plugins/third-party-plugins/) aplica-se mesmo a pacote comercial. Para os candidatos, **licenças exatas da edição, avisos de segurança independentes, política formal de segurança, endpoints de telemetria, dados e licença offline, mecanismos de suporte, compatibilidade de namespaces, deploy/versionamento e code review premium permanecem pendentes.** Não há relatório de SAST ou inventário dos binários.

### Perguntas obrigatórias para fornecedores (RFI)

1. É possível vincular exclusivamente tenant + identificador imutável do usuário, com migração supervisionada de WP_User existente sem autenticação por associação automática de e-mail?
2. Desativação mantém IDs/autoria? Como recontratação, remoção de grupo/App Role e papel manual são tratados?
3. Remove sessões WP já abertas em todos os navegadores, REST, credenciais alternativas, multisite e projetos? Como comprovar prazo máximo e confirmação por destino? O bloqueio prevalece sobre provisionamento tardio?
4. Há API/evento autenticado para revogação emergencial, auditoria, replay/idempotência e reconciliação? O que ocorre com Graph indisponível?
5. Que permissões Graph/SCIM, segredos, egress, armazenamento, retenção e dados a terceiros são necessários?
6. Podemos inspecionar a edição licenciada, SBOM, advisories, testes, extensão por hooks, documentação de segurança e prazo de correções? Há integração VIP comprovada sem middleware e com exceção de suporte?
7. Preço, suporte para N sites/ambientes, staging, desligamento da licença, contrato e política de updates/release?

## 4. Alternativa C — plugin corporativo próprio

Construir apenas a integração WP, política de acesso, ciclo de vida, adaptadores e operação. Ter protocolos implementados por bibliotecas mantidas. **Não construir um IdP, um servidor OAuth, uma implementação XML signature/JWT ou um mecanismo próprio de criptografia.**

| Biblioteca a avaliar | Evidência pública observada | Decisão de triagem |
|---|---|---|
| onelogin/php-saml | Packagist observou 4.6.0 (2026-11-23), PHP ≥8.0, MIT, xmlseclibs ^4.0, histórico de advisories | Candidata se a opção SAML voltar a ser priorizada. Fixar versão estável após validar advisories, licença, arquitetura de HTTP/cache e compatibilidade do runtime |
| simplesamlphp/simplesamlphp | Packagist observou 2.5.6, PHP ^8.3, aplicação SP/IdP completa, dependências/extensões amplas | Não primeira opção em VIP: risco de integração, middleware e superfícies desnecessárias. A biblioteca saml2 tem versões candidatas distintas; não escolher release candidate só por ser recente |
| facile-it/php-openid-client | Packagist observou 1.1.1 (2026-12-02), PHP ^8.2, PSR HTTP; snapshot anterior 1.0.0 | Primeira candidata OIDC para avaliação, não escolhida: interface PSR favorece integração modular; maturidade, licença, suporte a PKCE S256, validação de claims/JWKS e fluxo completo precisam avaliação |
| jumbojett/openid-connect-php | Packagist observou 1.0.2 (2024-09-13), Apache-2.0, dependência cURL/phpseclib | Reserva OIDC, verificar manutenção efetiva e compatibilidade HTTP/VIP |
| JWT genérico ou OAuth client genérico | Não substitui cliente de autenticação completo | Não utilizar isoladamente como solução de protocolo |

Fontes: [php-saml](https://packagist.org/packages/onelogin/php-saml), [SimpleSAMLphp](https://packagist.org/packages/simplesamlphp/simplesamlphp), [saml2](https://packagist.org/packages/simplesamlphp/saml2), [facile-it](https://packagist.org/packages/facile-it/php-openid-client), [jumbojett](https://packagist.org/packages/jumbojett/openid-connect-php). A lista não é auditoria de bibliotecas nem escolha definitiva. A versão mais recente não é automaticamente a mais segura; verificar advisories da versão e transitivas antes de fixá-la.

Arquitetura conceitual: política pura (tenant, assignment, vínculo, decisão e lifecycle), adaptadores de IdP, WordPress (users/roles/sessions/hooks), fonte de autorização, job/evento, configuração, observabilidade. Instância composta explicitamente, DI nos limites reais, testes puros sem WP e integração WP real em laboratório. Sem abstração prematura para ambos os protocolos. Reutilizar APIs WP e componentes mantidos. Distribuição versionada, pacote reproduzível, isolamento de dependências entre plugins quando necessário e SBOM.

As responsabilidades assumidas são substanciais: dono do produto, revisão e patches, plantão, testes, migração, SLO, atualização e compatibilidade. Licença própria e direito de redistribuição a definir antes da publicação. Não pressupor que desenvolvimento com IA reduz custo de manutenção ou substitui revisão técnica.

## 5. Custo e sustentabilidade (3 anos)

Não temos N projetos, esforço humano, preços negociados, licenças IAM ou SLA. Portanto valores não são orçamento. Fórmula comparável: TCO = custo inicial de análise/POC + migração + 3 × (manutenção + operação + auditorias + licenças recorrentes) + infraestrutura incremental. Usar mesma moeda e condições, separar o que já existe em IAM.

| Estratégia | Implantação | Recorrência | Incertezas |
|---|---|---|---|
| A | Alta: reescrita de núcleo e regimes legados | Alta: correções próprias + evolução | Código produção indisponível; manutenção upstream não assegurada |
| B | Baixa a média para login; média/alta para camada complementar | Licença, fornecedor, extensão e review de updates | Quantidade sites, ambientes não-prod, SLA, preço e complementos |
| C | Maior esforço de domínio e integração inicial | Equipe dona do produto, atualização das libs e testes | Capacidade de manutenção, SLO, dependências |

Preço observado como **referência pública**, não cotação: [WPO365 INTEGRATE](https://www.wpo365.com/plugins-and-pricing/) CHF 309/ano no quadro consultado; [miniOrange SAML](https://plugins.miniorange.com/wordpress-single-sign-on-sso) all-inclusive US$ 649 de tabela e US$ 487 promocional/ano no snapshot; [licenciamento](https://plugins.miniorange.com/wordpress-pricing) por instância no quadro. Exemplo estritamente hipotético se 1 licença anual de mesmo valor por site, sem reajuste nem desconto: WPO365 3 × CHF 309 = CHF 927/site; miniOrange 3 × US$ 649 = US$ 1.947/instância. Não comparar moedas brutas; preços específicos de SCIM, multi-sites, ambientes e recursos devem ser cotados. A opção própria não tem licença comercial de plugin presumida, mas custo de equipe e auditoria; não chamá-la de gratuita.

## 6. Checklist POC e adoção

Entrevistas/rastreabilidade com gates em [matriz](DECISION_MATRIX.md); protocolo em [comparação](PROTOCOL_COMPARISON.md); governança em [opções](GOVERNANCE_ARCHITECTURE_OPTIONS.md). A alternativa B pode vencer se demonstrar requisitos mandatórios com menos desenvolvimento e custo sustentável. A alternativa A só volta caso haja benefício de reaproveitamento demonstrado. A recomendação C é hipótese, não aprovação de produção.
