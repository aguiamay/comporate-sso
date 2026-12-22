# Stage 00 — Auditoria de segurança

**Data de referência:** 21–22/12/2026. **Escopo:** auditoria inicial da referência pública de `psignoret/aad-sso-wordpress`, complementada no Stage 00.A pela revisão da cópia local em [docs/references/aad-sso-wordpress-master](../references/aad-sso-wordpress-master/), versão 0.7.2, identificador de revisão informado pelo ZIP original `741dde044584c3386ab1745a496491514ff40d60`. A autenticidade do ZIP e o histórico Git upstream continuam sem verificação independente. O código customizado em produção na XP não foi disponibilizado. Nenhum achado comprova uma vulnerabilidade na produção XP. [Baseline e hashes](DEPENDENCY_INVENTORY.md).

## 1. Método, referências e classificação

Foram inspecionados os caminhos de entrada, decisões de confiança, chamadas ao IdP, biblioteca JWT, settings administrativos, template, traduções e manifests sobre os 26 arquivos da cópia local. Todas as localizações de código do plugin abaixo usam linhas físicas 1-based e caminhos relativos à baseline. O Stage 00.A revalidou SEC-01 a SEC-13 e acrescentou SEC-14 a SEC-16. [Relatório de validação](STAGE_00A_VALIDATION_REPORT.md).

