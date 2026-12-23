# Toolchain

| Ferramenta | Versão instalada |
|---|---|
| Composer | 2.11.3, executado com PHP 8.4.20 |
| PHPUnit | 12.5.50 |
| PHPCS | 3.13.6 |
| WPCS | 3.4.1 |
| VIPCS | 3.1.0 |
| PHPStan | 2.4.1 |
| PHPCompatibilityWP | 2.1.8 |
| PHPCompatibility | 9.3.5 |
| Installer PHPCS | 1.2.1 |

A versão de Composer incluída no container (2.9.7) recebeu aviso de atualização de segurança. Usada cópia local do PHAR 2.11.3 existente no host por PATH, sem atualizar globalmente. Composer gera lock para PHP 8.3.0 e o check-platform-reqs valida PHP real. PHPCompatibilityWP estável foi instalado com PHPCS 3; linha 10 alpha de PHPCompatibility exige PHPCS 4, incompatível com WPCS/VIPCS. Limitação de cobertura da versão 9.3.5 para recursos modernos compensada parcialmente por lint e execução em PHP 8.3.30 real.

`vendor/bin/phpcs -i` confirmou WordPress, WordPress-VIP-Go e PHPCompatibilityWP registrados. Ruleset analisa plugin e testes, exclui vendor. A convenção WordPress de nome de arquivo conflita com PSR-4; somente o sniff WordPress.Files.FileName é excluído em src/tests. A chamada `exec` no smoke de integração tem exceção específica WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec para executar WP-CLI local com comando fixo. Nenhuma exceção correspondente no código executável do plugin. A primeira execução de PHPCS apontou essas questões e um alinhamento; o alinhamento foi corrigido, as exceções documentadas e a execução final passou. PHPStan nível 5, phpVersion 80300, analisa src, bootstrap e testes.

`composer lint`, `composer cs`, `composer analyse`, `composer test`, `composer check` e `composer build-runtime` disponíveis. `check` encadeia validate, platform requirements, audit, lint, cs, analyse e test; primeira falha PHPCS retornou código 2 e interrompeu o check. Rodada final retornou 0. PHPUnit tem falha em warnings/risky/empty suite. Ferramentas de dev estão fora do document root. PCOV/Xdebug ausentes no PHP 8.4 do container; cobertura futura opcional, PCOV ou Xdebug conforme necessidade. Host tinha PCOV no Stage 03.A, mas testes são executados no container.
