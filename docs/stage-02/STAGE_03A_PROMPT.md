# Stage 03.A — Local Laboratory & Dependency Selection

## Objetivo

Preparar o ambiente de laboratório pessoal para uma POC de plugin WordPress de autenticação OIDC e governança de acessos, conforme documentos aprovados.

Escopo estritamente de setup e seleção de dependências. Não implementar o plugin nem executar testes de exploração. Dados fictícios e ambientes próprios de desenvolvimento.

## 1. Contexto

Ler AGENTS.md quando disponível, docs/PROJECT_STATE.md e docs/stage-02/. Preservar as decisões OIDC-first, arquitetura modular e requisitos de governança. Usar docs/stage-02/DEPENDENCY_EVALUATION.md como referência para a shortlist.

## 2. Ambiente

Inventariar ambiente local, Git, PHP, Composer, Docker, DDEV e disponibilidade de WordPress. Preferir DDEV se instalado e adequado à máquina; Docker Compose como alternativa. Não instalar globalmente ou alterar ambiente do sistema sem autorização. Não sobrescrever repositório ou dados existentes.

Propor runtime PHP suportado (8.3 inicialmente, ou versão compatível comprovada), WordPress estável com atualizações, DB compatível e HTTPS local. Fixar versões do ambiente para reprodução. Single-site primeiro. Usar hostname local, sem exposição de portas à internet. Documentar portas, comandos de start/stop, resets não destrutivos e persistência local. Caso o usuário já possua ambiente WordPress, identificar antes de criar outro; confirmar isolamento de dados.

Escolher IdP OIDC de laboratório consolidado (por exemplo Keycloak ou equivalente) para contas fictícias, sem conexão com Entra corporativo. Adicionar apenas a configuração mínima não sensível para o lab; não inserir secrets em Git. Não criar IdP de segurança próprio. Planejar claims fictícias equivalentes ao contrato de identidade e issuer de lab isolado; não afrouxar validações de perfil Entra de produção. Se IdP local não estiver disponível, documentar setup proposto e limitação; não simular que ocorreu autenticação real.

## 3. Dependências e ferramentas

Avaliar bibliotecas da shortlist em documentação oficial, versionamento, licença, dependências, permissões e suporte integral ao perfil OIDC. Especificamente confirme PKCE S256 em cliente confidencial, transação, verificação completa de tokens e compatibilidade HTTP/estado com WordPress. Não escolher pacote só por data de release ou quantidade de downloads. Não instalar bibliotecas ou ferramentas sem autorização do responsável. Registrar versões exatas e comandos executados; se não for possível verificar, classificar como pendente.

Configurar esqueleto do ambiente de testes (PHPUnit ou Pest compatível, PHPStan, PHPCS/WPCS/VIPCS) apenas se aprovado. Nenhuma implementação de authN/authZ nesta etapa. Criar smoke test simples do runtime WordPress local, sem testar sistemas reais. Não declarar resultado de teste não executado.

## 4. Entregáveis

Criar docs/stage-03a/LAB_SETUP.md, DEPENDENCY_SELECTION.md e STAGE_03A_ACCEPTANCE.md.

Registrar:
- ambiente e versões, setup reproduzível, comandos realmente executados, status dos serviços;
- configuração de lab sem segredos;
- biblioteca recomendada com evidência, limitações e gates;
- resultados de smoke tests, se executados, e pendências;
- o que o usuário deve verificar manualmente (abrir página WordPress local, login conta de laboratório e estado do ambiente).

Atualizar docs/PROJECT_STATE.md. Não alterar docs históricos. Não iniciar a POC vertical Stage 03.B. Aguardar aceite humano. Caso o Codex sinalize limitação de segurança, registrar a limitação, não contornar verificações e prosseguir somente com atividades permitidas de setup no escopo.
