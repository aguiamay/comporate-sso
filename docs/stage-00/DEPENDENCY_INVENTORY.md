# Stage 00 — Dependências, proveniência e manutenção

**Data:** 21/12/2026. Referência pública [psignoret/aad-sso-wordpress](https://github.com/psignoret/aad-sso-wordpress), branch master, versão declarada 0.7.2. O checkout local e o fork XP em produção não estão disponíveis. Os resultados de biblioteca e advisories são referentes à evidência pública consultada e não comprovam vulnerabilidades de produção.

## 1. Versões e histórico

| Evidência | Resultado |
|---|---|
| Cabeçalho do plugin | 0.7.2 em [aad-sso-wordpress.php:1-10](https://github.com/psignoret/aad-sso-wordpress/blob/master/aad-sso-wordpress.php#L1-L10). |
| Metadados WordPress | [readme.txt](https://github.com/psignoret/aad-sso-wordpress/blob/master/readme.txt) informa WP mínimo 4.1, testado até 5.2.3, PHP mínimo 5.6 e stable tag 0.7.0. Não estabelece suporte a versões modernas. |
| Release pública | [v0.7.0](https://github.com/psignoret/aad-sso-wordpress/releases/tag/v0.7.0), commit indicado `905db3a9e001553b71abd8c5ff2e0230bea5b390` no link da página de [releases](https://github.com/psignoret/aad-sso-wordpress/releases); migração de Azure AD Graph para Microsoft Graph. Outubro de 2019 conforme suporte informado no prompt. |
| Branch master | Código indica alterações pós-release, nome Entra ID e versão 0.7.2. Licença com copyright até 2024. SHA e data do último commit não recuperados (histórico/links GitHub e shell indisponíveis para esse fim). |
| Licença | Plugin MIT, conforme [LICENSE.md](https://github.com/psignoret/aad-sso-wordpress/blob/master/LICENSE.md). Biblioteca BSD-3-Clause conforme seu manifest; preservar avisos e verificar todos os arquivos. |
| Suporte XP | Informação de ticket, versão Version: 999 e referências Azure AD Graph, aparente anterior à 0.7.0; correções VIP e cache. Evidência fornecida, sem validação por diff. |

A idade da release, metadados obsoletos, ausência de garantia do autor no README e falta de release moderno demonstrado aumentam o risco de manutenção. O master apresenta alterações posteriores, portanto não é possível afirmar abandono completo ou estabelecer uma data de última manutenção. A Microsoft confirmou o fim de acesso estendido a Azure AD Graph em 31/08/2025. [Microsoft](https://learn.microsoft.com/en-us/graph/migrate-azure-ad-graph-overview).

## 2. Componentes técnicos

| Dependência/componente | Evidência e versão conhecida | Risco e ação proposta |
|---|---|---|
| WordPress Core | APIs options, transient, WP_User, WP_Error, authenticate, HTTP API, Settings API. Metadados mínimos acima. | Verificar WP/PHP efetivos, multisite, plugins de autenticação, lifecycle, hooks. |
| PHP | readme mínimo 5.6, funções PHP sessions, JSON, arrays, PRNG, OpenSSL; manifest JWT mínimo 5.3. Runtime alvo não validado. | Modernizar conforme plataformas XP/VIP; revisão de warnings, TypeError, exceções, compatibilidade. |
| firebase/php-jwt | Cópia em `lib/php-jwt/src/JWT.php` e exceções BeforeValidException, ExpiredException, SignatureInvalidException, require_once principal 29-32. Namespace alterado `AADSSO\\Firebase\\JWT`. [Manifest](https://github.com/psignoret/aad-sso-wordpress/blob/master/lib/php-jwt/composer.json) declara BSD-3-Clause, PHP >=5.3.0 e autoload PSR-4 original. Não há versão exata no conteúdo consultado. | Fork direto, logo identificação por nome insuficiente. Comparar arquivo a tags/commits oficiais e localizar modificações. SEC-06 e SEC-12. |
| OpenSSL / JSON / mbstring (opcional) | JWT usa openssl_verify, JSON e mb_strlen quando disponível; runtime OpenSSL da XP desconhecido. | Validar algoritmos/chaves/retornos e extensões no CI. |
| Microsoft Entra ID | OIDC discovery e OAuth code flow com resource (perfil v1); endpoint common default. | Configurar tenant permitido e validar protocolo/biblioteca mantida. |
| Microsoft Graph | Defaults graph.microsoft.com/v1.0; checkMemberGroups e GET user. GraphHelper utiliza token delegado. | Confirmar consentimentos reais, mínimo escopo, limites e erros; evitar Directory.Read.All se endpoint e escopo menores forem suficientes. |
| Azure AD Graph | Mencionado no ticket XP, não é o default do upstream consultado. | Urgência operacional se ainda utilizado no fork real. Inventariar chamadas/permissions e migração. |
| jQuery e interface WP | SettingsPage::maybe_include_jquery; assets CSS e views. Versões e todos templates não verificados. | Herdar versões suportadas pelo core, escaping contextual e teste. |

O endpoint checkMemberGroups suporta no máximo 20 IDs por solicitação. O GraphHelper passa a lista completa sem particionamento demonstrado. A API informa permissões específicas conforme o recurso, contexto delegado ou application-only. Evitar extrapolar a documentação antiga do plugin para permissões atuais. [Microsoft Graph](https://learn.microsoft.com/en-us/graph/api/directoryobject-checkmembergroups?view=graph-rest-1.0).

A listagem raiz pública não mostra composer.json/lock na raiz ou testes/CI. Existe manifest na biblioteca incorporada. Sem subárvore completa, não foi possível gerar SBOM completo nem descartar outras dependências/dev dependencies.

## 3. Advisories consultados

[Packagist — firebase/php-jwt](https://packagist.org/packages/firebase/php-jwt/advisories) apresenta três advisories para o pacote. Consulta cruzada no GitHub Advisory Database e tentativa NVD. A versão e as modificações da cópia XP/upstream impedem concluir automaticamente aplicabilidade.

| Advisory | Faixa publicada / correção | Avaliação do caminho observado |
|---|---|---|
| [CVE-2021-46743 / GHSA-8xf4-w7qw-pjjw](https://github.com/advisories/GHSA-8xf4-w7qw-pjjw) | <6.0.0 / 6.0.0; crítica na base | Key/algorithm confusion sob condições de keyring com tipos diferentes. Helper passa PEM único por tentativa e permite RS256; não demonstrado uso vulnerável. |
| [GHSA-h533-5v22-8vcp](https://github.com/advisories/GHSA-h533-5v22-8vcp) | <2.0.0 / 2.0.0; crítica na base | Aceitação de none em versões antigas. Helper restringe RS256 e biblioteca verifica allowlist. Não se demonstrou aceitação de none no código lido. |
| [CVE-2025-45769 / GHSA-2x45-7fc3-mxwq](https://github.com/advisories/GHSA-2x45-7fc3-mxwq) | <7.0.0 / 7.0.0; baixa na base | Força mínima de chaves. O caso observado usa certificados do IdP; chaves reais e tamanho não examinados. Advisory possui histórico de discussão no [projeto](https://github.com/googleapis/php-jwt/issues/620). |
| SEC-06 (achado próprio) | Sem CVE atribuída | Verificação OpenSSL com teste truthy confirmado no trecho público da biblioteca. Exploração pendente de runtime e caminho de entrada. |

[NVD CVE-2021-46743](https://nvd.nist.gov/vuln/detail/CVE-2021-46743) não retornou linhas legíveis. [Security overview do próprio plugin](https://github.com/psignoret/aad-sso-wordpress/security) consultado mostrou nenhuma política de segurança e nenhum advisory publicado naquela representação. Busca por nome do plugin/CVE não retornou resultado específico confiável. Isso é evidência limitada da consulta, não garantia de ausência de vulnerabilidades.

O mantenedor do pacote original tem releases atuais ([Google APIs PHP JWT](https://github.com/googleapis/php-jwt/releases)). Isso não comprova atualização da cópia incorporada nem adequação de determinada versão à XP. A versão de biblioteca será decisão futura fundamentada.

## 4. Evidências de ferramentas e pendências

- Consulta pública ao GitHub, Packagist, Microsoft e documentação, sem código da XP transmitido. Sem acesso à instância XP.
- git ls-remote não resolveu github.com. Não foi obtido SHA atual, conteúdo binário, hash, histórico completo, lock ou diff do fork.
- Composer 2.11.3 e PHP 8.5.4 detectados localmente. Composer Audit e lint de plugin não executados por ausência de código e manifest/lock completo local. Nenhuma instalação ou atualização de pacote. Verificada localmente a semântica de retorno de OpenSSL 3.5.5 com RSA sintético, conforme SEC-06; versão OpenSSL alvo não determinada.
- Antes do aceite integral: copiar upstream com SHA e licença, produzir hashes e SBOM (incluindo versões/forks de bibliotecas embarcadas), cruzar advisories com caminhos reais, confirmar existência e execução de testes, mapear dependências transitivas e comparar fork XP quando autorizado. Registrar versão de scanner, base e data. No Stage 01 avaliar dependências mantidas com licença compatível, releases verificáveis, suporte PHP/VIP e custo de manutenção.
