# Stage 00 — Auditoria de segurança

**Data de referência:** 21/12/2026. **Escopo:** análise estática da referência pública de `psignoret/aad-sso-wordpress`, branch `master`, cabeçalho 0.7.2. O workspace fornecido contém apenas o prompt. A obtenção do Git falhou por resolução DNS. O código customizado em produção na XP não foi disponibilizado. Nenhum achado abaixo comprova uma vulnerabilidade na produção da XP. A revisão está sujeita à diferença entre as revisões indexadas dos arquivos e à ausência de um SHA verificável para o master.

## 1. Método, referências e classificação

Foram inspecionados os caminhos de entrada, as decisões de confiança, as chamadas ao IdP, a biblioteca JWT incorporada e as operações administrativas acessíveis via GitHub. As referências a linhas dos arquivos raw são **1-based** (o extrator web começa em L0). Onde somente a página HTML do GitHub esteve disponível, a localização é dada pela função e pela linha L da representação web consultada, cuja correspondência com a linha física deverá ser confirmada no checkout.

A [skill OWASP](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/SKILL.md) foi consultada pelo navegador, incluindo o fluxo de revisão e triagem. Também foi acessível o [snapshot do SKILL.md no commit bfaf257b2859986a6a84d2b7491e1fab2218cd53](https://github.com/agamm/claude-code-owasp/blob/bfaf257b2859986a6a84d2b7491e1fab2218cd53/.claude/skills/owasp-security/SKILL.md), de 28/07/2026. As referências complementares foram lidas em main, pois as URLs fixadas no SHA retornaram erro. Consultas de [checklist](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/review-checklist.md), [PHP](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/languages.md) e [configuração e supply chain](https://github.com/agamm/claude-code-owasp/blob/main/.claude/skills/owasp-security/reference/config-and-supply-chain.md) orientaram a análise. A cópia local previamente revisada não estava disponível. A proveniência integral da skill fica pendente.

Baseline proposta: [OWASP ASVS 5.0.0](https://owasp.org/www-project-application-security-verification-standard/) L2, com controles L3 selecionados. As referências numeradas abaixo foram confrontadas com os capítulos oficiais [V7](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x16-V7-Session-Management.md), [V9](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x18-V9-Self-contained-Tokens.md) e [V10](https://github.com/OWASP/ASVS/blob/master/5.0/en/0x19-V10-OAuth-and-OIDC.md). Complementos: [OWASP Top 10:2025](https://owasp.org/Top10/2025/), [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html), [OIDC Core, §3.1.3.7](https://openid.net/specs/openid-connect-core-1_0.html#IDTokenValidation), [Microsoft — claims](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference), [WordPress Security](https://developer.wordpress.org/apis/security/), [CWE](https://cwe.mitre.org/). Não há evidência de conformidade integral ASVS.

Severidade qualitativa considera alcance, pré-requisitos e impacto. Crítica implica caminho plausível demonstrável de comprometimento generalizado ou bypass remoto sem privilégios. Alta implica perda relevante de acesso, identidade ou privilégios com pré-requisitos plausíveis. Média implica pré-condições adicionais ou impacto limitado. Baixa implica lacuna de defesa adicional. Confiança descreve o estado da evidência. Um defeito confirmado por leitura pode ter explorabilidade condicionada. Foi executado um teste local isolado da semântica de OpenSSL/PHP, sem rodar o plugin. Não houve exploração, teste integrado em runtime ou atribuição de CVSS aos achados próprios.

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
| SEC-12 | Biblioteca incorporada sem proveniência versionada demonstrável | Média | Provável |
| SEC-13 | Operações administrativas de reset/migração baseadas em nonce | Baixa | Defense-in-depth |

| Severidade / confiança | Confirmado | Provável | Configuração | Runtime | Defense-in-depth | Não aplicável | Total |
|---|---:|---:|---:|---:|---:|---:|---:|
| Crítica | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Alta | 2 | 0 | 2 | 0 | 0 | 0 | 4 |
| Média | 6 | 1 | 1 | 0 | 0 | 0 | 8 |
| Baixa | 0 | 0 | 0 | 0 | 1 | 0 | 1 |
| **Total** | **8** | **1** | **3** | **0** | **1** | **0** | **13** |

A ausência de classificação crítica confirmada reflete o nível de evidência. SEC-05 e SEC-06 têm potencial de impacto crítico caso seja comprovado um caminho que permita substituir o token retornado pelo IdP e invalidar as proteções restantes. Tratá-los como prioridade imediata de verificação.

## 3. Findings

### SEC-01 — Contas associadas por identificadores mutáveis

- **Alta · Confirmado no código analisado.** CWE-287, CWE-863. OWASP A07/A01. ASVS 5.0.0 10.5.2 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:363-384`, função `get_wp_user_from_aad_user`. Seleciona UPN ou unique_name e chama `get_user_by` usando o campo configurado. Com alias habilitado, tenta ainda a parte anterior ao domínio configurado. O retorno de um WP_User existente prossegue para login. O oid é usado na consulta Graph, sem vínculo persistente demonstrado entre identidade externa e ID local. [Código](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php#L362-L384).
- **Entrada/fronteira:** resposta de autenticação do IdP → claims → busca na base WordPress. **Pré-condições:** novo colaborador com UPN reutilizado, mudança administrativa de endereço, colisão de alias ou convidado/tenant aceito com identificador coincidente. Necessita alcançar uma conta local existente e superar as demais políticas.
- **Impacto:** herança de acesso, IDs, autoria aparente e eventualmente privilégios de outra pessoa, inclusive contas de outros fluxos.
- **Mitigação:** vínculo único de tenant + oid (ou issuer + subject conforme protocolo), criado após reconciliação comprovada e autorização. Tratar UPN/e-mail como atributos atualizáveis; impedir religação automática, conflitos e associação de contas de serviço/clientes. [Microsoft](https://learn.microsoft.com/en-us/entra/identity-platform/id-token-claims-reference).
- **Regressão:** dois objetos distintos com UPN idêntico em momentos diferentes, troca de UPN mantendo oid, colisão de alias, convidado e mudança de tenant. Somente o mesmo vínculo imutável mantém seu WP_User. **Limite:** não foi observada uma colisão real na XP.

### SEC-02 — Sessões e privilégios locais persistentes

- **Alta · Confirmado no código analisado.** CWE-613, CWE-284. OWASP A01/A07. ASVS 5.0.0 7.4.2 (L1), 7.4.5 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:66-87, 277-328, 455-485, 530-557`. Consulta de grupos e alteração de roles durante autenticação. Se não houver grupo e fallback estiver vazio, retorna erro, sem remover a role anterior ou invalidar sessões. Logout encerra sessão PHP a partir de ação local. Não consta enforcement periódico, revogação de outros cookies WordPress ou tratamento de desprovisionamento no fluxo lido. [Código](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php).
- **Entrada/fronteira:** cookie WordPress já emitido → autenticação e capabilities locais; mudança de status ou assignment no Entra não acompanha automaticamente esse cookie. **Pré-condições:** usuário anteriormente autorizado, cookie válido, desligamento ou remoção de grupo, falta de controle adicional na instalação.
- **Impacto:** acesso administrativo continuado até expiração ou ação local, inclusive escrita com privilégios anteriores.
- **Mitigação:** estado de autorização local por identidade e site, verificação em cada requisição protegida, sincronização com prazo e revogação de todos os tokens de sessão do usuário. Tratar mudança de role, Application Passwords e operações concorrentes. [Microsoft revogação](https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access), [WordPress destroy_all](https://developer.wordpress.org/reference/classes/wp_session_tokens/destroy_all/).
- **Regressão:** manter sessões em dois navegadores, retirar assignment, simular evento e medir quando ambos perdem acesso e quando role deixa de valer. Exercitar corrida com callback. **Limite:** tempo efetivo depende de cookies, políticas, plugins e cache da instalação.

### SEC-03 — Caminhos locais alternativos para identidades corporativas

- **Alta · Dependente de configuração.** CWE-288, CWE-284. OWASP A01/A07. ASVS 7.4.2 (L1) relacionado.
- **Local e evidência:** `aad-sso-wordpress.php:60-69, 141-176, 231-238, 345-360`. O parâmetro `aadsso_no_redirect` desativa encaminhamento automático. Formulário local e usuário previamente autenticado são permitidos. O filtro retorna o usuário recebido quando não há resposta SSO. Inicialização sem parâmetros essenciais deixa de registrar o filtro. [Código](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php).
- **Entrada/fronteira:** login local → autenticação core e outros plugins; potenciais REST/XML-RPC, recuperação e Application Passwords. **Pré-condições:** conta corporativa WP com credencial local válida, capacidade de reset ou outra integração habilitada, sem política de bloqueio adicional.
- **Impacto:** continuar usando a conta WordPress mesmo após perda de autorização corporativa.
- **Mitigação:** tornar a política de bloqueio independente do protocolo usado; impedir credenciais alternativas e recuperação de conta para corp desabilitada/conforme política, preservar contas de serviço/clientes e acesso VIP por exceção segregada. [WordPress Application Passwords](https://developer.wordpress.org/advanced-administration/security/application-passwords/).
- **Regressão:** testar todos os canais enumerados em [Governança](IDENTITY_GOVERNANCE_REQUIREMENTS.md) com corp suspenso, corp ativo, clientes e suporte. **Limite:** o parâmetro é um recurso de anti-lockout; ele sozinho não autentica nem fornece bypass de senha.

### SEC-04 — Autorização de entrada e provisionamento insuficientemente vinculados à política corporativa

- **Alta · Dependente de configuração.** CWE-862, CWE-269. OWASP A01/A06. ASVS V8 (autorização; referência de capítulo).
- **Local e evidência:** `Settings.php:60-105, 155-168`; `aad-sso-wordpress.php:317-328, 389-430, 455-485`. Auto-provisionamento padrão desabilitado, mapeamento desabilitado e fallback padrão nulo. Quando habilitado sem mapeamento, uma identidade autenticada e sem WP_User pode ser criada. Quando há mapeamento, ausência de grupo e fallback não vazio permite criação e atribuição da role. `wp_insert_user` é chamado antes da atualização de roles; a role inicial depende do core/configuração e há uma janela de inconsistência. [Settings](https://github.com/psignoret/aad-sso-wordpress/blob/master/Settings.php#L60-L105), [login](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php#L389-L485).
- **Entrada/fronteira:** token de identidade aceito → criação de usuário/alteração de capabilities. **Pré-condições:** assignment permissivo, ausência de gate externo explícito, convidado ou colaborador sem direito ao site e configuração auto-provisioning/role habilitada; ou conta local já associada.
- **Impacto:** acesso sem aprovação de negócio, papel excessivo, conta residual em falha parcial. O mapa permite múltiplas roles e pode sobrescrever as manuais.
- **Mitigação:** assignment obrigatório como defesa no IdP, autorização local por aplicação/site, allowlist de roles de menor privilégio, provisionamento opt-in e transição atômica/idempotente. Verificar tipo da identidade e evitar fallback permissivo.
- **Regressão:** usuário não atribuído, convidado autorizado e não autorizado, zero grupos, configuração de role excessiva, falha após criação, dois callbacks concorrentes, modo manual. **Limite:** configuração real de Entra e WordPress não conhecida.

### SEC-05 — Validação incompleta de ID Token

- **Média · Confirmado no código analisado.** CWE-345, CWE-287. OWASP A07/A08. ASVS 5.0.0 10.5.4, 9.2.2 e 9.2.3 (L2), 9.2.1 (L1).
- **Local e evidência:** `AuthorizationHelper.php:101-144` obtém JWKS, tenta certificados x5c, restringe o algoritmo a RS256 (linha 11) e compara nonce. A função retorna claims sem comparar issuer esperado, audience, tid ou sub. `lib/php-jwt/src/JWT.php::decode` (linhas web L1172-L1209) condiciona nbf/iat/exp à presença de cada claim. Não exige exp/iat conforme perfil OIDC. [Helper](https://github.com/psignoret/aad-sso-wordpress/blob/master/AuthorizationHelper.php#L101-L144), [biblioteca](https://github.com/psignoret/aad-sso-wordpress/blob/master/lib/php-jwt/src/JWT.php).
- **Entrada/fronteira:** resposta back-channel do token endpoint → claims confiadas. **Pré-condições:** resposta com token de outro destinatário/tenant/issuer ou claims inválidas que ainda passe validação de assinatura e nonce; fluxo normal com código trocado no IdP restringe a superfície. O parâmetro HTTP code não é um JWT aceito diretamente.
- **Impacto:** confusão de identidade e tokens, eventual acesso a conta indevida. Gravidade potencial elevada, condicionada à forma de entrega do token.
- **Mitigação:** RP/client mantido, validação completa de assinatura, iss, aud/azp quando pertinente, sub, tid, nonce, exp, iat e nbf conforme perfil; tipos, clock skew limitado, versão de token esperada. Pin de tenant e issuer, teste de token de outro cliente. [OIDC Core](https://openid.net/specs/openid-connect-core-1_0.html#IDTokenValidation), [Microsoft claims validation](https://learn.microsoft.com/en-us/entra/identity-platform/claims-validation).
- **Regressão:** tokens sintéticos assinados com chave controlada em laboratório, um claim inválido/ausente por caso, assinatura válida com audience errada, token de outra finalidade. **Limite:** não demonstrado controle atacante do endpoint confiável.

### SEC-06 — Tratamento incorreto de erro na verificação OpenSSL

- **Média · Confirmado no código analisado.** CWE-347, CWE-252. OWASP A04/A10. ASVS 5.0.0 9.1.1 (L1).
- **Local e evidência:** `lib/php-jwt/src/JWT.php::verify` (linhas web L1375-L1386) testa resultado com `!$success` e devolve a assinatura quando o resultado é truthy. `decode` (L1165-L1170) considera o retorno truthy como sucesso. O retorno -1 especificado para erro por OpenSSL é truthy em PHP. A comparação deve aceitar estritamente o inteiro 1. [Biblioteca](https://github.com/psignoret/aad-sso-wordpress/blob/master/lib/php-jwt/src/JWT.php), [manual PHP](https://www.php.net/manual/en/function.openssl-verify.php).
- **Entrada/fronteira:** JWT e certificado obtidos no back-channel → OpenSSL → decisão de autenticidade. **Pré-condições:** erro -1 realmente alcançável com o algoritmo/chave usados, assinatura não vazia e truthy, token que alcance o helper e satisfaça nonce; o atacante precisa influenciar a resposta de token ou outra entrada ainda a demonstrar.
- **Impacto:** condição fail-open na verificação; potencial aceitação de assinatura que não foi validada. Prioridade de correção alta mesmo sem prova de bypass externo.
- **Mitigação:** biblioteca suportada com verificação estrita e teste de contrato; rejeitar erro/exception/chave inválida e manter pin de algoritmo. Revisar todas as chamadas semelhantes na versão XP.
- **Regressão:** retorno 1, 0, -1, false, exceção, chave malformada, assinatura corrompida e token submetido pelo endpoint sintético. **Limite:** leitura estática confirma o tratamento incorreto, não a capacidade de forçar -1 em uma implantação real. Teste isolado em PHP 8.5.4/OpenSSL 3.5.5 com RSA 2048 sintético: assinatura correta retornou 1; três assinaturas inválidas (mesmo comprimento, curta e longa) retornaram 0. O teste de conversão booleana do inteiro -1 resultou true. Não foi produzido retorno -1 por OpenSSL com essas entradas, nem executado o plugin.

### SEC-07 — Proteção de transação OIDC insuficiente

- **Média · Confirmado no código analisado.** CWE-330, CWE-352, CWE-294. OWASP A07/A06. ASVS 5.0.0 10.2.1, 10.5.1 (L2).
- **Local e evidência:** `aad-sso-wordpress.php:238-253, 506-509, 668-685`; `AuthorizationHelper.php:20-35, 47-59, 139-144`. Uma única chave em sessão armazena o identificador compartilhado por state e nonce; comparações não estritas, erro revela state esperado e não consta consumo/TTL no callback. Fallback de GUID usa PRNG sem propriedade criptográfica demonstrada. Não há PKCE na construção do authorize/token request. [Fluxo](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php), [helper](https://github.com/psignoret/aad-sso-wordpress/blob/master/AuthorizationHelper.php).
- **Entrada/fronteira:** navegador → callback, código e state; nonce do IdP. **Pré-condições:** acesso à transação da vítima, vazamento/predição do identificador ou injeção de código compatível; authorization code de uso único, secret e nonce dificultam replay simples. A implementação nativa de GUID pode variar.
- **Impacto:** enfraquecimento de login CSRF, proteção contra replay e injeção de código; sobrescrita de transações em abas paralelas provoca falhas.
- **Mitigação:** state/nonce distintos, CSPRNG, registro por transação com TTL curto e consumo atômico inclusive em erro, vincular navegador e client, PKCE S256 para code flow segundo RFC 9700, validação de tipo, comparação segura e mensagens genéricas.
- **Regressão:** state ausente, array, incorreto, expirado, múltiplas abas, callback repetido, code verifier errado e sessão divergente. **Limite:** não se demonstrou CSRF/replay remoto eficaz ou fixation de cookie WordPress.

### SEC-08 — Atualização pública do cache de discovery

- **Média · Confirmado no código analisado.** CWE-770. OWASP A06/A10.
- **Local e evidência:** `Settings.php:196-231` carrega discovery em toda inicialização se o transient está ausente ou baseado na simples presença de `aadsso_reload_openid_config` em GET. Requisita URL externa e grava JSON por uma hora, sem validação de status/esquema demonstrada ou lock de concorrência. O bootstrap ocorre em `aad-sso-wordpress.php:688-690`, antes da verificação de configuração do plugin. [Settings](https://github.com/psignoret/aad-sso-wordpress/blob/master/Settings.php#L195-L232).
- **Entrada/fronteira:** GET público que atinge PHP → WordPress HTTP API → cache compartilhado. **Pré-condições:** plugin ativo, requisições atingem origin, ausência de limitação externa suficiente.
- **Impacto:** aumento de tráfego de saída, latência e concorrência; metadados inválidos/indisponíveis podem prejudicar login. A URL vem de configuração, logo o parâmetro não demonstra SSRF arbitrário sozinho.
- **Mitigação:** atualização por tarefa protegida/administrador, cache com lock, chave por issuer/ambiente, validação de resposta e política limitada de último conjunto conhecido válido, métricas e backoff. Não aceitar autorização expirada por causa do cache.
- **Regressão:** requisições anônimas com parâmetro não disparam I/O; expiração simultânea, 429, timeout, JSON parcial, chaves rotacionadas. **Limite:** volume e impacto mensurável em VIP precisam de teste.

### SEC-09 — Confiança excessiva em configuração e metadados remotos

- **Média · Dependente de configuração.** CWE-918, CWE-346. OWASP A01/A02/A08. ASVS 5.0.0 9.1.3 (L1), 10.5.3 (L2).
- **Local e evidência:** `Settings.php:116-144, 200-231, 241-270` carrega opções locais, lê JSON de endpoint configurável, incorpora qualquer propriedade existente na classe, incluindo token endpoint/secret/settings, sem discriminar chaves de metadata. `SettingsPage.php::sanitize_settings` (linhas web L2310-L2337) trata URL como texto. `AuthorizationHelper.php:71-73, 105-129` envia secret e consulta JWKS nos endpoints assim carregados. `GraphHelper.php:18-28, 69-83, 106-114` usa destino configurado e cabeçalho de autorização. [Settings](https://github.com/psignoret/aad-sso-wordpress/blob/master/Settings.php), [admin](https://github.com/psignoret/aad-sso-wordpress/blob/master/SettingsPage.php).
- **Entrada/fronteira:** configuração administrativa e dados de discovery remoto → endpoints, parâmetros de confiança e requisições autenticadas. **Pré-condições:** configuração indevida, alteração da opção, provedor/destino malicioso ou redirecionamento controlado; WP HTTP e infraestrutura podem impor restrições. A configuração legítima requer privilégios administrativos.
- **Impacto:** desvio de requisições, exposição de credenciais, SSRF condicional e aceitação de IdP incorreto. 
- **Mitigação:** configuração imutável por ambiente, allowlist de HTTPS/hosts/tenant, validar issuer exato e schema, separar configuração local de metadata, bloquear destinos privados e redirects fora de allowlist com WP HTTP API segura; JWKS por issuer/kid com refresh controlado.
- **Regressão:** endpoint interno, redirect indevido, metadata com issuer divergente, tentativa de sobrescrever client_id/secret/role_map, rollover e falha de JWKS. **Limite:** nenhuma requisição a destinos externos foi realizada para testar exploração.

### SEC-10 — Dados de identidade e respostas de API em logs

- **Média · Confirmado no código analisado.** CWE-532, CWE-209. OWASP A09/A02.
- **Local e evidência:** `aad-sso-wordpress.php:268-269, 293-309, 617-651` registra iss/oid, claims decodificadas e associação de grupos; chama a ação `aadsso_debug_log` antes de verificar debug/nível. `GraphHelper.php:75-76, 92-98` passa payload e cabeçalhos/corpo de resposta ao debug. [Plugin](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php#L616-L652), [Graph](https://github.com/psignoret/aad-sso-wordpress/blob/master/GraphHelper.php#L68-L98).
- **Entrada/fronteira:** IdP/Graph e usuário → logger → listeners externos, armazenamento de logs. **Pré-condições:** listener instalado ou debug suficientemente alto, acesso indevido ou retenção excessiva de logs.
- **Impacto:** exposição de PII, grupos, detalhes internos e possíveis dados sensíveis de respostas. Token bruto não foi observado nesse caminho específico.
- **Mitigação:** mensagens estruturadas, allowlist de campos, correlação opaca, redaction antes do hook, acesso/retention e alertas. Nenhum segredo, claim integral, PII desnecessária, token ou payload de resposta em logs.
- **Regressão:** capturar logs e hook com debug ativo/inativo e respostas sintéticas contendo marcadores secretos; verificar ausência dos marcadores e presença de códigos de evento. **Limite:** pipeline e listeners reais desconhecidos.

### SEC-11 — Segredos e tokens persistidos em configurações e sessões

- **Média · Confirmado no código analisado.** CWE-312, CWE-522. OWASP A02/A04.
- **Local e evidência:** `Settings.php:19-23, 200-201` e `SettingsPage.php::sanitize_settings/client_secret_callback` (linhas web L2310-L2337, L2594-L2604) mantêm client_secret nas opções e o renderizam como campo textual; `AuthorizationHelper.php:83-88` mantém access token em sessão PHP. `aad-sso-wordpress.php:584-588` contém helper de dump de sessão e opções, com chamadas de debug comentadas nas linhas 47-49. [Admin](https://github.com/psignoret/aad-sso-wordpress/blob/master/SettingsPage.php), [Token](https://github.com/psignoret/aad-sso-wordpress/blob/master/AuthorizationHelper.php#L70-L89).
- **Entrada/fronteira:** credencial administrativa e token back-channel → options DB, cache/sessão, interface e backups. **Pré-condições:** acesso a backups/opções/admin/sessão ou habilitação/exposição de debug por código adicional.
- **Impacto:** ampliação da superfície de exposição do secret de aplicação e bearer tokens. 
- **Mitigação:** gerência de secrets por ambiente, rotação, exposição mínima, credencial de cliente forte quando suportada, token efêmero e descarte após uso, controlar acesso a backups. Remover dumps e mascarar configuração. [VIP envvars](https://docs.wpvip.com/infrastructure/environments/manage-environment-variables/).
- **Regressão:** inspeção de HTML, opções persistidas, sessão após login, eventos e dumps com valores falsos; rotação sem indisponibilidade injustificada. **Limite:** nenhum segredo real foi consultado. O helper de dump não é um endpoint público demonstrado.

### SEC-12 — Biblioteca incorporada sem proveniência versionada demonstrável

- **Média · Provável.** CWE-1104. OWASP A03.
- **Local e evidência:** `aad-sso-wordpress.php:24-32`, `lib/php-jwt/composer.json` (L325-L343 web), `lib/php-jwt/src/JWT.php` (L980 e L1093 web). Dependência incluída manualmente, namespace modificado, manifest legado e ausência de versão exata verificável. Há advisories upstream do pacote, com diferentes condições. [Inventário](DEPENDENCY_INVENTORY.md).
- **Entrada/fronteira:** artefato distribuído → dependência de segurança → validação de tokens. **Pré-condições:** versão/fork afetado e uso do caminho vulnerável; cadeia de atualização sem controle.
- **Impacto:** falhas herdadas, dificuldade de detectar e remediar vulnerabilidades e incompatibilidades. Não foi atribuída CVE ao plugin a partir do nome da biblioteca.
- **Mitigação:** identificar origem por diff/hash; usar dependências mantidas fixadas e auditadas, SBOM, proveniência e processo de correção. Evitar conflito de versões entre plugins.
- **Regressão:** verificar instalação reprodutível, relatório de advisories incluindo cópias vendorizadas, matriz PHP e assinatura/verificação com chaves inválidas. **Limite:** sem checkout não há hash, Composer Audit ou identificação exata.

### SEC-13 — Operações administrativas de reset/migração baseadas em nonce

- **Baixa · Defense-in-depth.** CWE-862, CWE-352. OWASP A01. ASVS V8 (referência de capítulo).
- **Local e evidência:** `SettingsPage.php::maybe_reset_settings/maybe_migrate_settings` (linhas web L1780-L1783, L1821-L1837, L1844-L1914) registradas em admin_init; verificam nonce, mas não capacidade no handler. Migração chama update_option e potencialmente unlink do caminho legado. Menu usa manage_options (L1992-L2000). Nonces WordPress são vinculados à sessão e ação; a página restrita limita sua obtenção. [Código](https://github.com/psignoret/aad-sso-wordpress/blob/master/SettingsPage.php).
- **Entrada/fronteira:** GET em contexto wp-admin → alteração persistente da configuração/arquivo. **Pré-condições:** nonce válido da sessão apropriada, ou outra forma de obtê-lo, e no caso da migração constante/caminho definidos.
- **Impacto:** configuração apagada ou alterada, potencial indisponibilidade. Não demonstrado que um usuário de baixa permissão consegue nonce válido.
- **Mitigação:** POST com capability explícita, nonce e término após redirect; validação de schema, transação lógica de migração antes de remover fonte, auditoria e rollback. [WordPress Nonces](https://developer.wordpress.org/apis/security/nonces/).
- **Regressão:** subscriber/editor, admin sem nonce, nonce de outra sessão, GET, JSON inválido sem apagar fonte, admin autorizado. **Limite:** ausência de capability explícita é lacuna de defesa, sem demonstração de CSRF administrativo bem-sucedido.

## 4. Cobertura de hipóteses e controles existentes

| Hipótese solicitada | Resultado da leitura / teste pendente |
|---|---|
| Bypass, ATO, privilégio, broken access control | SEC-01 a SEC-06. Fallback local é documentado, não bypass de senha por si só. |
| CSRF login/admin, replay, fixation, hijacking | SEC-02, SEC-07, SEC-13. Core mantém sua própria sessão, configuração de cookies e rotação a verificar. Fixation/hijacking concreto não demonstrado. |
| Issuer, audience, tenant, subject, tempo e crypto | SEC-05/06. RS256 allowlist presente; token com exp passado é rejeitado quando claim presente. |
| JWKS rollover | Helper busca JWKS em cada validação e tenta todos x5c. Pode acompanhar rollover, mas sem cache/kid aplicado, schema ou estratégia de indisponibilidade (SEC-08/09). |
| Redirect aberto / XSS | redirect_to salvo cru e retornado por login_redirect (arquivo principal 164-193); core wp-login normalmente aplica wp_safe_redirect, exigindo teste de outros consumidores. URLs do IdP renderizadas em href sem escaping final (599-609), entrada primariamente config. Mensagens de erro usam GET e descrição da resposta (345-352); rastrear até saída core e escaping efetivo. Nenhum XSS ou open redirect explorável foi confirmado. |
| SSRF / cache / concorrência | SEC-08/09; nenhuma entrada anônima que defina diretamente host identificada. Limites VIP/WP a testar. |
| Segredos/PII e logs | SEC-10/11. Debug padrão falso, mas ação de log incondicional. |
| Configuração, autorização administrativa, dependências | SEC-03/04/09/12/13; Settings API e capability do menu presentes. |
| Erros e fail-closed | Falha Graph explicitamente rejeita error/resposta sem value (277-315). Verificar HTTP status/tipos, resposta não JSON, erro Throwable em PHP moderno e vazio JWKS (pode tentar lançar null). SEC-05/06/08. |
| Injeção SQL/arquivo/RCE | Uso de APIs WP para busca e criação. Migração file_get_contents/unlink usa constante, sem path controlado por GET na evidência lida. Sem evidência de SQLi/RCE. |
| Disponibilidade e observabilidade | Limites de grupo, chamadas síncronas e estado residual requerem teste. Logs existentes sem métricas de revogação. |

Top 10:2025 revisado por categoria: A01 controle de acesso (SEC-01 a 04, 09, 13); A02 configuração (03, 09, 11); A03 supply chain (12); A04 criptografia (06, 11); A05 injeção (hipóteses acima, pendente sinks WordPress); A06 design (02, 04, 07, 08); A07 autenticação (01, 03, 05, 07); A08 integridade (05, 09); A09 logs (10); A10 condições excepcionais (06, 08). Sem atestado de ausência de falhas nas categorias sem evidência.

## 5. Próximas verificações

Priorizar checkout por SHA, versão XP saneada e diff; validar o caminho SEC-06 com material sintético, e SEC-01 a 04 com WordPress local e dois projetos/tenants simulados. Rever todos os templates, API core da versão alvo, dependências e configurações de PHP, plugins, VIP e Entra. Executar PHPCS VIP/WPCS, PHPStan, análise de dependências e testes negativos apenas em ambiente autorizado. Selecionar L3 ASVS 10.2.3 (escopos mínimos) e 7.5.3 (validação adicional em operações sensíveis) para os controles administrativos/revogação. Matriz completa por requisito e evidência deve acompanhar o estágio de arquitetura/validação; se SAML for escolhido, incluir validação específica do XML e assertions.
