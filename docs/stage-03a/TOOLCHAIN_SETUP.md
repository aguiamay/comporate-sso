# Ferramentas propostas

O repositório ainda contém documentação e laboratório, sem bootstrap PHP ou `src`. Conforme escopo deste stage, a configuração Composer e instalação de ferramentas ficam propostas para aceite. Executar no PHP 8.4 do DDEV, mantendo PHP 8.3 como target candidato. Metadados consultados em 23/12/2026 no endpoint JSON do Packagist.

| Ferramenta | Versão / restrição proposta | Justificativa |
|---|---|---|
| Composer | 2.9.7 disponível | PSR-4, lock, validação e audit integrados |
| PHPUnit | ^12.5 | compatível com PHP 8.3 e 8.4 a confirmar na resolução, framework base sem camada Pest |
| PHPCS | ^3.13.5 | compatível com dependências WPCS/VIPCS observadas; PHPCS 4 não satisfaz as restrições atuais |
| WPCS | 3.4.1 | padrões WP |
| VIPCS (`automattic/vipwpcs`) | 3.1.0 | padrões e restrições da plataforma VIP |
| PHPStan | ^2.4 | análise estática incremental; alvo inicial nível 5, aumentar conforme código |
| Composer installer PHPCS | 1.2.1 | registro de standards, autorizar plugin explicitamente após revisão |
| PHPCompatibilityWP | avaliar versão compatível com PHPCS 3 | verificar target PHP 8.3 |

PHPUnit 12 exige PHP 8.3. O host PHP 8.5 tem PCOV, mas o container não listou driver de cobertura. Cobertura opcional após aprovação. PSR-4 proposto `CorporateSso\\` → `src/` e `CorporateSso\\Tests\\` → `tests/`. Nome e namespace finais pendentes. Configurar ruleset WPCS + WordPress-VIP-Go e paths de código próprio, excluir vendor e docs históricos. PHPStan em src e testes com stubs WP quando necessários. PHPUnit para Unit, Contract e Integration com bootstrap WP separado.

## Comandos padronizados propostos

A partir do container, dentro de `/var/www/html/wp-content/plugins/corporate-sso`, depois de criar manifesto e configurações:

```bash
composer validate --strict
composer install --no-interaction
composer check-platform-reqs
composer audit --locked
composer show --locked --tree
find src tests -name '*.php' -print0 | xargs -0 -r -n1 php -l
vendor/bin/phpcs -i
vendor/bin/phpcs --standard=phpcs.xml.dist
vendor/bin/phpstan analyse -c phpstan.neon.dist
vendor/bin/phpunit -c phpunit.xml.dist
```

Mapear scripts Composer `lint`, `cs`, `analyse`, `test` e `check` para CI, incluindo audit. Fixar versões efetivamente resolvidas no lock, revisar dependências e licenças, permitir somente plugins Composer necessários revisados. Release deve usar `composer install --no-dev` em build reproduzível. Nenhuma dessas ferramentas foi instalada neste stage. Comandos de análise, audit e testes ainda não executáveis devido à ausência de manifesto/lock/código. Não avaliar código legado com ruleset novo.

Fontes: [WPCS](https://packagist.org/packages/wp-coding-standards/wpcs), [VIPCS](https://packagist.org/packages/automattic/vipwpcs), [PHPUnit](https://packagist.org/packages/phpunit/phpunit), [PHPStan](https://packagist.org/packages/phpstan/phpstan), [PHPCS VIP](https://docs.wpvip.com/vip-code-analysis-bot/phpcs-analysis/).
