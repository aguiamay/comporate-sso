# Stage 01 — Comparação de protocolos

**Data:** 22/12/2026. Recomendação condicional para desenvolvimento genérico com alvo VIP. Somente análise documental.

## 1. Decisões independentes

Autenticação comprova identidade. Autorização determina o acesso a um projeto. Lifecycle mantém a decisão atualizada, incluindo sessões emitidas pelo próprio WordPress. Nenhum dos protocolos em comparação substitui, por si só, a política ou a revogação local.

| Critério | SAML 2.0 | OpenID Connect |
|---|---|---|
| Uso | Federação de identidade via assertions XML | Camada de identidade sobre OAuth 2.0, ID token |
| Identidade Entra | Claims mapeadas, usar tenant + object identifier | Claims validadas, tenant + oid para vínculo Entra; issuer + sub para IdP genérico |
| VIP | **Suporte documentado** para login WordPress | Documentação não descreve suporte oficial a OIDC para login WordPress; OIDC já funciona no ambiente VIP relatado. Distinguir suporte formal de capacidade técnica; validar nova solução, não veda protocolo |
| Integração | SP, IdP, metadata/certificados, audience, ACS | Client confidential, endpoints/discovery, redirect URI, chaves/metadata; code flow e PKCE |
| Validação | Assinatura e perfil, confiança no IdP, destinatário/audience, validade, correlação e replay, parser XML seguro | Assinatura, algoritmo/chave, issuer, audience, claims obrigatórias e tempos, state, nonce, PKCE conforme perfil |
| Continuidade com legado | Mudança de protocolo e configuração de federação; planejar migração | Mesma família de protocolo utilizada atualmente; não significa reaproveitar código, tokens ou app registration sem revisão |
| Rotação | Rotação certificados IdP/SP, metadata e validação offline/online conforme projeto | Rollover JWKS, cache e tolerância a falhas; validação de metadados e origem |
| MFA/Conditional Access | Política do IdP; verificar requisitos e comportamento por aplicação | Política do IdP; verificar requisitos e comportamento por aplicação |
| Logout | SLO quando disponível e interoperável; não usar como única revogação | Logout do IdP/cliente quando disponível; refresh/token não substitui política local |
| Graph | Necessita integração autorizada separada | Integração de Graph possível, mas não tratar ID token como autorização Graph; separar escopos |
| Ecossistema PHP | onelogin/php-saml, SimpleSAMLphp (triagem) | facile-it/php-openid-client, jumbojett (triagem) |
| Riscos/manutenção | Complexidade XML/certificados, interoperabilidade, lib e metadata | Complexidade transação, tokens, chaves, escopos, bibliotecas e refresh |
| Adequação | Alternativa se requisitos concretos, biblioteca ou operação forem superiores | Favorecido pela continuidade com OIDC existente, Entra, perfil moderno e integração modular no projeto |

Fontes: [OIDC Entra](https://learn.microsoft.com/en-us/entra/identity-platform/v2-protocols-oidc), [Authorization Code Entra](https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow), [SAML Entra](https://learn.microsoft.com/en-us/entra/identity-platform/saml-protocol-reference), [SSO VIP](https://docs.wpvip.com/security-controls/wordpress/sso/), [OIDC Core 1.0](https://openid.net/specs/openid-connect-core-1_0.html), [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html), [SAML claims Microsoft](https://learn.microsoft.com/en-us/entra/identity-platform/reference-saml-tokens), [ID token claims Microsoft](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference), [revogação de acesso](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access). Consultadas em 22/12/2026. As referências de protocolo fundamentam critérios, não conformidade de um produto.

## 2. Recomendação condicional

**OIDC-first, revisão 1.** A preferência anterior por SAML superponderou o suporte documentado pela VIP. O responsável confirmou que já usa OIDC em produção na VIP e que o ticket fornecido não exige SAML. A documentação oficial explicita SAML como suporte de login WordPress; Jetpack SSO também é mencionado, separadamente. O ticket recomenda avaliar plugins e atender contas locais, exceção de suporte e Jetpack/XML-RPC quando proteção global. Nenhuma dessas evidências prova homologação da nova solução ou restrição técnica que imponha SAML. Não confundir suporte formal, capacidade técnica e segurança.

Escolher OIDC para o primeiro adaptador de laboratório pela continuidade de integração, ecossistema OAuth/OIDC moderno, formato e familiaridade do projeto, e possibilidade de integração modular. Complexidade relativa é julgamento de engenharia, não medida de risco. A Microsoft documenta ambos; RFC 9700 orienta o perfil OAuth seguro. Implementar o perfil de cliente confidencial de servidor com Authorization Code Flow + PKCE S256, state e nonce, redirect URIs previamente cadastradas, validação completa de tokens e escopos mínimos delegados a bibliotecas consolidadas. Não armazenar refresh/access tokens se o produto não precisa deles; a fonte de governança opera separadamente com permissões próprias aprovadas. Não implementar criptografia, OIDC ou validação JWT manualmente. SAML continua alternativa se biblioteca, segurança, runtime ou operação demonstrar vantagem.

Política e lifecycle independem de formato de token: receber identidade validada por contrato mínimo. Não criar segunda implementação, framework genérico ou suporte multi-IdP/multitenant sem requisito. Ambas as opções exigem revisão de segurança equivalente; a escolha não implica garantia de superioridade de segurança.

### 3. Controles não negociáveis e validações futuras

- Configuração single-tenant por instalação/projeto, rejeição de identidades externas não autorizadas; tenant, identificador imutável e assignment explícito.
- Biblioteca consolidada e configurada de forma segura; não implementar verificação criptográfica, parser de segurança ou protocolo manualmente. Revisar certificados, endpoint, chave, relações de confiança e atualização.
- Validar as claims/assertions e a transação integralmente antes de criar ou associar WP_User. Escolha do protocolo não autoriza matching por e-mail ou domínio.
- Controlar sessões localmente, com política de autorização atualizada e tratamento específico de canais alternativos. MFA/Conditional Access do IdP não torna seguro um login alternativo mal governado.
- Operação com falhas fechadas nos recursos corporativos, exceções de suporte e serviço segregadas, auditoria sem segredos ou PII desnecessária.
- POC com IdP sintético e contas fictícias: login autorizado, não autorizado, identidade imutável, migração/relogin, expiração, interrupção de autorização, rotação, indisponibilidade, compatibilidade WP e regressão. Sem exploração ou código de ataque nesta etapa.

### 4. Perguntas de adoção (não bloqueiam laboratório conceitual)

VIP: registrar eventual limitação de suporte formal OIDC e quais runtime/limites e exceções de suporte se aplicam. Sem evidência de exigência contratual de SAML no chamado, não tornar essa consulta pré-condição para desenvolvimento. Testar a nova solução antes da implantação. IAM: choice de tenant, assignment, app roles e Conditional Access; claims definitivas e rotação; configuração suportada para desenvolvimento. AppSec: SLO, escopo das sessões e canal emergencial. Confirmar antes da adoção de um projeto real, não como pré-condição para criar o plugin genérico.
