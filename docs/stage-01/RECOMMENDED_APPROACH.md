# Stage 01 — ADR-001 (proposta) e recomendação

**Data:** 22/12/2026. **Status: proposta para aceite humano; condicionada à validação.** Não é arquitetura definitiva, autorização de risco ou homologação. Projeto pessoal, genérico, usando laboratório próprio e identidades sintéticas. XP é caso de adoção corporativa.

## 1. Decisão proposta

1. **Estratégia C como hipótese principal:** desenvolvimento de plugin de integração/governança próprio, com OIDC delegado a biblioteca mantida, sem reimplementar protocolo. Reaproveitar especificações, experiência de operação e regressões do legado; não copiar o núcleo legado sem justificativa e revisão.
2. **Protocolo OIDC-first (revisão 1):** o responsável informou que OIDC funciona há anos no ambiente VIP e que o ticket não prescreve protocolo. OIDC moderno (Authorization Code Flow, PKCE S256, cliente confidencial no servidor) favorece a continuidade de integração Entra e menor complexidade relativa para este projeto. Não alegar superioridade de segurança intrínseca. SAML permanece alternativa se biblioteca, requisitos de segurança ou POC demonstrarem vantagem decisiva.
3. **WPO365 no modo OIDC como alternativa concorrente B1:** obter evidência de features/licença, integração VIP, identidade e revogação total antes de comprometer tempo de implementação. miniOrange SAML como segunda alternativa de aquisição; OIDC Generic como candidato de autenticação OIDC acompanhado de camada de lifecycle.
4. **Governança D1→D2:** projeção local durável por projeto, autoridade externa, app assignment/App Roles quando habilitados, reconciliador e revogação de acessos/sessões. POC inicial em lab sem serviço central novo; canal autoritativo rápido para múltiplos projetos é requisito a comprovar antes de adoção. Serviço central novo somente mediante evidência de necessidade.
5. **Biblioteca candidata, não selecionada:** avaliar facile-it/php-openid-client e jumbojett/openid-connect-php na POC, fixando versão estável e suas dependências em PHP/WP suportados. Verificar implementação de OIDC completo, PKCE S256, validação de tokens, maturidade, HTTP e cache, licenças e advisories. Se houver bloqueador, avaliar outra biblioteca mantida ou reabrir decisão SAML (onelogin/php-saml como candidata); não implementar protocolo próprio.

## 2. Razões e trade-offs

- A baseline tem 16 achados documentados e acoplamento entre auth, provisioning e roles. A modernização poderia reaproveitar código, mas o subsistema de governança ainda precisaria ser concebido. O fork XP indisponível limita comparação real. Não foi estimada percentagem de código nem afirmada inviabilidade.
- C permite modelar identidade, autorização por site, estado de lifecycle, sessão e precedência sem herdar acoplamento. O preço é responsabilidade integral por integração, manutenção, revisão, migração e operação.
- B1 é competitiva: fornecedor documenta SAML/OIDC, SCIM e Graph, roles e offboarding; é possível que satisfazer gates com extensão pequena seja mais econômico. Ainda não comprovou por documentação revogar todas as sessões/canais no prazo ou manter bloqueio dominante contra eventos atrasados.
- SAML tem suporte documentado na VIP, mas OIDC já funciona no ambiente relatado e o ticket não determina protocolo. A diferença de suporte é risco operacional registrado, não veto. B1/B2 e C ainda precisam comprovar runtime e requisitos de implantação; nenhuma alternativa nova é homologada.
- A política de autorização do domínio deve ser independente do mecanismo usado para autenticar. Não desenvolver dois protocolos em paralelo nem exigir serviço central só por ambição arquitetural.

## 3. Arquitetura conceitual (detalhamento no Stage 02)

IdP → biblioteca de autenticação → adaptador identidade normalizada → serviço de política (grant, elegibilidade, vínculo, escopo) → adaptador WordPress para usuários e sessões.

Fonte de governança (fixture/IAM/Graph) → adaptador de eventos/reconciliação → projeção durável de autorização e bloqueios → política local (toda requisição protegida) + invalidar sessões/atualizar roles. Auditoria com correlation ID, versão da política, decisão, origem e resultado sem dados/segredos desnecessários.

