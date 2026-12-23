# Estratégia de testes

`phpunit.xml.dist` define suítes Unit, Contract e Integration, com bootstrap Composer dev.

| Suite | Teste executado | Dependência |
|---|---|---|
| Unit | AutoloadTest resolve fixture por PSR-4 | PHP/PHPUnit, sem WP, DB ou rede |
| Contract | DependencyTest verifica versão 1.2.0 e classe OIDC, PSR-17 e PSR-18 | dependências instaladas, sem rede |
| Integration | WordPressPluginTest executa WP-CLI em processo separado e verifica URL local, descoberta, ativação, inclusão do arquivo, origem da classe OIDC no vendor runtime e ausência de PHPUnit | DDEV `wp` local |

O teste de integração exige o plugin ativo após build. Ativação realizada neste stage no WordPress fictício, após verificar `home = https://wp.ddev.site`. Nenhuma conta nem conteúdo foi modificado. O subprocesso utiliza caminho fixo do laboratório, sem parâmetros externos. A suíte não testa autorização nem autenticação. O namespace de produção não tem classes próprias ainda; seu mapeamento PSR-4 foi validado adicionalmente pelo autoloader gerado em `plugin/vendor`.

Resultados: PHP 8.4.20, 3 testes/7 assertions, sem falhas. PHP 8.3.30 disponível no container, Unit e Contract executados adicionalmente com 2 testes/5 assertions, lint e plataforma OK. A integração WP continua PHP 8.4 do lab. Não há cobertura obrigatória nesta fase.

Para executar apenas suítes independentes: `vendor/bin/phpunit --testsuite Unit,Contract`. Para rodar a suíte inteira com lab preparado, `composer test`. Caso lab não esteja disponível, Integration deve falhar, evitando falso PASS. Stage 03.B precisará implementar contratos de OIDC para casos válidos e inválidos e testes P02–P10, P14 e P19 do Stage 02, com fixtures sintéticas.
