# Stage 03.A — Development Lab and Dependency Evaluation

## Contexto

Estamos desenvolvendo um plugin WordPress independente e reutilizável para autenticação corporativa via OpenID Connect.

Os stages 00, 00.A, 01 e 02 foram concluídos documentalmente.

O ambiente WordPress já existe e está rodando no DDEV.

O repositório Git deste projeto já foi montado dentro do diretório wp-content/plugins do container DDEV. A montagem foi verificada manualmente.

Não criar outra instalação WordPress nem mover ou reinicializar o repositório Git.

## 1. Contextualização obrigatória

Antes de modificar arquivos:

- Ler AGENTS.md, caso exista.
- Ler docs/PROJECT_STATE.md.
- Consultar a documentação do Stage 02.
- Ler docs/stage-02/STAGE_03A_PROMPT.md.
- Verificar git status.
- Identificar a estrutura atual do projeto.
- Respeitar as decisões arquiteturais já estabelecidas.

Em caso de divergências entre documentos, registrar e solicitar esclarecimento antes de alterar decisões relevantes.

## 2. Validação do ambiente

Identificar a instalação DDEV existente e verificar:

- Versão do DDEV.
- Versão do WordPress.
- Versão do PHP no host e no container.
- Versão do Composer.
- Extensões PHP necessárias.
- Disponibilidade do WP-CLI.
- Banco de dados utilizado.
- Disponibilidade do repositório dentro do container.
- Comunicação entre os serviços locais.

Não modificar configurações de outros projetos DDEV.

Se houver mais de uma instalação candidata, solicitar confirmação antes de prosseguir.

## 3. Provedor de identidade local

Preparar um laboratório OIDC utilizando preferencialmente Keycloak.

Requisitos:

- Execução local em container.
- Configuração reproduzível.
- Versão explicitamente definida.
- Usuários e identidades exclusivamente fictícios.
- Isolamento das configurações de produção.
- Documentação de inicialização e encerramento.
- Nenhuma dependência de infraestrutura corporativa.
- Nenhuma credencial real versionada.

Validar a disponibilidade do serviço e dos metadados OIDC tanto no contexto necessário do container WordPress quanto no navegador local.

Documentar as limitações do laboratório em relação ao Microsoft Entra ID.

Não implementar o fluxo de autenticação WordPress neste stage.

## 4. Avaliação das dependências OIDC

Avaliar os candidatos identificados no Stage 02, incluindo:

- facile-it/php-openid-client
- jumbojett/openid-connect-php

Considerar:

- Compatibilidade com PHP e WordPress.
- Suporte aos requisitos OIDC documentados.
- Histórico de manutenção.
- Licenciamento.
- Dependências transitivas.
- Advisories públicos.
- Integração com transporte HTTP compatível com WordPress VIP.
- Facilidade de testes.
- Facilidade de encapsulamento por interfaces.

Consultar documentação oficial e código-fonte público quando necessário.

Não assumir funcionalidades sem evidências.

Registrar uma matriz comparativa e recomendar uma biblioteca para a próxima prova de conceito. Caso nenhuma atenda aos requisitos, documentar os impedimentos.

## 5. Ferramentas de desenvolvimento

Preparar ou propor, conforme a estrutura existente:

- Composer e autoload PSR-4.
- PHPUnit ou Pest.
- PHP_CodeSniffer.
- WordPress Coding Standards.
- VIP Coding Standards.
- PHPStan.
- Composer Audit.

Definir comandos padronizados para execução das verificações.

Justificar a escolha das ferramentas e evitar dependências redundantes.

Não iniciar a implementação das regras de negócio ou do fluxo SSO.

## 6. Restrições

- Preservar todo o histórico Git.
- Não alterar arquivos do plugin legado.
- Não utilizar dados, credenciais ou endpoints corporativos.
- Não modificar arquivos fora do repositório sem identificar a necessidade e solicitar autorização.
- Não realizar alterações destrutivas.
- Não desabilitar controles de segurança.
- Não realizar commits automaticamente.
- Não declarar verificações como aprovadas sem executá-las.

## 7. Entregáveis

Criar em docs/stage-03a/:

- ENVIRONMENT_REPORT.md
- LOCAL_LAB_SETUP.md
- DEPENDENCY_EVALUATION.md
- TOOLCHAIN_SETUP.md
- VALIDATION_REPORT.md

Atualizar docs/PROJECT_STATE.md.

Incluir no relatório final:

- Arquivos criados e modificados.
- Comandos executados.
- Resultados efetivamente observados.
- Decisões técnicas e suas justificativas.
- Limitações e pendências.
- Checklist de validação manual.
- Recomendação para o Stage 03.B.

Ao concluir, interromper a execução e aguardar revisão.

Não avançar automaticamente para o próximo stage.