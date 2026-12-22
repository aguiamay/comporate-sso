# Stage 01 — Architecture Alternatives Assessment

O escopo do Stage 01 é exclusivamente uma avaliação
documental de alternativas de arquitetura para uma
solução corporativa de SSO.

Não é necessário reproduzir, executar ou aprofundar
os testes de vulnerabilidades dos estágios anteriores.

Utilize os achados já documentados como requisitos
de mitigação e critérios de avaliação arquitetural.

Concentre-se na comparação de soluções existentes,
protocolos de autenticação, governança de identidades,
qualidade de engenharia, compatibilidade WordPress VIP,
manutenção e custo total de propriedade.

Preserve os entregáveis e requisitos do Stage 01.

Caso alguma atividade não possa ser realizada, registre
a limitação e prossiga somente com as atividades
permitidas dentro do escopo documental.

## 1. Contexto e autorização

Os Stages 00 e 00.A foram revisados e aprovados
para prosseguimento à avaliação de alternativas.

O objetivo do projeto é estabelecer uma solução corporativa
de autenticação e governança de acessos para os projetos
WordPress da XP, incluindo WordPress VIP, integrada ao
Microsoft Entra ID.

O responsável pelo projeto realizou uma verificação adicional
comparando os 26 hashes dos arquivos registrados no Stage 00.A
com o conteúdo do ZIP original disponibilizado.

Todos os arquivos corresponderam exatamente, assim como
o SHA-256 do ZIP original.

Essa evidência resolve a correspondência entre o material
fornecido e a baseline analisada, mas não constitui
autenticação independente da origem upstream.

Atualize os registros de proveniência para refletir
essa informação fornecida pelo responsável.

## 2. Recuperação de contexto

Leia integralmente:

- AGENTS.md, quando existente.
- docs/PROJECT_STATE.md.
- Todos os documentos de docs/stage-00/.
- Requisitos de engenharia.
- Requisitos de governança de identidades.
- Auditoria de segurança e seus 16 achados.
- Relatório de validação do Stage 00.A.
- Questões abertas e requisitos WordPress VIP.

Preserve os requisitos, identificadores de achados,
evidências e decisões previamente estabelecidos.

Não repita a auditoria do Stage 00 indiscriminadamente.

## 3. Objetivo

Identificar, comparar e recomendar a estratégia mais
adequada para atender aos requisitos corporativos da XP.

A recomendação deve ser fundamentada em evidências,
segurança, governança, simplicidade, sustentabilidade,
testabilidade, custo e manutenção de longo prazo.

Não assumir que desenvolver uma solução própria é
necessariamente melhor.

Não assumir que uma solução existente é segura
simplesmente por ser popular ou comercial.

Adote uma postura crítica e independente.

## 4. Estratégias obrigatórias

### Alternativa A — Modernização do upstream existente

Avaliar a modernização da referência aad-sso-wordpress
analisada nos Stages 00 e 00.A.

Considerar:

- Remediação dos 16 achados identificados.
- Substituição das dependências obsoletas.
- Refatoração arquitetural.
- Adequação aos requisitos modernos de autenticação.
- Adição dos mecanismos de governança.
- Testabilidade e manutenção.
- Compatibilidade WordPress VIP.
- Proporção estimada do código que precisaria ser reescrita.
- Benefícios reais de preservar o código existente.
- Risco de carregar decisões arquiteturais antigas.

Não extrapolar os achados para o fork XP indisponível.

### Alternativa B — Soluções existentes

Pesquisar soluções WordPress de SSO ativamente mantidas,
incluindo alternativas open source e comerciais.

Selecionar candidatos tecnicamente relevantes.

Para cada candidato, investigar:

- Repositório e documentação oficial.
- Histórico de manutenção e releases.
- Política de segurança e advisories conhecidos.
- Licença.
- Protocolos suportados.
- Integração com Microsoft Entra ID.
- Compatibilidade WordPress VIP.
- Dependências e requisitos de runtime.
- Extensibilidade.
- Capacidade de provisionamento e desprovisionamento.
- Revogação de sessões existentes.
- Gestão de grupos, App Roles e privilégios.
- Possibilidade de integração com a governança XP.
- Necessidade de desenvolvimento complementar.
- Dependência de fornecedor e custos de licenciamento.
- Envio de dados ou dependência de serviços externos.

Diferenciar recursos nativos de recursos que dependem
de extensões, licenças adicionais ou desenvolvimento.

