# Stage 00.A — Upstream Baseline Verification

## Contexto

Estamos desenvolvendo uma solução corporativa de SSO para os
projetos WordPress da XP, integrada ao Microsoft Entra ID e
compatível com WordPress VIP.

O Stage 00 produziu a documentação inicial de discovery,
auditoria de segurança, governança de identidades e requisitos
de engenharia.

Entretanto, seu aceite foi parcialmente bloqueado pela ausência
do código-fonte upstream local e pela impossibilidade de obter
um checkout Git confiável durante a execução.

Esta etapa tem como objetivo exclusivamente complementar e
validar as evidências do Stage 00 sobre uma cópia local
identificada do plugin upstream.

## 1. Recuperação de contexto

Leia integralmente:

- docs/PROJECT_STATE.md
- Todos os documentos em docs/stage-00/
- AGENTS.md e demais instruções aplicáveis ao repositório.

Preserve os requisitos, decisões e identificadores de achados
já estabelecidos.

Não repita indiscriminadamente todo o Stage 00.

## 2. Identificação do upstream

Localize o código-fonte em:

references/aad-sso-wordpress-master/

O arquivo ZIP fornecido originalmente indica o commit:

741dde044584c3386ab1745a496491514ff40d60

SHA-256 esperado do ZIP original, se disponível:

6b911b5249c0a3a1c70bf4db5d5592143de0247975bf11f70a3166a644f9565f

Registre:

- Origem e versão declarada.
- Identificador de revisão disponível.
- Hashes dos arquivos relevantes.
- Inventário completo.
- Licença.
- Bibliotecas incorporadas.
- Metadados e limitações de proveniência.

Não confunda o commit indicado no ZIP com uma verificação
independente de autenticidade ou histórico Git.

Não presuma que essa versão corresponde ao código em produção
na XP.

## 3. Complementação da auditoria de segurança

Revalide todos os achados SEC-01 a SEC-13 diretamente sobre
o código-fonte local.

Para cada achado:

- Confirme ou refute a evidência anterior.
- Atualize as referências de arquivos, funções e linhas.
- Registre as condições necessárias para exploração.
- Revise severidade e nível de confiança.
- Diferencie defeito de código de vulnerabilidade explorável.
- Descreva a mitigação e o teste de regressão recomendado.

Preserve os identificadores existentes para rastreabilidade.

Inspecione também os arquivos e fluxos que não puderam ser
analisados integralmente no Stage 00.

Adicione novos achados quando efetivamente identificados.

Priorize:

- Validação de tokens e assinaturas.
- Issuer, audience, tenant e identidade.
- State, nonce, PKCE e replay.
- Associação de contas WordPress.
- Autorização e provisionamento.
- Revogação e persistência de sessões.
- Autenticação por mecanismos alternativos.
- Cache de discovery e chaves públicas.
- SSRF e fronteiras de confiança.
- Armazenamento de segredos e tokens.
- Logs e exposição de informações.
- Integridade das dependências incorporadas.

## 4. OWASP

Utilize como referência a skill OWASP já identificada no
Stage 00 e os controles OWASP ASVS aplicáveis.

Se uma cópia local revisada e versionada da skill estiver
disponível, valide sua proveniência e utilize-a.

Caso não esteja disponível, registre a limitação.

A aplicação de uma skill não deve ser tratada como
certificação de conformidade OWASP.

## 5. Verificações automatizadas

Identifique as ferramentas instaladas e disponíveis.

Quando tecnicamente aplicável, execute:

- PHP lint sobre todos os arquivos PHP.
- PHPCS/WPCS/VIPCS.
- Análise estática.
- Verificação de dependências e advisories.

Investigue especificamente a biblioteca JWT incorporada.

Não presuma que Composer Audit cobre bibliotecas vendorizadas
manualmente ou ausentes do manifesto Composer.

Registre comandos, versões, escopo, resultados e limitações.

Não instale ferramentas ou dependências sem autorização.

Testes isolados com dados, chaves e tokens sintéticos são
permitidos quando necessários para esclarecer achados.

Não execute testes contra ambientes reais da XP.

## 6. Restrições

- Não alterar o código-fonte upstream.
- Não criar a implementação do novo plugin.
- Não escolher definitivamente OIDC ou SAML.
- Não tomar decisões arquiteturais definitivas.
- Não utilizar dados ou credenciais corporativas reais.
- Não iniciar um ambiente WordPress nesta etapa.
- Não iniciar automaticamente o Stage 01.
- Não inventar resultados de ferramentas não executadas.

A indisponibilidade do fork de produção da XP é uma limitação
conhecida e deve permanecer explicitamente documentada.

Ela não deve impedir a análise da referência upstream nem
a posterior avaliação de alternativas para uma nova solução.

## 7. Entregáveis

Atualize os documentos existentes somente quando necessário,
em especial:

- docs/PROJECT_STATE.md
- docs/stage-00/STAGE_00_ACCEPTANCE.md
- docs/stage-00/SECURITY_AUDIT.md
- docs/stage-00/DEPENDENCY_INVENTORY.md
- docs/stage-00/DISCOVERY_REPORT.md
- docs/stage-00/LEGACY_FUNCTIONAL_INVENTORY.md

Crie também:

docs/stage-00/STAGE_00A_VALIDATION_REPORT.md

Esse relatório deverá apresentar:

- Resumo das verificações realizadas.
- Identificação da baseline analisada.
- Achados confirmados, refutados e novos.
- Mudanças de severidade ou confiança.
- Resultados das ferramentas.
- Limitações remanescentes.
- Riscos que devem ser considerados no Stage 01.
- Critérios de aceite atendidos e não atendidos.
- Recomendação fundamentada de prosseguir ou não.

Diferencie bloqueadores reais para a próxima etapa de
pendências que podem ser conduzidas em estágios posteriores.

Ao finalizar, aguarde aprovação humana.