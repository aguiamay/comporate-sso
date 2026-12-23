# Stage 03.A.1 — Engineering Foundation & Laboratory Hardening

## Contexto

Os Stages 00, 00.A, 01 e 02 foram concluídos documentalmente.

O Stage 03.A preparou o laboratório local com WordPress DDEV e Keycloak.

O responsável confirmou os seis testes manuais solicitados durante a revisão do Stage 03.A.

Está autorizada a instalação local das dependências e ferramentas de desenvolvimento propostas, respeitando as restrições abaixo.

## 1. Contextualização

Antes de modificar qualquer arquivo:

- Ler AGENTS.md, quando existente.
- Ler docs/PROJECT_STATE.md.
- Revisar docs/stage-02/.
- Revisar docs/stage-03a/.
- Verificar git status e preservar alterações existentes.
- Respeitar todas as decisões arquiteturais aprovadas.

## 2. Organização do repositório

Evoluir a estrutura para separar os arquivos executáveis do plugin dos arquivos de desenvolvimento.

Estrutura de referência:

xp-corporate-sso/
  plugin/
    src/
    corporate-sso.php
  tests/
    Unit/
    Contract/
    Integration/
  docs/
  lab/
  prompts/
  composer.json
  composer.lock
  phpunit.xml.dist
  phpcs.xml.dist
  phpstan.neon.dist
  .gitignore
  README.md

Requisitos:

- Preservar o repositório Git existente.
- Não criar repositórios Git adicionais.
- Preservar todos os documentos e referências históricas.
- Manter o código legado fora do document root.
- Separar arquivos de laboratório, documentação e testes do plugin executável.
- Manter arquivos sensíveis locais fora do document root e do Git.
- Não mover, copiar ou registrar segredos desnecessariamente.

A estrutura poderá receber ajustes fundamentados, desde que sejam documentados e preservem essas separações.

## 3. Integração com DDEV

O WordPress existente deve continuar sendo utilizado.

Ajustar a configuração de montagem para que somente o diretório plugin/ seja disponibilizado em wp-content/plugins/corporate-sso/.

Se necessário, montar o repositório completo em um caminho separado, fora do document root, para execução das ferramentas de desenvolvimento.

Identificar e preservar a integração existente entre WordPress e Keycloak, incluindo certificados, rede e configuração do laboratório.

Antes de alterar arquivos externos ao repositório, apresentar as alterações necessárias e solicitar autorização.

Validar novamente:

- WordPress.
- WP-CLI.
- MariaDB.
- HTTPS.
- Montagem do plugin.
- Comunicação com Keycloak.
- Disponibilidade dos metadados OIDC.

## 4. Composer e dependências

Criar e configurar composer.json.

Utilizar:

- Autoload PSR-4.
- Namespace consistente com a arquitetura.
- Separação entre dependências de runtime e desenvolvimento.
- Composer lock versionado.
- PHP 8.3 como baseline candidata.
- PHP 8.4 do container como runtime atual do laboratório.

Investigar e instalar condicionalmente a versão 1.2.0 de facile-it/php-openid-client, conforme recomendação do Stage 03.A.

Verificar a compatibilidade das dependências com a versão mínima de PHP pretendida.

Não ignorar requisitos de plataforma nem alertas de dependências para forçar a instalação.

Definir uma estratégia reproduzível para disponibilizar o autoload e somente as dependências necessárias ao runtime do plugin, sem expor o vendor de desenvolvimento no document root.

Evitar duplicação desnecessária de manifestos e arquivos lock.

## 5. Ferramentas de qualidade

Instalar e configurar versões compatíveis de:

- PHPUnit
- PHP_CodeSniffer
- WordPress Coding Standards
- WordPress VIP Coding Standards
- PHPStan
- PHPCompatibilityWP, quando compatível

Utilizar PHPUnit como framework inicial de testes.

Configurar PHPStan inicialmente no nível 5, com evolução progressiva conforme a implementação.

Configurar PHPCS para analisar apenas código próprio relevante, excluindo vendor e referências históricas.

Não adicionar supressões genéricas para esconder problemas.

Criar scripts Composer padronizados:

- composer lint
- composer cs
- composer analyse
- composer test
- composer check

Garantir que falhas retornem códigos de saída diferentes de zero.

## 6. Fundação arquitetural

Preparar somente a estrutura inicial necessária para a implementação futura.

Respeitar os princípios:

- SOLID.
- Separação de responsabilidades.
- Injeção de dependências.
- Composição explícita.
- Domínio independente do WordPress.
- Interfaces para dependências externas.
- Testabilidade.
- Ausência de estado global desnecessário.

Criar um arquivo principal mínimo e inerte para reconhecimento do plugin pelo WordPress.

Não implementar autenticação, autorização, provisionamento, gerenciamento de sessões ou lógica de negócio neste stage.

Não criar classes vazias apenas para antecipar funcionalidades.

## 7. Fundação de testes

Configurar suítes separadas:

- Unit.
- Contract.
- Integration.

Os testes unitários não devem depender de WordPress, banco de dados ou Keycloak.

Os testes de integração devem utilizar exclusivamente o laboratório local.

Criar smoke tests reais para confirmar:

- Funcionamento do autoload.
- Carregamento das dependências.
- Funcionamento do PHPUnit.
- Reconhecimento e carregamento do plugin mínimo pelo WordPress.

Não apresentar suíte vazia ou testes não executados como aprovados.

Avaliar disponibilidade futura de PCOV ou Xdebug, sem tornar cobertura obrigatória antes da existência de código funcional.

## 8. Validação das dependências e qualidade

Executar:

- composer validate --strict
- composer check-platform-reqs
- composer audit --locked
- composer show --locked --tree
- PHP lint
- PHPCS
- PHPStan
- PHPUnit

Registrar versões, licenças, dependências transitivas e resultados observados.

Se houver incompatibilidades ou findings relevantes, investigar e documentar.

Não ignorar falhas para encerrar o stage.

## 9. Restrições

- Não implementar o fluxo SSO.
- Não implementar criptografia própria.
- Não utilizar infraestrutura ou credenciais corporativas.
- Não desabilitar verificações TLS.
- Não registrar segredos em logs, documentação ou Git.
- Não alterar o código legado.
- Não modificar outros projetos DDEV.
- Não realizar operações destrutivas.
- Não realizar commits automaticamente.
- Não avançar para o Stage 03.B.

## 10. Entregáveis

Criar docs/stage-03a1/:

- ENGINEERING_FOUNDATION.md
- LAB_ISOLATION_REPORT.md
- DEPENDENCY_REPORT.md
- TOOLCHAIN_REPORT.md
- TESTING_STRATEGY.md
- VALIDATION_REPORT.md

Atualizar docs/PROJECT_STATE.md.

Apresentar no relatório final:

- Estrutura criada.
- Arquivos adicionados e modificados.
- Decisões técnicas e justificativas.
- Versões instaladas.
- Comandos executados.
- Resultados dos testes.
- Findings e limitações.
- Checklist de validação manual.
- Critérios para aprovação do Stage 03.A.1.
- Recomendação para o Stage 03.B.

Ao concluir, interromper a execução e aguardar revisão humana.