Não aceitar afirmações comerciais como comprovação
técnica suficiente de segurança.

### Alternativa C — Desenvolvimento corporativo próprio

Avaliar o desenvolvimento de um novo plugin corporativo
utilizando bibliotecas consolidadas e mantidas para os
protocolos de autenticação.

Considerar:

- Bibliotecas e componentes disponíveis.
- Maturidade e manutenção das dependências.
- Licenças e segurança da cadeia de fornecimento.
- Facilidade de atualização.
- Capacidade de integração com WordPress VIP.
- Controle sobre governança e ciclo de vida.
- Separação entre autenticação e autorização.
- Facilidade de testes isolados.
- Responsabilidades adicionais assumidas pela XP.
- Custo de construção e manutenção contínua.

Não implementar criptografia, validação de assinaturas,
OAuth, OIDC ou SAML do zero.

Não propor abstrações ou infraestrutura desnecessárias.

## 5. Avaliação de protocolos

Comparar OpenID Connect (OIDC) e SAML 2.0
independentemente da estratégia de implementação.

Avaliar:

- Integração com Microsoft Entra ID.
- Compatibilidade e posicionamento da WordPress VIP.
- Requisitos de segurança.
- Validação de tokens ou assertions.
- Gestão de certificados, chaves e rotação.
- MFA e Conditional Access.
- Gestão de sessões.
- Logout e revogação.
- Bibliotecas disponíveis para PHP.
- Complexidade de implementação.
- Auditabilidade e manutenção.
- Limitações operacionais.
- Responsabilidades da aplicação e do IdP.

Não confundir autenticação bem-sucedida com
autorização contínua de acesso.

Não assumir que logout ou revogação no Entra ID
invalidam automaticamente todas as sessões locais
emitidas pelo WordPress.

Diferenciar suporte documentado, compatibilidade técnica
e compatibilidade efetivamente validada.

Considerar explicitamente a resposta do suporte VIP
registrada no Stage 00.

## 6. Governança de identidades — Prioridade máxima

A solução precisa permitir à XP governar centralmente
quem possui acesso aos seus projetos WordPress
e quais privilégios cada identidade possui.

Somente colaboradores explicitamente autorizados
devem receber acesso corporativo.

Pertencer a um domínio de e-mail da XP ou conseguir
autenticar-se no Entra ID não é autorização suficiente.

Avaliar mecanismos para:

- Concessão explícita de acesso por projeto.
- Identidade vinculada a identificadores imutáveis.
- Aprovação e auditoria de concessões.
- Provisionamento controlado e desabilitado por padrão.
- Mapeamento de grupos e App Roles do Entra ID.
- Gestão de roles manuais, quando necessárias.
- Precedência e conflitos entre privilégios.
- Menor privilégio.
- Alteração de área, função ou responsabilidade.
- Acessos temporários.
- Desligamento de colaboradores.
- Suspensão emergencial.
- Revogação de sessões locais existentes.
- Remoção ou bloqueio de privilégios anteriores.
- Reconciliação periódica de identidades e acessos.
- Revogação em múltiplos projetos WordPress.
- Prevenção de reativação indevida durante rollback.

Preservar WP_User, IDs, autoria, histórico e integridade
dos conteúdos existentes.

Não confundir desprovisionamento com exclusão física
obrigatória da conta WordPress.

Avaliar separadamente os mecanismos de autenticação
utilizados por clientes, assinantes, contas de serviço,
suporte VIP e colaboradores corporativos.

Não aplicar bloqueios indiscriminados aos demais públicos.

### 6.1 Alternativas de sincronização e revogação

Avaliar, conforme aplicabilidade:

- Microsoft Graph.
- Consulta periódica e reconciliação.
- Delta queries e notificações de mudanças.
- SCIM.
- Eventos provenientes de IAM.
- Mecanismos corporativos de revogação emergencial.
- Combinações de eventos e reconciliação periódica.
- Serviço central de autorização, somente se necessário.
- Modelo descentralizado por plugin, quando suficiente.

Verificar requisitos de licenciamento, permissões,
frequência, latência, limites e confiabilidade.

Não assumir que todas essas capacidades estão disponíveis
ou autorizadas no ambiente da XP.

Comparar complexidade operacional, disponibilidade,
custos e capacidade de revogação dentro dos objetivos
propostos no Stage 00.

Os objetivos de tempo de revogação registrados anteriormente
são propostas pendentes de aprovação pelo IAM e AppSec.