Separação de responsabilidades: classes coesas, DI explícita, PSR-4/Composer, interfaces apenas onde isolam dependência externa, tipos e contratos. Unit tests para decisão determinística sem WP; integração com WP real para roles/cookies/REST/multisite; contratos IdP/Graph/SCIM com fixtures; cobertura de regressão SEC-01..16 e GOV-T01..09 (mapeamento exato nos docs do Stage 00). CI com PHP lint, PHPStan, PHPCS/WPCS/VIPCS, UNIT/INTEGRATION, SCA, SBOM, revisão independente e teste de rollout/rollback. A skill OWASP e ASVS L2 + L3 selecionados são referências de qualidade; não certificação.

## 4. Contraponto forte à própria recomendação

A XP quer governança, não necessariamente ser mantenedora de um produto de SSO. Um fornecedor já dispõe de código, atualizações e funcionalidades de lifecycle. Se B1 demonstrar vinculação imutável, governança de sessões abrangente, integração com fonte central de revogação, disponibilidade do código licenciável e operação VIP, a construção de C duplicaria esforço e assumiria risco de manutenção. A decisão quantitativa é sensível a custo, governança e testabilidade; [matriz](DECISION_MATRIX.md) mostra cenário em que B1 supera C. O contraponto à escolha OIDC é a vantagem de suporte documentado do SAML e maturidade de bibliotecas específicas; se biblioteca OIDC não passar nos controles ou houver restrição operacional comprovada, reabrir a escolha. Não confundir JSON/JWT com segurança automática. Bias do Stage 00: auditoria do legado pode levar a rejeitar todos produtos de terceiro por associação; não é justificável. Exigir mesma régua de evidências para software próprio e terceiro.

## 5. Riscos e decisões abertas

| Risco | Consequência | Próxima ação |
|---|---|---|
| Biblioteca não atende runtime/VIP | Integração inviável ou carga adicional | POC em runtime de referência, auditoria da edição fixada |
| SCIM/cron atrasados | Demora de revogação | Provar D1/D2, TTL, reconciliação e confirmação; não prometer prazo |
| Acesso IAM/Graph insuficiente | Fonte de autorização incompleta | Contratos sintéticos primeiro; após adoção aprovar endpoints/escopos e licenças |
| Associação de conta antiga | Herança de privilégio e autoria indevida | Migração supervisionada, conflito/órfão e recontratação com revisão |
| Terceiro opaque/cloud/license | Dados e lock-in | RFI, SBOM, direito de audit, egress, terminação da licença, suporte |
| Coexistência de logins | Bypass corporativo ou bloqueio de clientes | Mapear origens de identidade, suporte e canais alternativos |
| Operação sem proprietário | Patches atrasados, SLO sem dono | Estimar TCO e responsabilidades antes da implantação |
| Rollback de plugin sem enforce | Reativação de bloqueados | Estado durável, rollback testado, procedimento de contenção externo à versão |
| Excesso de complexidade | Atraso e custo contínuo | Só criar serviço central ou múltiplos protocolos após evidência |
| Escopo e propriedade da publicação | Dependências e artefato sem governança de licença | Confirmar licença própria e dependências; manter dados de organização fora do laboratório |

## 6. Próximas decisões

**Autorizar Stage 02 apenas como desenho conceitual e threat modeling condicional.** Selecionar caminhos a validar, definir contratos e ameaças, matriz de requisitos, plano de POC B1 vs C, critérios de aceite e limites. Não iniciar implementação de produção. Primeiro teste em WordPress isolado ocorre Stage 03. Para evitar gasto desnecessário, solicitar RFI/demonstração de B1 antes de desenvolver C além da POC. Aprovar arquitetura definitiva após evidências da POC e validações pertinentes ao ambiente de adoção. Se não houver edição premium disponível, registrar lacuna e prosseguir com hipótese C, sem declarar B1 reprovada tecnicamente.

A escolha de C e de OIDC, os pesos e horizonte de três anos são propostas; aprovação cabe ao responsável. O laboratório pessoal não depende de decisões internas da XP, mas integração/implantação futura não pode presumir autorização, configuração ou homologação de sistemas corporativos.
