# Fundação de engenharia

23/12/2026. O responsável confirmou os seis testes manuais do Stage 03.A e autorizou instalação local das ferramentas. O Stage 03.A.1 estabelece a estrutura de desenvolvimento conforme ADR-002 do Stage 02.

```text
plugin/
  corporate-sso.php
  src/
  vendor/                # gerado, runtime
tests/                  # Unit, Contract, Integration, Fixtures
tools/                  # build runtime
docs/                   # inclui referências históricas
lab/                    # Keycloak e arquivos locais ignorados
prompts/
composer.json
composer.lock
vendor/                 # gerado, desenvolvimento
phpunit.xml.dist
phpcs.xml.dist
phpstan.neon.dist
README.md
.gitignore
```

Namespace `CorporateSso\\` em `plugin/src`, `CorporateSso\\Tests\\` em `tests`. A estrutura de domínio/application/infra/WP será criada à medida que a implementação exigir classes reais, com DI explícita nas fronteiras e domínio puro. O bootstrap possui metadados WordPress, guarda ABSPATH e inclui autoload runtime. Nenhuma regra de negócio. Licença do manifesto `proprietary` como marcador de distribuição ainda não definida.

## Instalação e build

A raiz montada em `/mnt/corporate-sso` permite executar as ferramentas com o PHP do DDEV. Composer 2.11.3 é a versão utilizada, copiada do host para `.tools/composer` (ignorado pelo Git); Composer 2.9.7 no container recebeu aviso de correções de segurança pendentes do Packagist. Em nova máquina, disponibilizar Composer atualizado e ajustar PATH. Exemplo no host desta instalação:

```bash
mkdir -p .tools
cp "$(command -v composer)" .tools/composer
chmod +x .tools/composer
docker exec -it ddev-wp-web bash
cd /mnt/corporate-sso
export PATH="$PWD/.tools:$PATH"
composer install --no-interaction
composer build-runtime
wp --path=/var/www/html plugin activate corporate-sso
composer check
```

`composer build-runtime` usa uma cópia temporária do manifesto e lock, ajustando apenas o caminho PSR-4 para `src/` relativo ao pacote e retirando autoload-dev/scripts. O hash do lock ignora esses campos, mantendo a resolução. Instala `--no-dev --no-plugins --no-scripts`, verifica plataforma e sincroniza exclusivamente o diretório gerado `plugin/vendor`. Ferramentas dev ficam no vendor da raiz. A cópia temporária é removida ao término. O pacote executável é `plugin/` após build; o lock e o manifesto fonte ficam versionados na raiz. O build pressupõe rsync no ambiente de desenvolvimento. Não executar build concorrente com requisições em produção; a sincronização é para lab/build, o deploy deverá distribuir artefato completo por versão.

Para desenvolvimento, refazer runtime após alteração de lock. Não incluir vendor gerado no Git. O autoload do pacote é independente da localização da raiz de desenvolvimento. A estratégia de prefixação de namespaces e compatibilidade entre plugins permanece gate de adoção.