Não prometer cumprimento dos SLOs sem evidência
e validação posterior.

### 6.2 Simulação conceitual

Para cada alternativa relevante, descrever o comportamento
nos seguintes cenários:

1. Colaborador recebe autorização para um projeto.
2. Colaborador troca de área e perde privilégios administrativos.
3. Colaborador é desligado enquanto possui sessões ativas.
4. Acesso é suspenso emergencialmente.
5. Entra ID ou Microsoft Graph está indisponível.
6. Evento de revogação chega duplicado ou fora de ordem.
7. Um projeto deixa de sincronizar com a fonte autoritativa.
8. Um administrador local tenta devolver privilégios revogados.
9. Uma versão anterior do plugin é restaurada.
10. Uma identidade válida tenta acessar projeto não autorizado.

Relacionar cada cenário com o controle esperado,
riscos, dependências e comportamento em caso de falha.

## 7. Requisitos WordPress VIP

Avaliar cada estratégia considerando:

- WordPress single-site e multisite, se aplicáveis.
- WP_User local.
- Acesso alternativo e controlado para suporte VIP.
- Compatibilidade com Jetpack quando aplicável.
- APIs nativas de WordPress.
- Restrições de filesystem.
- Object cache e consistência entre instâncias.
- Jobs agendados e confiabilidade.
- Chamadas HTTP externas.
- Gestão de segredos.
- Deploy e versionamento.
- WPCS, PHPCS e VIPCS.
- Convivência com outros mecanismos de autenticação.
- Requisitos de observabilidade e suporte.

Não declarar uma alternativa homologada pela VIP
sem evidência explícita.

## 8. Requisitos de engenharia

Preservar os requisitos definidos no Stage 00:

- Programação orientada a objetos.
- SOLID.
- Separação de responsabilidades.
- Inversão e injeção de dependências.
- Composition over inheritance.
- Namespaces e autoload PSR-4.
- Composer e versionamento de dependências.
- Módulos de negócio independentes do WordPress,
  quando tecnicamente justificável.
- Testes unitários sem bootstrap obrigatório do WordPress.
- Testes de integração e contratos.
- Testes de segurança e regressão.
- PHPStan, PHPCS, WPCS e VIPCS.
- OWASP ASVS como referência.
- Secure SDLC.
- Supply chain security.
- Builds reproduzíveis.
- Observabilidade.
- Revisões independentes.

Avaliar a testabilidade real de cada alternativa.

Não confundir SOLID com criação excessiva de interfaces,
camadas, factories ou abstrações.

Priorizar simplicidade, coesão e baixo acoplamento.

## 9. Critérios eliminatórios

Antes de atribuir pontuações, verificar se cada
alternativa possui caminho tecnicamente viável para
atender aos requisitos obrigatórios:

- Autorização corporativa explícita e por projeto.
- Deny-by-default.
- Identidade imutável.
- Revogação efetiva de sessões e privilégios.
- Governança controlada pela XP.
- Proteção contra reativação indevida.
- Integração segura com Microsoft Entra ID.
- Compatibilidade WordPress VIP.
- Preservação da integridade dos usuários e conteúdos.
- Segregação dos mecanismos de autenticação.
- Dependências auditáveis e sustentáveis.
- Possibilidade de revisão independente.
- Capacidade de execução de testes críticos.

Classificar cada requisito como:

- Atendido com evidência.
- Atendível mediante desenvolvimento complementar.
- Pendente de validação.
- Não atendido.
- Não aplicável, com justificativa.

Uma ausência de evidência não significa automaticamente
impossibilidade técnica.

Entretanto, uma alternativa com requisito obrigatório
pendente não pode ser considerada plenamente aprovada.

Nenhuma pontuação elevada pode compensar um requisito
eliminatório comprovadamente não atendido.

## 10. Matriz comparativa

Após a avaliação dos requisitos eliminatórios, produzir
uma matriz ponderada entre as alternativas viáveis.

Utilizar inicialmente os pesos:

- Segurança: 25%.
- Governança e lifecycle: 25%.
- Compatibilidade WordPress VIP: 15%.
- Manutenibilidade: 10%.
- Testabilidade e qualidade arquitetural: 10%.
- Custo total de propriedade: 10%.
- Complexidade operacional e dependência de fornecedor: 5%.

Registrar que os pesos são uma proposta de avaliação,
sujeita à aprovação humana.

Justificar cada pontuação por evidência.

Não atribuir notas arbitrárias a informações desconhecidas.

