# Stage 02 — Triagem de biblioteca OIDC e dependências

**Data:** 22/12/2026. Destaque: seleção ainda pendente, baseada em documentação de pacote/repositório, não em checkout auditado nem teste. A POC deve testar a edição estável exata e selecionar uma biblioteca que implemente integralmente o perfil exigido. Não construir cliente OIDC próprio a partir de uma biblioteca JWT isolada. Não adotar versão com advisories aplicáveis sem mitigação aprovada.

## 1. Shortlist revisada

| Critério | facile-it/php-openid-client | jumbojett/openid-connect-php |
|---|---|---|
| Release observada | 1.2.0, publicada 21/12/2026 no Packagist (Stage 01 havia observado 1.1.1) | v1.0.2, publicada 13/09/2024 no Packagist observado Stage 01 |
| Licença listada | MIT no GitHub | Apache-2.0 no Packagist/repo |
| Runtime declarado | PHP ^8.2, dependências PSR HTTP, JOSE verifier, web-token/jwt-library e outras | PHP ≥7.0 no manifesto observado, cURL, JSON, phpseclib; README e versão efetiva a conciliar |
| OIDC | README lista cliente completo, authorization code, discovery, ID tokens e client auth | README cliente minimalista, exemplos de OIDC |
| PKCE S256 | **Pendente:** não encontrei PKCE explicitamente no README consultado. Não declarar ausente nem presente por inferência | README documenta configuração S256; integração, transação e variante cliente confidencial a validar |
| Testabilidade | Builders e contratos PSR oferecem caminho promissor para injection/HTTP isolado | Interface simples, mas integração cURL/estado interno pode exigir wrapper e revisão; não presumir incompatibilidade |
| Estado | README mostra middleware opcional de cookie e PSR cache; validar consumo único e persistência adequada | Estado interno/sessão precisa revisar em versão pinada; evitar sessão global/performance VIP |
| Supply chain | Release recente, muitas transitivas; verificar mudanças de 1.2.0, conformance e CVEs exatos, não automaticamente preferir release recém-publicada | Publicação estável mais antiga observada; verificar manutenção e CVEs/dependências atuais, não presumir abandono |
| Resultado | Investigar primeiro por encaixe de DI/PSR; **gate PKCE não fechado** | Investigar em paralelo lógico na POC, opção concreta de reserva |

Fontes: [facile-it Packagist](https://packagist.org/packages/facile-it/php-openid-client), [facile-it README/repo](https://github.com/facile-it/php-openid-client), [jumbojett Packagist](https://packagist.org/packages/jumbojett/openid-connect-php), [jumbojett README](https://github.com/jumbojett/OpenID-Connect-PHP), consultadas 22/12/2026 (release jumbojett registrada na consulta Stage 01). Listagem de advisories, números de instalação, estrelas e existência de testes não comprovam segurança. A versão mais recente observada foi alterada entre estágios; fixar versão após verificação independente de estabilidade/compatibilidade, nunca presumir autenticidade por cache de busca.

## 2. Gates obrigatórios antes de fixar a biblioteca

- Licença e versão estável verificadas, manutenção e política/advisories revisados; Composer lock, SBOM, dependências transitivas e requisitos PHP/extensões. Revisar a mudança recente quando da fixação.
- Perfil Authorization Code + PKCE S256 em cliente confidencial de servidor, state/nonce e transação vinculada a escopo/browser, consumo único, redirect URI préconfigurada.
- Validação completa de ID Token e identidade: assinatura, algoritmo/tipo de chave, issuer, audience, tempo, nonce e subject/tenant/oid conforme integração Entra. Resultado de erro nega; nenhuma configuração permissiva que dispense autenticação.
- Discovery/JWKS limitado a origem aprovada, timeouts, rotação/caching e validação; não resolver endpoint arbitrário fornecido por browser ou claim.
- Possibilidade de integração testável com HTTP e persistência WordPress, sem recriar validação, sem desabilitar verificações do fornecedor e sem dependência de filesystem persistente.
- Tratamento de segredos e armazenamento mínimo de tokens; não usar access/refresh token se não necessário; avaliar estratégia de client auth compatível e preferida pela plataforma (credencial de laboratório durante POC, sem valor real em código).
- Fluxo de decisão e payload de erro controlados, sem divulgar tokens. Verificar biblioteca e adaptador em laboratório com fixtures positivas e negativas de contrato, rotação, indisponibilidade e paralelo.
- Ferramentas de análise e revisão do código de integração e da distribuição. Confirmar compatibilidade PHP/WP, conflito de autoload, extensions e API HTTP com VIP. Não declarar que PSR ou cURL automaticamente atendem/violam VIP.

Caso uma biblioteca não atenda o perfil com segurança usando suas APIs documentadas, descartar; testar outra candidata ou reabrir ADR de protocolo. Um pacote de OAuth genérico ou biblioteca JWT isolada não substitui o cliente OIDC completo. POC não exige baixar múltiplas libs em produção; ambiente local isolado e fixação de dependências por experimento.

## 3. Engenharia e cadeia de fornecimento

Composer autoload PSR-4; runtime separado de dev; dependency graph documentado; versões e lock incluídos no build versionado. Avaliar namespace prefixing para vendor apenas quando conflito real ou requisito de distribuição, testar impacto de Composer runtime/discovery e licenças. Não empacotar tools de desenvolvimento em release. Auditar código próprio e pacote incluído, não somente composer audit (dep vendorizada manual pode ficar fora). Evitar scripts/plugins Composer não revisados. CI: PHP lint, PHPCompatibilityWP/WPCS/VIPCS, PHPStan no nível acordado, PHPUnit como base ou Pest compatível, testes de contrato, integração e regressão, SCA/advisories, SBOM, secret scan, revisão de diff e lock. Falhas bloqueantes e findings altos/críticos sem tratamento formal impedem adoção.

Ferramentas propostas não instaladas/testadas nesta etapa. Revisar PHPCS/WPCS/VIPCS conforme versão WP/PHP real; [PHP VIP](https://docs.wpvip.com/wordpress-on-vip/php/), [PHPCS VIP](https://docs.wpvip.com/vip-code-analysis-bot/phpcs-analysis/). [ASVS](https://asvs.owasp.org/) baseline de verificação, não certificação. [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html) e [Entra auth code](https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow) fundamentam o perfil.
