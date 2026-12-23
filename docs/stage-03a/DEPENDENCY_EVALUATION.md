# Avaliação de dependências OIDC — 23/12/2026

Consulta direta ao Packagist JSON e código público em tags. A versão 1.2.0 do facile-it registrada no Stage 02 foi confirmada pelo endpoint de metadados, embora o índice de busca web ainda mostrasse 1.1.1. Revisão documental, sem execução da biblioteca.

| Critério | facile-it/php-openid-client 1.2.0 | jumbojett/openid-connect-php v1.0.2 |
|---|---|---|
| Licença | MIT | Apache-2.0 |
| Referência | f870c8d2ae7b51554a633ea180822695e1b23cf9 | f327e7eb0626d55ddb6abc7b7c9e6ad3af4e5d51 |
| PHP declarado | ^8.2 | >=7.0; README indica >=7.2 |
| Manutenção | release dezembro/2026, ativa | estável setembro/2024; changelog de master possui correções posteriores |
| PKCE | AuthRequest recebe challenge/método, AuthSession guarda verifier e AuthorizationService::fetchToken envia verifier | código gera challenge quando método consta no discovery, envia verifier e mantém autenticação confidencial se segredo presente |
| Transação | parâmetros state/nonce opcionais; callback não mostra comparação explícita do state nem consumo atômico; chamador precisa garantir ambos | authenticate e métodos de sessão internos; sessão global padrão, avaliar substituição e concorrência |
| ID token | IdTokenVerifierBuilder delega ao php-jose-verifier, com JWKS, nonce, tolerância e opção AAD; token ausente pode retornar TokenSet, exigência explícita no adaptador | métodos verifyJWTSignature e verifyJWTClaims; validar todas as condições e falhas em contrato |
| Transporte | PSR-18 injetável no serviço/cliente; PSR-17 para requisições, caminho para WP HTTP API | fetchURL protegido usa curl_init; exige adaptação por subclasse ou mudança de biblioteca |
| Dependências | PSR, discovery, JOSE verifier ^1.0.2, jwt-library ^4.3, AES key wrap ^7, polyfill; JOSE traz Nyholm PSR-7, Symfony HTTP client, clock/cache PSR, base64url | phpseclib ^3.0.7, ext-curl e ext-json; transitivas resolvidas por Composer futuramente |
| Advisories diretos | API Packagist retornou [] | API Packagist retornou [] |
| Testes/interfaces | serviços e builders injetáveis, verificador por interface; isolamento via doubles | pontos protegidos permitem substituir transporte/sessão, acoplamento maior ao fluxo monolítico |
| Compatibilidade WP/VIP | plausível com adapter PSR-18 usando WP HTTP API, ainda sem teste | plausível somente se transporte e estado forem adequados e testados |

Fontes: [facile-it Packagist](https://packagist.org/packages/facile-it/php-openid-client), [manifesto JSON](https://repo.packagist.org/p2/facile-it/php-openid-client.json), [AuthRequest](https://github.com/facile-it/php-openid-client/blob/1.2.0/src/Authorization/AuthRequest.php), [AuthorizationService](https://github.com/facile-it/php-openid-client/blob/1.2.0/src/Service/AuthorizationService.php), [AuthSession](https://github.com/facile-it/php-openid-client/blob/1.2.0/src/Session/AuthSession.php), [IdTokenVerifierBuilder](https://github.com/facile-it/php-openid-client/blob/1.2.0/src/Token/IdTokenVerifierBuilder.php), [JOSE manifesto](https://repo.packagist.org/p2/facile-it/php-jose-verifier.json), [jumbojett Packagist](https://packagist.org/packages/jumbojett/openid-connect-php), [código v1.0.2](https://github.com/jumbojett/OpenID-Connect-PHP/blob/v1.0.2/src/OpenIDConnectClient.php), [changelog](https://github.com/jumbojett/OpenID-Connect-PHP/blob/master/CHANGELOG.md), [advisories Packagist](https://packagist.org/api/security-advisories/?packages[]=facile-it/php-openid-client&packages[]=jumbojett/openid-connect-php).

## Recomendação condicional

Investigar facile-it 1.2.0 primeiro por transporte injetável, separação de serviços e suporte explícito aos parâmetros PKCE no código. API permite transportar challenge e verifier, mas geração S256, integridade da transação, consumo único e comparação state permanecem responsabilidade de integração a verificar. Testar que cliente confidencial realmente envia autenticação e verifier, que token ausente/inválido nega, e que issuer/audience/sub/nonce/exp/assinatura/algoritmo/chave são exigidos pelo verificador selecionado. Verificar discovery/JWKS em origem allowlist, TLS, timeout, redirecionamento e rotação. Validar a API HTTP WordPress/VIP sem contornar verificadores. Jumbojett permanece reserva. Nenhum candidato fechado para adoção. Lock e auditoria transitiva, SBOM, licenças transitivas e conflito de autoload pendentes de autorização de instalação e resolução de dependências. Resultado vazio de advisories diretos não demonstra ausência de vulnerabilidades.
