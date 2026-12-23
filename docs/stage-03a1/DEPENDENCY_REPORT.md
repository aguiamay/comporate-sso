# Dependências e cadeia de fornecimento

23/12/2026. Resolução Composer com `config.platform.php = 8.3.0`, PHP real 8.4.20. O lock fixa facile-it 1.2.0 (restrição ~1.2.0 evita warning da validação estrita; atualizar somente mediante revisão). Seleção experimental condicional do Stage 03.A preservada. Nyholm PSR-7 e Symfony HTTP client 7.4 satisfazem contratos PSR-17/18 e são escolhidos explicitamente; um transporte WP apropriado permanece gate. Plugin Composer php-http/discovery desabilitado, installer PHPCS explicitamente permitido.

Composer update --no-install --no-plugins --no-scripts, validate --strict, audit --locked, show --locked --tree e check-platform-reqs --lock executados com êxito. Audit não encontrou advisories conhecidos na consulta. PHP 8.3 é comprovado na resolução de restrições, execução adicional em PHP 8.3.30 real confirmou requisitos de plataforma, lint e testes Unit/Contract.

## Inventário do lock

### Runtime (26)

| Pacote | Versão | Licença declarada |
|---|---|---|
| brick/math | 1.0.0 | MIT |
| facile-it/php-jose-verifier | 1.0.2 | MIT |
| facile-it/php-openid-client | 1.2.0 | MIT |
| nyholm/psr7 | 1.8.3 | MIT |
| php-http/discovery | 1.22.0 | MIT |
| psr/clock | 1.0.0 | MIT |
| psr/container | 2.0.2 | MIT |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psr/http-server-handler | 1.0.2 | MIT |
| psr/http-server-middleware | 1.0.2 | MIT |
| psr/log | 3.0.2 | MIT |
| psr/simple-cache | 3.0.0 | MIT |
| spomky-labs/aes-key-wrap | v7.0.1 | MIT |
| spomky-labs/base64url | v2.0.4 | MIT |
| spomky-labs/pki-framework | 1.6.4 | MIT |
| symfony/deprecation-contracts | v3.8.1 | MIT |
| symfony/http-client | v7.4.27 | MIT |
| symfony/http-client-contracts | v3.8.1 | MIT |
| symfony/polyfill-mbstring | v1.44.1 | MIT |
| symfony/polyfill-php83 | v1.44.1 | MIT |
| symfony/service-contracts | v3.8.1 | MIT |
| web-token/jwt-library | 4.3.1 | MIT |
| web-token/jwt-rsa15 | 4.3.1 | MIT |
| web-token/jwt-unsecured | 4.3.1 | MIT |

### Desenvolvimento (35)

| Pacote | Versão | Licença declarada |
|---|---|---|
| automattic/vipwpcs | 3.1.0 | MIT |
| dealerdirect/phpcodesniffer-composer-installer | v1.2.1 | MIT |
| nikic/php-parser | v5.10.0 | BSD-3-Clause |
| phar-io/manifest | 2.0.4 | BSD-3-Clause |
| phar-io/version | 3.2.1 | BSD-3-Clause |
| phpcompatibility/php-compatibility | 9.3.5 | LGPL-3.0-or-later |
| phpcompatibility/phpcompatibility-paragonie | 1.3.4 | LGPL-3.0-or-later |
| phpcompatibility/phpcompatibility-wp | 2.1.8 | LGPL-3.0-or-later |
| phpcsstandards/phpcsextra | 1.5.1 | LGPL-3.0-or-later |
| phpcsstandards/phpcsutils | 1.2.3 | LGPL-3.0-or-later |
| phpstan/phpstan | 2.4.1 | MIT |
| phpunit/php-code-coverage | 12.5.10 | BSD-3-Clause |
| phpunit/php-file-iterator | 6.0.2 | BSD-3-Clause |
| phpunit/php-invoker | 6.0.0 | BSD-3-Clause |
| phpunit/php-text-template | 5.0.1 | BSD-3-Clause |
| phpunit/php-timer | 8.0.0 | BSD-3-Clause |
| phpunit/phpunit | 12.5.50 | BSD-3-Clause |
| sebastian/cli-parser | 4.2.1 | BSD-3-Clause |
| sebastian/comparator | 7.1.9 | BSD-3-Clause |
| sebastian/complexity | 5.0.1 | BSD-3-Clause |
| sebastian/diff | 7.0.2 | BSD-3-Clause |
| sebastian/environment | 8.1.2 | BSD-3-Clause |
| sebastian/exporter | 7.0.3 | BSD-3-Clause |
| sebastian/global-state | 8.0.3 | BSD-3-Clause |
| sebastian/lines-of-code | 4.0.1 | BSD-3-Clause |
| sebastian/object-enumerator | 7.0.0 | BSD-3-Clause |
| sebastian/object-reflector | 5.0.0 | BSD-3-Clause |
| sebastian/recursion-context | 7.0.1 | BSD-3-Clause |
| sebastian/type | 6.0.4 | BSD-3-Clause |
| sebastian/version | 6.0.2 | BSD-3-Clause |
| sirbrillig/phpcs-variable-analysis | v2.13.0 | BSD-2-Clause |
| squizlabs/php_codesniffer | 3.13.6 | BSD-3-Clause |
| staabm/side-effects-detector | 1.0.6 | MIT |
| theseer/tokenizer | 2.0.1 | BSD-3-Clause |
| wp-coding-standards/wpcs | 3.4.1 | MIT |

## Findings e gates

- `web-token/jwt-unsecured` e `web-token/jwt-rsa15` são dependências transitivas obrigatórias de jwt-library 4.3.1 e possuem licença MIT. Sua presença não autoriza algoritmos inseguros. A POC deve impor política explícita de algoritmos permitidos e testar rejeição de tokens sem assinatura e algoritmos indevidos; nenhuma validação de token foi implementada neste stage.
- Verificar comparação de state, consumo único, nonce, assinatura, issuer, audience, claims temporais, PKCE S256 e autenticação confidencial, incluindo cenários de falha do Stage 02. O carregamento de classes não prova conformidade OIDC.
- Auditoria de advisories é pontual; revisar lock, SBOM, licenças e dependências em cada release. Licença final do produto e homologação VIP pendentes.
- PHPCompatibilityWP estável 2.1.8 depende da linha PHPCompatibility 9.3.5, compatível com PHPCS 3.13.6, mas cobertura de recursos recentes PHP 8.3 é limitada. A linha 10 em desenvolvimento exige PHPCS 4, incompatível com WPCS/VIPCS atuais. Manter matriz real PHP 8.3/8.4 como gate.