Indicar nível de confiança e lacunas por critério.

Executar análise de sensibilidade para verificar se
mudanças razoáveis nos pesos alteram a recomendação.

## 11. Custo total de propriedade

Avaliar qualitativamente e, quando houver informações
confiáveis, quantitativamente:

- Esforço inicial de desenvolvimento.
- Licenciamento por projeto ou usuário.
- Manutenção de dependências.
- Atualizações de segurança.
- Auditorias e testes.
- Operação e suporte.
- Infraestrutura complementar.
- Integração com IAM.
- Migração de usuários.
- Expansão para novos projetos.
- Resposta a incidentes.
- Dependência de fornecedores.

Considerar horizonte de três anos.

Quando não houver dados suficientes, apresentar intervalos
ou cenários condicionais com premissas explícitas.

Não inventar preços ou estimativas de horas como se
fossem valores comprovados.

## 12. Pesquisa e qualidade das evidências

Priorizar:

- Documentação oficial Microsoft.
- Documentação oficial WordPress e WordPress VIP.
- Especificações oficiais OIDC, OAuth e SAML.
- RFCs e recomendações de segurança aplicáveis.
- OWASP ASVS.
- Repositórios oficiais.
- Packagist.
- GitHub Security Advisories.
- Documentação oficial de fornecedores.

Registrar URL, data da consulta, versão e evidência
que fundamenta cada afirmação relevante.

Diferenciar:

- Evidência documental.
- Evidência de código.
- Declaração comercial.
- Hipótese arquitetural.
- Validação futura necessária.

Caso o acesso externo esteja indisponível, documentar
a limitação e não inventar pesquisa, versões, preços,
advisories, resultados ou compatibilidade.

Não selecionar definitivamente uma alternativa quando
faltarem evidências essenciais.

## 13. Recomendação e revisão crítica

Apresentar:

- Estratégia recomendada.
- Protocolo recomendado.
- Modelo de governança recomendado.
- Justificativas técnicas.
- Benefícios e desvantagens.
- Riscos residuais.
- Hipóteses necessárias.
- Alternativas descartadas e motivos.
- Dependências de decisões IAM, AppSec e VIP.
- Critérios que poderiam alterar a recomendação.

Elaborar também a argumentação contrária à própria
recomendação, identificando seus pontos frágeis
e possíveis vieses.

Se houver informação insuficiente para uma decisão,
apresentar recomendação condicional e indicar
exatamente o que precisa ser confirmado.

Não tomar decisões em nome do IAM, AppSec ou da XP.

## 14. Entregáveis

Criar em docs/stage-01/:

1. ALTERNATIVES_ASSESSMENT.md
   - Avaliação das três estratégias.
   - Candidatos, evidências e limitações.

2. PROTOCOL_COMPARISON.md
   - Comparação OIDC versus SAML.
   - Recomendação fundamentada.

3. GOVERNANCE_ARCHITECTURE_OPTIONS.md
   - Alternativas de governança, sincronização,
     revogação e cenários conceituais.

4. DECISION_MATRIX.md
   - Critérios eliminatórios.
   - Matriz ponderada.
   - Níveis de confiança.
   - Análise de sensibilidade.

5. RECOMMENDED_APPROACH.md
   - Recomendação técnica.
   - ADR proposta, ainda não aprovada.
   - Riscos, contrapontos e justificativas.

6. STAGE_01_ACCEPTANCE.md
   - Checklist.
   - Evidências.
   - Pendências.
   - Questões para AppSec, IAM e VIP.
   - Critérios para avançar ao Stage 02.

Atualizar docs/PROJECT_STATE.md.

Produzir também um resumo executivo inicial com
a recomendação e os pontos que exigem decisão humana,
em linguagem compreensível para stakeholders técnicos.

## 15. Restrições

- Não implementar o plugin.
- Não alterar o código-fonte upstream.
- Não instalar dependências.
- Não criar configuração real no Entra ID.
- Não utilizar credenciais ou dados corporativos.
- Não iniciar WordPress.
- Não realizar testes contra ambientes da XP.
- Não escolher bibliotecas definitivas sem evidência.
- Não iniciar automaticamente o Stage 02.
- Não aprovar riscos em nome da XP.

A arquitetura detalhada e o threat modeling pertencem
ao Stage 02.

A validação prática das hipóteses pertence à POC.

Ao finalizar, apresentar um resumo dos resultados
e aguardar aprovação humana.