A [skill OWASP](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/SKILL.md) foi consultada pelo navegador, incluindo o fluxo de revisão e triagem. Também foi acessível o [snapshot do SKILL.md no commit bfaf257b2859986a6a84d2b7491e1fab2218cd53](https://github.com/agamm/claude-code-owasp/blob/bfaf257b2859986a6a84d2b7491e1fab2218cd53/.claude/skills/owasp-security/SKILL.md), de 28/07/2026. As referências complementares foram lidas em main, pois as URLs fixadas no SHA retornaram erro. Consultas de [checklist](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/review-checklist.md), [PHP](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/languages.md) e [configuração e supply chain](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/config-and-supply-chain.md) orientaram a análise. A cópia local previamente revisada não estava disponível. O Stage 00.A procurou a cópia local revisada e não a encontrou. A metodologia consultada anteriormente e o snapshot público do documento principal foram utilizados como referência. A proveniência integral da skill fica pendente.

Baseline proposta: [OWASP ASVS 5.0.0](https://owasp.org/www-project-application-security-verification-standard/) L2, com controles L3 selecionados. As referências numeradas abaixo foram confrontadas com os capítulos oficiais [V7](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x16-V7-Session-Management.md), [V9](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x18-V9-Self-contained-Tokens.md) e [V10](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x19-V10-OAuth-and-OIDC.md). Complementos: [OWASP Top 10:2025](https://owasp.org/Top10/2025/), [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html), [OIDC Core, §3.1.3.7](https://openid.net/specs/openid-connect-core-1_0.html#IDTokenValidation), [Microsoft — claims](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference), [WordPress Security](https://developer.wordpress.org/apis/security/), [CWE](https://cwe.mitre.org/). Não há evidência de conformidade integral ASVS.

Severidade qualitativa considera alcance, pré-requisitos e impacto. Crítica implica caminho plausível demonstrável de comprometimento generalizado ou bypass remoto sem privilégios. Alta implica perda relevante de acesso, identidade ou privilégios com pré-requisitos plausíveis. Média implica pré-condições adicionais ou impacto limitado. Baixa implica lacuna de defesa adicional. Confiança descreve o estado da evidência. Um defeito confirmado por leitura pode ter explorabilidade condicionada. O Stage 00 verificou a semântica de OpenSSL/PHP. O Stage 00.A executou PHP lint e testes CLI isolados dos arquivos originais com chaves sintéticas e funções WordPress simuladas, sem iniciar WordPress ou realizar I/O de rede. Evidências de aceitação em laboratório são diferenciadas de exploração do fluxo completo. Não houve atribuição de CVSS aos achados próprios.

## 2. Quadro de achados

| ID | Achado | Severidade | Confiança |
|---|---|---|---|
| SEC-01 | Contas associadas por identificadores mutáveis | Alta | Confirmado no código analisado |
| SEC-02 | Sessões e privilégios locais persistentes | Alta | Confirmado no código analisado |
| SEC-03 | Caminhos locais alternativos para identidades corporativas | Alta | Dependente de configuração |
| SEC-04 | Autorização de entrada e provisionamento insuficientemente vinculados à política corporativa | Alta | Dependente de configuração |
| SEC-05 | Validação incompleta de ID Token | Média | Confirmado no código analisado |
| SEC-06 | Tratamento incorreto de erro na verificação OpenSSL | Média | Confirmado no código analisado |
| SEC-07 | Proteção de transação OIDC insuficiente | Média | Confirmado no código analisado |
| SEC-08 | Atualização pública do cache de discovery | Média | Confirmado no código analisado |
| SEC-09 | Confiança excessiva em configuração e metadados remotos | Média | Dependente de configuração |
| SEC-10 | Dados de identidade e respostas de API em logs | Média | Confirmado no código analisado |
| SEC-11 | Segredos e tokens persistidos em configurações e sessões | Média | Confirmado no código analisado |
| SEC-12 | Biblioteca JWT incorporada e obsoleta, com proveniência parcial | Média | Confirmado no código analisado |
| SEC-13 | Operações administrativas de reset/migração baseadas em nonce | Baixa | Defense-in-depth |
| SEC-14 | Mensagem de erro do login aceita HTML controlado pelo cliente | Média | Dependente de configuração |
| SEC-15 | Migração prossegue com JSON inválido e pode apagar configuração | Média | Confirmado no código analisado |
| SEC-16 | Avisos de migração acessíveis fora da página de configuração | Baixa | Confirmado no código analisado |

| Severidade / confiança | Confirmado | Provável | Configuração | Runtime | Defense-in-depth | Não aplicável | Total |
|---|---:|---:|---:|---:|---:|---:|---:|
| Crítica | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Alta | 2 | 0 | 2 | 0 | 0 | 0 | 4 |
| Média | 8 | 0 | 2 | 0 | 0 | 0 | 10 |
| Baixa | 1 | 0 | 0 | 0 | 1 | 0 | 2 |
| **Total** | **11** | **0** | **4** | **0** | **1** | **0** | **16** |

Os 13 achados anteriores foram confirmados quanto à evidência de código, com as mesmas condições de explorabilidade. SEC-12 passa de provável a confirmado, com identificação do código-base JWT 4.0.0. As severidades originais foram mantidas. SEC-05 e SEC-06 tiveram aceitação indevida de tokens reproduzida no helper local sob condições sintéticas. A possibilidade de influenciar token/JWKS do Entra real continua sem demonstração. As duas lacunas permanecem prioritárias, considerando o potencial impacto de comprometimento de autenticação.

## 3. Findings

### SEC-01 — Contas associadas por identificadores mutáveis

- **Alta · Confirmado no código analisado.** CWE-287, CWE-863. OWASP A07/A01. ASVS 5.0.0 10.5.2 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:392-417,482-483`, função `get_wp_user_from_aad_user`: seleciona UPN/unique_name (396) e chama `get_user_by` usando campo configurado (405); alias opcional divide a string usando domínio configurado (407-411), sem comprovar pertencimento ao tenant. O oid aparece na consulta Graph (313), sem vínculo persistente com ID local. Teste CLI com get_user_by simulado retornou o mesmo ID 42 para dois objetos distintos com o mesmo UPN sintético. [Código local](../references/aad-sso-wordpress-master/aad-sso-wordpress.php).
- **Entrada/fronteira:** resposta de autenticação do IdP → claims → busca na base WordPress. **Pré-condições:** novo colaborador com UPN reutilizado, mudança administrativa de endereço, colisão de alias ou convidado/tenant aceito com identificador coincidente. Necessita alcançar uma conta local existente e superar as demais políticas.
- **Impacto:** herança de acesso, IDs, autoria aparente e eventualmente privilégios de outra pessoa, inclusive contas de outros fluxos.
- **Mitigação:** vínculo único de tenant + oid (ou issuer + subject conforme protocolo), criado após reconciliação comprovada e autorização. Tratar UPN/e-mail como atributos atualizáveis; impedir religação automática, conflitos e associação de contas de serviço/clientes. [Microsoft](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference).
- **Regressão:** dois objetos distintos com UPN idêntico em momentos diferentes, troca de UPN mantendo oid, colisão de alias, convidado e mudança de tenant. Somente o mesmo vínculo imutável mantém seu WP_User. **Limite:** não foi observada uma colisão real na XP.

### SEC-02 — Sessões e privilégios locais persistentes

- **Alta · Confirmado no código analisado.** CWE-613, CWE-284. OWASP A01/A07. ASVS 5.0.0 7.4.2 (L1), 7.4.5 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:73-96,301-356,493-527,575-603`: apenas no login consulta grupos/atualiza roles. Sem grupo e fallback, devolve erro (517-523) com variável `$aad_user_id` indefinida, sem remover role ou invalidar sessões. Teste isolado confirmou WP_Error e role anterior retida em WP_User simulado. Logout destrói sessão PHP quando inicializada. `deactivate` (111) é no-op. Inventário completo de hooks não contém revogação de sessões WP, desprovisionamento ou verificação periódica. [Código local](../references/aad-sso-wordpress-master/aad-sso-wordpress.php).
- **Entrada/fronteira:** cookie WordPress já emitido → autenticação e capabilities locais; mudança de status ou assignment no Entra não acompanha automaticamente esse cookie. **Pré-condições:** usuário anteriormente autorizado, cookie válido, desligamento ou remoção de grupo, falta de controle adicional na instalação.
- **Impacto:** acesso administrativo continuado até expiração ou ação local, inclusive escrita com privilégios anteriores.
- **Mitigação:** estado de autorização local por identidade e site, verificação em cada requisição protegida, sincronização com prazo e revogação de todos os tokens de sessão do usuário. Tratar mudança de role, Application Passwords e operações concorrentes. [Microsoft revogação](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access), [WordPress destroy_all](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/).
- **Regressão:** manter sessões em dois navegadores, retirar assignment, simular evento e medir quando ambos perdem acesso e quando role deixa de valer. Exercitar corrida com callback. **Limite:** tempo efetivo depende de cookies, políticas, plugins e cache da instalação.

### SEC-03 — Caminhos locais alternativos para identidades corporativas

- **Alta · Dependente de configuração.** CWE-288, CWE-284. OWASP A01/A07. ASVS 7.4.2 (L1) relacionado.
- **Local e evidência:** `aad-sso-wordpress.php:67-95,153-193,250-258,373-390`: `aadsso_no_redirect` (166-169) desativa auto-forward, POST de credenciais também evita redirecionamento (188). Filtro authenticate prioridade 1 retorna WP_User já autenticado, ou entrada original na ausência de resposta SSO. Sem parâmetros essenciais deixa de registrar filtro. Core WP continua com autenticação username/email, inclusive para credencial válida quando WP_Error veio de callback anterior com prioridade 1. [Código local](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [WordPress username_password](https://developer.wordpress.org/reference/functions/wp_authenticate_username_password/), [email_password](https://developer.wordpress.org/reference/functions/wp_authenticate_email_password/).
- **Entrada/fronteira:** login local → autenticação core e outros plugins; potenciais REST/XML-RPC, recuperação e Application Passwords. **Pré-condições:** conta corporativa WP com credencial local válida, capacidade de reset ou outra integração habilitada, sem política de bloqueio adicional.
- **Impacto:** continuar usando a conta WordPress mesmo após perda de autorização corporativa.
- **Mitigação:** tornar a política de bloqueio independente do protocolo usado; impedir credenciais alternativas e recuperação de conta para corp desabilitada/conforme política, preservar contas de serviço/clientes e acesso VIP por exceção segregada. [WordPress Application Passwords](https://developer.wordpress.org/advanced-administration/security/application-passwords/).
- **Regressão:** testar todos os canais enumerados em [Governança](IDENTITY_GOVERNANCE_REQUIREMENTS.md) com corp suspenso, corp ativo, clientes e suporte. **Limite:** o parâmetro é um recurso de anti-lockout; ele sozinho não autentica nem fornece bypass de senha.

### SEC-04 — Autorização de entrada e provisionamento insuficientemente vinculados à política corporativa

- **Alta · Dependente de configuração.** CWE-862, CWE-269. OWASP A01/A06. ASVS V8 (autorização; referência de capítulo).
- **Local e evidência:** `Settings.php:64-121,167-181`; `aad-sso-wordpress.php:301-356,392-483,493-527`. Defaults de provisioning e grupos desabilitados, fallback nulo. Se habilitado sem grupo obrigatório, cria WP_User (421-453); se grupo configurado e fallback não vazio, permite criação e role. `wp_insert_user` antecede atribuição, expondo default local/falha parcial. `SettingsPage.php:336-343,389-423,460-470,627-635` usa editable_roles apenas ao renderizar. O handler aceita role default textual e mapa submetido sem verificar cada role/ID na allowlist. `in_array` nas memberships (500) não é estrito. [Principal](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [SettingsPage](../references/aad-sso-wordpress-master/SettingsPage.php).
- **Entrada/fronteira:** token de identidade aceito → criação de usuário/alteração de capabilities. **Pré-condições:** assignment permissivo, ausência de gate externo explícito, convidado ou colaborador sem direito ao site e configuração auto-provisioning/role habilitada; ou conta local já associada.
- **Impacto:** acesso sem aprovação de negócio, papel excessivo, conta residual em falha parcial. O mapa permite múltiplas roles e pode sobrescrever as manuais.
- **Mitigação:** assignment obrigatório como defesa no IdP, autorização local por aplicação/site, allowlist de roles de menor privilégio, provisionamento opt-in e transição atômica/idempotente. Verificar tipo da identidade e evitar fallback permissivo.
- **Regressão:** usuário não atribuído, convidado autorizado e não autorizado, zero grupos, configuração de role excessiva, falha após criação, dois callbacks concorrentes, modo manual. **Limite:** configuração real de Entra e WordPress não conhecida.

### SEC-05 — Validação incompleta de ID Token

- **Média · Confirmado no código analisado.** CWE-345, CWE-287. OWASP A07/A08. ASVS 5.0.0 10.5.4, 9.2.2 e 9.2.3 (L2), 9.2.1 (L1).
- **Local e evidência:** `AuthorizationHelper.php:11,109-156`: JWKS, certificados x5c, RS256 e nonce, nenhuma comparação de issuer/audience/tid/sub; tenta cada certificado, sem selecionar kid ou exigir família RSA. `lib/php-jwt/src/JWT.php:67-135` valida datas somente se presentes. Teste direto do helper com JWKS RSA sintético aceitou tokens validamente assinados com aud, iss ou tid divergentes e tokens sem iss, aud, tid, exp, iat ou sub e exp textual não numérico; rejeitou nonce divergente/ausente, data expirada, iat/nbf futura, assinatura RSA corrompida, HS256 e none. [Helper](../references/aad-sso-wordpress-master/AuthorizationHelper.php), [JWT](../references/aad-sso-wordpress-master/lib/php-jwt/src/JWT.php).
- **Entrada/fronteira:** resposta back-channel do token endpoint → claims confiadas. **Pré-condições:** resposta com token de outro destinatário/tenant/issuer ou claims inválidas que ainda passe validação de assinatura e nonce; fluxo normal com código trocado no IdP restringe a superfície. O parâmetro HTTP code não é um JWT aceito diretamente.
- **Impacto:** confusão de identidade e tokens, eventual acesso a conta indevida. Gravidade potencial elevada, condicionada à forma de entrega do token.
- **Mitigação:** RP/client mantido, validação completa de assinatura, iss, aud/azp quando pertinente, sub, tid, nonce, exp, iat e nbf conforme perfil; tipos, clock skew limitado, versão de token esperada. Pin de tenant e issuer, teste de token de outro cliente. [OIDC Core](https://openid.net/specs/openid-connect-core-1_0.html#IDTokenValidation), [Microsoft claims validation](https://learn.microsoft.com/en-us/entra/identity-platform/claims-validation).
- **Regressão:** tokens sintéticos assinados com chave controlada em laboratório, um claim inválido/ausente por caso, assinatura válida com audience errada, token de outra finalidade. **Limite:** não demonstrado controle atacante do endpoint confiável.

### SEC-06 — Tratamento incorreto de erro na verificação OpenSSL

- **Média · Confirmado no código analisado.** CWE-347, CWE-252. OWASP A04/A10. ASVS 5.0.0 9.1.1 (L1).
- **Local e evidência:** `lib/php-jwt/src/JWT.php:107-110,218-232`, `verify` testa `!$success` sobre openssl_verify (227-228) e devolve assinatura truthy (231); decode usa negação do resultado (108). `AuthorizationHelper.php:122-144` aceita x5c sem validar tipo de chave e não usa kid para escolher o PEM. Teste PHP 8.5.4/OpenSSL 3.5.5: chave EC sintética P-256 em JWKS injetado pelo stub, assinatura DER inválida retornou -1 no OpenSSL e o helper aceitou o JWT rotulado RS256. Também aceitou assinatura EC válida rotulada RS256. Com chave RSA sintética, assinatura inválida foi rejeitada. [JWT local](../references/aad-sso-wordpress-master/lib/php-jwt/src/JWT.php), [manual PHP](https://www.php.net/manual/en/function.openssl-verify.php).
- **Entrada/fronteira:** JWT e certificado obtidos no back-channel → OpenSSL → decisão de autenticidade. **Pré-condições:** erro -1 com assinatura não vazia/truthy e token que alcance o helper e satisfaça nonce. O caso reproduzido requer certificado EC aceito como x5c, resposta de token sintética e controle de nonce; não corresponde ao conjunto normal de certificados RSA do Entra. Influência de atacante sobre token/JWKS confiáveis continua sem demonstração.
- **Impacto:** aceitação de assinatura inválida e incompatibilidade algoritmo/chave no helper sob as condições do laboratório. Prioridade de correção elevada; severidade média mantida devido ao pré-requisito de influenciar o back-channel e a confiança em metadata/chaves.
- **Mitigação:** biblioteca suportada com verificação estrita e teste de contrato; rejeitar erro/exception/chave inválida e manter pin de algoritmo. Revisar todas as chamadas semelhantes na versão XP.
- **Regressão:** retorno 1, 0, -1, false, exceção, chave malformada, assinatura corrompida e token submetido pelo endpoint sintético. **Limite:** Stage 00.A reproduziu o defeito no helper original, com resposta JWKS controlada. Os testes RSA do Stage 00 produziram 0 para assinaturas inválidas. Não foi demonstrado retorno -1 nas chaves RSA ensaiadas nem bypass remoto no fluxo Entra legítimo. Incluir teste negativo de chave EC sob RS256 e restrição a tipo, uso, tamanho de chave e kid compatíveis.

### SEC-07 — Proteção de transação OIDC insuficiente

- **Média · Confirmado no código analisado.** CWE-330, CWE-352, CWE-294. OWASP A07/A06. ASVS 5.0.0 10.2.1, 10.5.1 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:258-276,548-552,575-588,723-742`; `AuthorizationHelper.php:21-38,50-64,151-155`: state e nonce compartilham identificador único por sessão, fallback com mt_srand/uniqid/MD5, comparação não estrita, erro expõe state esperado, ausência de TTL/consumo e PKCE. Teste isolado confirmou igualdade state/nonce, ausência de code_challenge, state ainda presente após mismatch e aceite de nonce booleano true no helper para nonce esperado string não vazia. Não há session_regenerate_id nesse plugin. [Principal](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [Helper](../references/aad-sso-wordpress-master/AuthorizationHelper.php).
- **Entrada/fronteira:** navegador → callback, código e state; nonce do IdP. **Pré-condições:** acesso à transação da vítima, vazamento/predição do identificador ou injeção de código compatível; authorization code de uso único, secret e nonce dificultam replay simples. A implementação nativa de GUID pode variar.
- **Impacto:** enfraquecimento de login CSRF, proteção contra replay e injeção de código; sobrescrita de transações em abas paralelas provoca falhas.
- **Mitigação:** state/nonce distintos, CSPRNG, registro por transação com TTL curto e consumo atômico inclusive em erro, vincular navegador e client, PKCE S256 para code flow segundo RFC 9700, validação de tipo, comparação segura e mensagens genéricas.
- **Regressão:** state ausente, array, incorreto, expirado, múltiplas abas, callback repetido, code verifier errado e sessão divergente. **Limite:** não se demonstrou CSRF/replay remoto eficaz ou fixation de cookie WordPress.

### SEC-08 — Atualização pública do cache de discovery

- **Média · Confirmado no código analisado.** CWE-770. OWASP A06/A10.
- **Local e evidência:** `Settings.php:211-235,244-250`, `aad-sso-wordpress.php:744-746`: init primeiro consulta cache e força HTTP pelo parâmetro GET antes mesmo da checagem de configuração. Sem verificação de status/schema ou lock; grava transient por 3600s. Teste isolado com cache presente contabilizou zero chamadas de discovery sem GET e uma após parâmetro de refresh, sem rede. Reset e uninstall deletam a opção sem remover transient (SettingsPage 61-69, uninstall 9); sanitização invalida quando endpoint muda (425-431). [Settings](../references/aad-sso-wordpress-master/Settings.php).
- **Entrada/fronteira:** GET público que atinge PHP → WordPress HTTP API → cache compartilhado. **Pré-condições:** plugin ativo, requisições atingem origin, ausência de limitação externa suficiente.
- **Impacto:** aumento de tráfego de saída, latência e concorrência; metadados inválidos/indisponíveis podem prejudicar login. A URL vem de configuração, logo o parâmetro não demonstra SSRF arbitrário sozinho.
- **Mitigação:** atualização por tarefa protegida/administrador, cache com lock, chave por issuer/ambiente, validação de resposta e política limitada de último conjunto conhecido válido, métricas e backoff. Não aceitar autorização expirada por causa do cache.
- **Regressão:** requisições anônimas com parâmetro não disparam I/O; expiração simultânea, 429, timeout, JSON parcial, chaves rotacionadas. **Limite:** volume e impacto mensurável em VIP precisam de teste.

### SEC-09 — Confiança excessiva em configuração e metadados remotos

- **Média · Dependente de configuração.** CWE-918, CWE-346. OWASP A01/A02/A08. ASVS 5.0.0 9.1.3 (L1), 10.5.3 (L2).
- **Local e evidência:** `Settings.php:126-156,211-250,259-291` incorpora dados das opções e JSON de discovery; property_exists permite sobrescrever inclusive client ID/secret e chaves de role. Stub comprovou metadata substituindo client_id. `SettingsPage.php:353-371,425-431` trata URLs como texto; `AuthorizationHelper.php:50-64,75-99,109-144` usa destinos de token/JWKS e envia segredo; `GraphHelper.php:18-39,47-89,97-122` usa Graph configurável e Bearer. URLs de login/logout são impressas sem escaping completo em `aad-sso-wordpress.php:649-661`. [Settings](../references/aad-sso-wordpress-master/Settings.php), [Admin](../references/aad-sso-wordpress-master/SettingsPage.php), [Graph](../references/aad-sso-wordpress-master/GraphHelper.php).
- **Entrada/fronteira:** configuração administrativa e dados de discovery remoto → endpoints, parâmetros de confiança e requisições autenticadas. **Pré-condições:** configuração indevida, alteração da opção, provedor/destino malicioso ou redirecionamento controlado; WP HTTP e infraestrutura podem impor restrições. A configuração legítima requer privilégios administrativos.
- **Impacto:** desvio de requisições, exposição de credenciais, SSRF condicional e aceitação de IdP incorreto. 
- **Mitigação:** configuração imutável por ambiente, allowlist de HTTPS/hosts/tenant, validar issuer exato e schema, separar configuração local de metadata, bloquear destinos privados e redirects fora de allowlist com WP HTTP API segura; JWKS por issuer/kid com refresh controlado.
- **Regressão:** endpoint interno, redirect indevido, metadata com issuer divergente, tentativa de sobrescrever client_id/secret/role_map, rollover e falha de JWKS. **Limite:** nenhuma requisição a destinos externos foi realizada para testar exploração.

### SEC-10 — Dados de identidade e respostas de API em logs

- **Média · Confirmado no código analisado.** CWE-532, CWE-209. OWASP A09/A02.
- **Local e evidência:** `aad-sso-wordpress.php:291-292,315-340,414-416,465,511-522,668-707` envia claims, PII, IDs e grupos ao hook antes de verificar debug/nível. `GraphHelper.php:58,80-81,97-105` transmite URLs/payload e cabeçalhos/corpo de resposta. Teste isolado registrou marcador sintético no hook com debug falso. [Principal](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [Graph](../references/aad-sso-wordpress-master/GraphHelper.php).
- **Entrada/fronteira:** IdP/Graph e usuário → logger → listeners externos, armazenamento de logs. **Pré-condições:** listener instalado ou debug suficientemente alto, acesso indevido ou retenção excessiva de logs.
- **Impacto:** exposição de PII, grupos, detalhes internos e possíveis dados sensíveis de respostas. Token bruto não foi observado nesse caminho específico.
- **Mitigação:** mensagens estruturadas, allowlist de campos, correlação opaca, redaction antes do hook, acesso/retention e alertas. Nenhum segredo, claim integral, PII desnecessária, token ou payload de resposta em logs.
- **Regressão:** capturar logs e hook com debug ativo/inativo e respostas sintéticas contendo marcadores secretos; verificar ausência dos marcadores e presença de códigos de evento. **Limite:** pipeline e listeners reais desconhecidos.

### SEC-11 — Segredos e tokens persistidos em configurações e sessões

- **Média · Confirmado no código analisado.** CWE-312, CWE-522. OWASP A02/A04.
- **Local e evidência:** `Settings.php:19-24,215-216` e `SettingsPage.php:50,353-371,517-523,712-719` mantêm secret na opção e renderizam valor completo em campo textual com esc_attr. `AuthorizationHelper.php:75-99` armazena access token na sessão antes de validar ID Token, mesmo se os fluxos falharem ou não houver grupos. Teste com resposta sintética contendo access token sem ID Token confirmou retenção. `aad-sso-wordpress.php:53-55,584-603,632-637` contém helper de dump (hooks comentados) e destruição da sessão iniciada apenas no logout quando há session_id. [Admin](../references/aad-sso-wordpress-master/SettingsPage.php), [Helper](../references/aad-sso-wordpress-master/AuthorizationHelper.php).
- **Entrada/fronteira:** credencial administrativa e token back-channel → options DB, cache/sessão, interface e backups. **Pré-condições:** acesso a backups/opções/admin/sessão ou habilitação/exposição de debug por código adicional.
- **Impacto:** ampliação da superfície de exposição do secret de aplicação e bearer tokens. 
- **Mitigação:** gerência de secrets por ambiente, rotação, exposição mínima, credencial de cliente forte quando suportada, token efêmero e descarte após uso, controlar acesso a backups. Remover dumps e mascarar configuração. [VIP envvars](https://docs.wpvip.com/infrastructure/environments/manage-environment-variables/).
- **Regressão:** inspeção de HTML, opções persistidas, sessão após login, eventos e dumps com valores falsos; rotação sem indisponibilidade injustificada. **Limite:** nenhum segredo real foi consultado. O helper de dump não é um endpoint público demonstrado.

### SEC-12 — Biblioteca JWT incorporada e obsoleta, com proveniência parcial

- **Média · Confirmado no código analisado.** CWE-1104. OWASP A03. Confiança elevada de provável para confirmado no Stage 00.A.
- **Local e evidência:** `aad-sso-wordpress.php:28-37`, `lib/php-jwt/src/JWT.php:3,67-135,218-249`, `lib/php-jwt/README.md:67-71`, `composer.json:1-26`, `composer.lock:1-20` e `package.xml`. Correspondência de todas as 342 linhas não vazias normalizadas de JWT.php com a tag pública 4.0.0, após ajuste apenas do namespace para comparação. README declara changelog 4.0.0; PEAR indica 3.0.0, composer.lock está vazio e desatualizado. Composer Audit --locked não encontrou pacotes. [Inventário e triagem](DEPENDENCY_INVENTORY.md).
- **Entrada/fronteira:** artefato distribuído → dependência de segurança → validação de tokens. **Pré-condições:** versão/fork afetado e uso do caminho vulnerável; cadeia de atualização sem controle.
- **Impacto:** falhas herdadas, dificuldade de detectar e remediar vulnerabilidades e incompatibilidades. Não foi atribuída CVE ao plugin a partir do nome da biblioteca.
- **Mitigação:** usar dependências mantidas, fixadas e auditadas, registrar a versão-base e alterações locais, SBOM, proveniência e processo de correção. Evitar conflito de versões entre plugins.
- **Regressão:** verificar instalação reprodutível, relatório de advisories incluindo cópias vendorizadas, matriz PHP e assinatura/verificação com chaves inválidas. **Limite:** versão-base do arquivo principal identificada; autenticação do release completo, histórico de modificações da cópia e aplicabilidade de CVEs específicas ao fluxo real seguem condicionadas. O audit do Composer não cobre o pacote-raiz carregado manualmente.

### SEC-13 — Operações administrativas de reset/migração baseadas em nonce

- **Baixa · Defense-in-depth.** CWE-862, CWE-352. OWASP A01. ASVS V8 (referência de capítulo).
- **Local e evidência:** `SettingsPage.php:29-42,61-118,162-188`: handlers em admin_init verificam nonce, não capability; menu exige manage_options e formulário usa Settings API. `view/settings.php:6-12,14-29,30-68` cria links nonced de reset/migração na página administrativa. A origem constante limita o caminho do arquivo. Confirmada ausência de verificação de capability no handler; nenhum mecanismo de obtenção de nonce de outra sessão ou bypass de menu estabelecido. [Admin](../references/aad-sso-wordpress-master/SettingsPage.php), [View](../references/aad-sso-wordpress-master/view/settings.php).
- **Entrada/fronteira:** GET em contexto wp-admin → alteração persistente da configuração/arquivo. **Pré-condições:** nonce válido da sessão apropriada, ou outra forma de obtê-lo, e no caso da migração constante/caminho definidos.
- **Impacto:** configuração apagada ou alterada, potencial indisponibilidade. Não demonstrado que um usuário de baixa permissão consegue nonce válido.
- **Mitigação:** POST com capability explícita, nonce e término após redirect; validação de schema, transação lógica de migração antes de remover fonte, auditoria e rollback. [WordPress Nonces](https://developer.wordpress.org/apis/security/nonces/).
- **Regressão:** subscriber/editor, admin sem nonce, nonce de outra sessão, GET, JSON inválido sem apagar fonte, admin autorizado. **Limite:** ausência de capability explícita é lacuna de defesa, sem demonstração de CSRF administrativo bem-sucedido.

### SEC-14 — Mensagem de erro do login aceita HTML controlado pelo cliente

- **Média · Dependente de configuração.** Novo achado no Stage 00.A. CWE-79. OWASP A05. ASVS 5.0.0 V1.2.1 (L1).
- **Local e evidência:** `aad-sso-wordpress.php:153-193,250-258,373-383`. O ramo de erro usa GET error/error_description para construir WP_Error sem encoding contextual, sem validar state e sem autenticação prévia. O teste isolado de authenticate preservou markup inerte na mensagem. No [core WordPress 6.3.2](https://raw.githubusercontent.com/WordPress/WordPress/6.3.2/wp-login.php) `login_header` (linhas 213-234) concatena mensagem e imprime o resultado do filtro login_errors; `wp_signon` e o tratamento de WP_Error estão no fluxo normal (1145, 1240-1247). Callbacks username/email preservam WP_Error diante de credenciais vazias. Em core master consultado, wp_admin_notice aplica wp_kses_post, o que mitiga execução de script na saída padrão moderna e ainda permite HTML limitado. [Código local](../references/aad-sso-wordpress-master/aad-sso-wordpress.php), [wp_admin_notice](https://developer.wordpress.org/reference/functions/wp_admin_notice/).
- **Entrada/fronteira:** parâmetro da requisição pública → mensagem de autenticação → HTML da página de login. **Pré-condições:** plugin configurado, caminho de erro alcançado (auto-forward desativado ou parâmetro anti-lockout), core/consumidor sem sanitização de HTML adequada e vítima acessando página manipulada. Pode haver HTML injection em consumidores que permitem tags, mesmo sem execução de script.
- **Impacto:** XSS refletido condicionado a versão/core/filtros, potencial conteúdo enganoso na página de autenticação, perda de confiança ou credenciais se houver interação. A XP não foi testada.
- **Mitigação:** retornar mensagens fixas/escapadas, validar tipo e state das respostas de erro, registrar códigos controlados; escapar no contexto final e assegurar política segura em todos consumidores.
- **Regressão:** callback de erro sem sessão/state ou com descrição e código contendo markup sintético, renderização por versões WordPress alvo e filtros adicionais. Exigir que texto não altere estrutura nem execute código. **Limite:** prova estática do sink em WP 6.3.2 e propagação de markup no método; não houve renderização de navegador nem ambiente WordPress iniciado.

### SEC-15 — Migração prossegue com JSON inválido e pode apagar configuração

- **Média · Confirmado no código analisado.** Novo achado no Stage 00.A. CWE-252, CWE-703, CWE-665. OWASP A10/A08.
- **Local e evidência:** `SettingsPage.php:74-118,353-434`. No caso de JSON que decodifica para null, redirect de invalid_json (91-93) não interrompe a execução. Em seguida faz sanitize_settings, update_option e unlink se o caminho for gravável (108-115). O mapa legado ainda tenta iterar variável indefinida (99) e options são sobrescritas sem checar resultado de escrita. Teste com arquivo temporário sintético inválido, nonce simulado válido e update_option em memória registrou redirect de invalid_json seguido de success, sobrescrita da opção e remoção do arquivo de teste. [Código local](../references/aad-sso-wordpress-master/SettingsPage.php).
- **Entrada/fronteira:** ação de migração administrativa, conteúdo do arquivo indicado por constante → alteração persistente da configuração e exclusão de arquivo. **Pré-condições:** plugin ativo, caminho definido e existente, nonce válido, JSON inválido/erro de gravação ou mapa afetado, permissões de escrita para exclusão.
- **Impacto:** indisponibilidade do SSO, perda da configuração anterior e mapeamento de roles incompleto, risco de ativar fallback local. Destruição de arquivo arbitrário por GET não demonstrada.
- **Mitigação:** retornar imediatamente em erro, exigir schema e autorização, migrar a partir de cópia, validar mapa e comparação pós-escrita, backup/rollback, remover arquivo somente após sucesso confirmado. Evitar migração depreciada como padrão.
- **Regressão:** JSON sintaticamente inválido, null, array/objeto incompleto, mapa válido, falha update_option, falta de permissão de arquivo, cache obsoleto e reexecução segura. **Limite:** teste não usou DB real, a exclusão foi apenas de fixture temporária.

### SEC-16 — Avisos de migração acessíveis fora da página de configuração

- **Baixa · Confirmado no código analisado.** Novo achado no Stage 00.A. CWE-209, CWE-248. OWASP A10/A02.
- **Local e evidência:** `SettingsPage.php:38-42,123-156`, registra all_admin_notices e interpreta parâmetros GET de status sem validar página, capability ou evento anterior. Ramos manual/invalid_json imprimem AADSSO_SETTINGS_PATH (133,138) sem verificar se existe constante. PHP 8.5.4 no teste isolado gerou Error com constante ausente. Um status success/reset_success simula confirmação sem operação, afetando confiança na UI. [Código local](../references/aad-sso-wordpress-master/SettingsPage.php).
- **Entrada/fronteira:** parâmetro GET em contexto de páginas administrativas → aviso. **Pré-condições:** visitante acessa área em que all_admin_notices executa; para erro, constante ausente, runtime moderno. Para exposição do path, constante definida e mensagem renderizada a usuário autorizado ao contexto, mas sem capability de configuração.
- **Impacto:** falha daquela requisição administrativa, informação de caminho de configuração e avisos enganosos. Não há demonstração de indisponibilidade persistente nem acesso a conteúdo do arquivo.
- **Mitigação:** restringir aviso à página e capability correspondentes, usar status associado à operação efetiva, verificar constante e escapar path ou omitir dado desnecessário.
- **Regressão:** parâmetros arbitrários em página administrativa comum, constante definida/ausente, usuário sem manage_options e teste de retorno após sucesso/falha real. **Limite:** hook e sessão WordPress real não executados.

## 4. Cobertura de hipóteses e controles existentes

| Hipótese solicitada | Resultado da leitura / teste pendente |
|---|---|
| Bypass, ATO, privilégio, broken access control | SEC-01 a SEC-06. Fallback local é documentado, não bypass de senha por si só. |
| CSRF login/admin, replay, fixation, hijacking | SEC-02, SEC-07, SEC-13. Core mantém sua própria sessão, configuração de cookies e rotação a verificar. Fixation/hijacking concreto não demonstrado. |
| Issuer, audience, tenant, subject, tempo e crypto | SEC-05/06. RS256 allowlist presente; token com exp passado é rejeitado quando claim presente. |
| JWKS rollover | Helper busca JWKS em cada validação e tenta todos x5c. Pode acompanhar rollover, mas sem cache/kid aplicado, schema ou estratégia de indisponibilidade (SEC-08/09). |
| Redirect aberto / XSS | redirect_to salvo cru e retornado por login_redirect (principal 178-181,205-211); core WP 6.3.2/master aplica wp_safe_redirect no caminho geral e wp_redirect em casos internos específicos. Outros consumidores a testar. URLs do IdP renderizadas em href sem escaping final (649-661), entrada principalmente config, SEC-09. Mensagem de erro GET sem escaping alcança HTML (SEC-14); vulnerabilidade XSS condicionada à versão/sink. Nenhum open redirect público demonstrado. |
| SSRF / cache / concorrência | SEC-08/09; nenhuma entrada anônima que defina diretamente host identificada. Limites VIP/WP a testar. |
| Segredos/PII e logs | SEC-10/11. Debug padrão falso, mas ação de log incondicional. |
| Configuração, autorização administrativa, dependências | SEC-03/04/09/12/13; Settings API e capability do menu presentes. |
| Erros e fail-closed | Falha Graph explicitamente rejeita error/resposta sem value (315-340). Falta de status/tipo/esquema, variável de erro não definida (520), Throwable em PHP moderno e JWKS malformado podem causar falha de request. Array de chaves vazio foi rejeitado no helper. SEC-05/06/08/09/15/16. |
| Injeção SQL/arquivo/RCE | Uso de APIs WP para busca e criação. Migração file_get_contents/unlink usa constante, sem path controlado por GET na evidência lida. Sem evidência de SQLi/RCE. |
| Disponibilidade e observabilidade | Limites de grupo, chamadas síncronas e estado residual requerem teste. Logs existentes sem métricas de revogação. |

Top 10:2025 revisado por categoria: A01 controle de acesso (SEC-01 a 04, 09, 13); A02 configuração (03, 09, 11); A03 supply chain (12); A04 criptografia (06, 11); A05 injeção (14, sink condicionado à versão WP); A06 design (02, 04, 07, 08); A07 autenticação (01, 03, 05, 07); A08 integridade (05, 09, 15); A09 logs (10); A10 condições excepcionais (06, 08, 15, 16). Sem atestado de ausência de falhas nas categorias sem evidência.

## 5. Próximas verificações

Com a baseline local inventariada e o helper testado, a etapa seguinte pode avaliar alternativas. A verificação de aplicabilidade em produção depende de versão XP saneada e diff. Testar SEC-01 a 04 em futuro laboratório WordPress autorizado, incluindo dois projetos/tenants simulados; confirmar core alvo, remediação do algoritmo/key type de SEC-06, XSS SEC-14, condições de migração e avisos SEC-15/16. Executar PHPCS VIP/WPCS, PHPStan e testes integrados quando ferramentas e ambiente estiverem autorizados. Selecionar L3 ASVS 10.2.3 (escopos mínimos) e 7.5.3 (validação adicional em operações sensíveis) para os controles administrativos/revogação. Matriz completa por requisito e evidência deve acompanhar o estágio de arquitetura/validação; se SAML for escolhido, incluir validação específica do XML e assertions.
