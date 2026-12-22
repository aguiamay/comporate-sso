# Stage 00 — Avaliação WordPress VIP

**Data:** 21/12/2026. Evidência upstream 0.7.2, revalidada localmente no Stage 00.A, e informações do ticket fornecidas no prompt. Código customizado da XP não disponível. Riscos do upstream não comprovam vulnerabilidades ou incompatibilidades específicas da instalação em produção. PHP lint local passou em 12/12 arquivos. PHPCS/VIPCS/WPCS não estavam disponíveis e não houve teste em VIP.

## 1. Evidências do suporte e documentação

| Informação fornecida pelo suporte | Documentação pública / consequência |
|---|---|
| Nenhuma lista de plugins SSO pré-aprovados | Confirmado. Avaliar manutenção, código, vulnerabilidades, testes e adequação antes de produção. [Plugins de terceiros](https://docs.wpvip.com/plugins/third-party-plugins/). |
| Documentação VIP contempla SAML | Documento vigente declara suporte a SAML para login WordPress, além de Jetpack SSO, e ausência de suporte a outras tecnologias SSO. Custom OIDC pode ser tecnicamente viável em PHP/WP, mas exige resposta formal VIP sobre suporte operacional e condições. [SSO VIP](https://docs.wpvip.com/security-controls/wordpress/sso/). |
| Contas locais | A documentação requer capacidade de criar contas locais. Avaliar pré-criação aprovada e provisionamento controlado compatíveis com a exigência. |
| Acesso VIP Support | Fornecer mecanismo de acesso quando SSO está ativo. Se obrigatório, fluxo de suporte via exceção controlada. VIP exemplifica verificação de proxy por is_proxied_request(). Não tratar parâmetro público como autorização. |
| Jetpack/XML-RPC | Se toda aplicação exigir SSO, manter chamadas necessárias ao Jetpack. Não desabilitar 2FA/XML-RPC indiscriminadamente; revisar configuração Elevated Security, MFA e acesso de suporte com VIP. |
| Último tag 0.7.0, outubro/2019, fork Version: 999 e Azure AD Graph | Release pública confirma migração para Microsoft Graph; encerramento de acesso estendido Azure AD Graph em 31/08/2025 confirmado pela Microsoft. Código real XP não examinado. [Release](https://github.com/psignoret/aad-sso-wordpress/releases), [Microsoft](https://learn.microsoft.com/en-us/graph/migrate-azure-ad-graph-overview). |

O suporte de plataforma, a adequação ao padrão de código e a possibilidade técnica de rodar um plugin são dimensões distintas. Decisão entre SAML e OIDC permanece aberta.

## 2. Matriz técnica

| Área | Observação no upstream | Impacto e requisito a testar |
|---|---|---|
| WPCS e VIPCS | Acesso direto a superglobais, $_REQUEST, escaping irregular, singleton/global state, sessão PHP, chamadas remotas síncronas e migração por file_get_contents/unlink. | Candidatos a warnings/erros. Rodar PHPCS real WordPress e WordPress-VIP-Go; avaliar exceções justificadas. Não atribuir resultado sem scan. [VIP PHPCS](https://docs.wpvip.com/php_codesniffer/run-against-code/), [warnings](https://docs.wpvip.com/php_codesniffer/warnings/). |
| APIs core | Usa options/transient, HTTP API, WP_User, Settings API, hooks, WP_Error. | Reutilizar mecanismos WordPress, validar escaping contextual, nonce + capability, safe redirect, safe HTTP. |
| Object cache e transients | Discovery em transient fixo, TTL 3600s, refresh GET público, limpeza na troca de endpoint em sanitize_settings. | Isolar por ambiente/site/issuer, garantir última metadata válida dentro de janela, lock anti-stampede, falhas e observabilidade; transients podem evaporar antes do TTL. Revogação deve usar estado durável coerente. [Object cache](https://docs.wpvip.com/caching/object-cache/). |
| Page cache | Sessão PHP iniciada em login_init mesmo quando login local. | VIP permite sessões efêmeras apoiadas por Memcached; cookie de sessão faz bypass do page cache. Escopo curto/path limitado e eliminação após transação. Testar callback, login/redirect sem cache compartilhado, HTML protegido, hit rate e fluxos públicos. [PHP sessions](https://docs.wpvip.com/wordpress-on-vip/php/php-sessions/), [Page cache](https://docs.wpvip.com/caching/page-cache/). |
| Sessões WordPress | Sem revogação central observada; sessão PHP é independente. | Validar política de duração VIP, `WP_Session_Tokens`, invalidação em todos nós, Application Passwords; MFA e continuação de tráfego público. [VIP session time](https://docs.wpvip.com/security-controls/wordpress/session-time/). |
| HTTP externo | Token endpoint, discovery, JWKS e Graph via WP HTTP API. Discovery pode ocorrer em qualquer request, sem lock, JWKS em cada login. | Timeout explícito, TLS, allowlist, redirects seguros, esquema/status/size, retries controlados. Cache de metadata/chaves apropriado, evitar cache de token ou decisão positiva além do prazo. Medir p95, 429 e impacto. [VIP Remote data](https://docs.wpvip.com/databases/optimize-queries/retrieving-remote-data/). |
| Segredos | Client secret armazenado como option e exposto a admin; token em sessão. | Injetar secrets/credenciais e flags via configuração de ambiente suportada, distintos por aplicação e ambiente, rotação e minimização. [VIP envvars](https://docs.wpvip.com/infrastructure/environments/manage-environment-variables/). |
| Múltiplas instâncias | Estado PHP session e transients; map/roles gravados no DB; ações concorrentes sem coordenação demonstrada. | Testar callback em nó diferente, replay, expiração, revogação concorrente, coerência de cache. Não depender de sticky session ou filesystem local persistente. |
| Multisite | get_option/get_transient por site, WP_User e roles dependem do site; bootstrap não mostra tratamento de switch_to_blog/super admin. | Definir escopo de configuração e vínculo por rede/site, autorização por site, impedir promoção a super admin e garantir revogação em todos sites. Testar ativação/rede, role distinta, usuário compartilhado, uninstall. |
| WP-Cron | Sem cron/sync do legado observado. | VIP usa Cron Control. Avaliar jobs idempotentes, locking, backlog, execução sem tráfego, timeout e monitoramento. Medir SLO, usar mecanismo central se necessário. [VIP WP-Cron](https://docs.wpvip.com/wordpress-on-vip/cron-control/). |
| Suporte/anti-lockout | GET aadsso_no_redirect permite formulário local. | Exceção dedicada e autenticada, proxy validado se aprovado, credencial/MFA/segregação/auditoria. Bloqueio de corp não deve ser contornado. |
| Jetpack, REST, XML-RPC | Sem bloqueio específico no upstream lido. | Definir matriz de endpoints e perfis; conservar chamadas Jetpack necessárias; credenciais corp revogadas negadas em qualquer canal. |
| Outros plugins/fluxos | Filtro authenticate prioridade 1, redirection no login. | Avaliar ordem de filtros, WP_Error sobrescrito, uso de APIs/políticas por outros plugins, clientes/assinantes, contas externas e suporte. |
| Runtime PHP/WP | Metadados antigos, sem teste moderno. | Consolidar versões alvo reais suportadas. CI, lint, PHPCS PHPCompatibility/VIP e testes de integração sob configurações representativas. |

As evidências nas [fontes do upstream](LEGACY_FUNCTIONAL_INVENTORY.md) foram analisadas sem acesso ao ambiente VIP. A matriz define hipóteses de compatibilidade e requisitos de teste.

## 3. Critérios de aceite para alternativa futura

- Obter confirmação explícita VIP para protocolo, fluxo de suporte, 2FA e XML-RPC/Jetpack, escopo de SSO e modelo de segredos/CI. Discutir OIDC custom se for candidato, com responsabilidade por manutenção e incidente.
- Code review com PHPCS WPCS/WordPress-VIP-Go nas versões alvo, justificativas pontuais, sem erros bloqueantes. Medir disponibilidade, latência, page cache e recursos no lab/staging autorizado.
- Provar login/retorno/erro, bloqueio manual/central, duas sessões, multi-nó, cache eviction/rotation, cron sem tráfego, rollback e isolamento de fluxos.
- Provar que WP_User é preservado e criado somente quando autorizado. Testar usuário com múltiplos sites, admin/editor, mapeamentos conflitantes, convidado, conta de serviço, suporte VIP e Jetpack.
- Fail-closed para estado inválido, cache expirado, segredo rotacionado e identidade bloqueada; procedimento break-glass verificado.
- Distribuição central e versionada com configurações por ambiente, visibilidade das versões implantadas, updates de segurança, rollout progressivo e rollback compatível com estado de vínculos/revogação.

## 4. Questões VIP para decisão

Confirmar posição sobre OIDC em custom plugin e diferença de suporte SAML, requisitos de code review e plataforma, método autorizado para conta local de suporte, proxy/2FA/XML-RPC, allowlist de endpoints, runtime cache/multisite, WP-Cron/Cron Control e alternativa externa para emergência. Ver [Open Questions](OPEN_QUESTIONS.md).
