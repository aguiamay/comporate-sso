# Stage 00 — Dependências, proveniência e manutenção

**Data:** 21–22/12/2026. Referência pública [psignoret/aad-sso-wordpress](https://github.com/psignoret/aad-sso-wordpress), versão declarada 0.7.2, complementada com a cópia local [docs/references/aad-sso-wordpress-master](../references/aad-sso-wordpress-master/). O fork XP em produção não está disponível. Resultados de biblioteca e advisories não comprovam vulnerabilidades de produção.

## 1. Proveniência, versões e histórico

O diretório citado no prompt como `references/aad-sso-wordpress-master/` foi encontrado sob `docs/references/aad-sso-wordpress-master/`. A revisão indicada no ZIP original, conforme o prompt Stage 00.A, é `741dde044584c3386ab1745a496491514ff40d60`. O SHA-256 esperado do ZIP é `6b911b5249c0a3a1c70bf4db5d5592143de0247975bf11f70a3166a644f9565f`. A busca pelo ZIP no workspace e por nome nos diretórios Downloads e /tmp não encontrou o arquivo; consulta da página pública do commit retornou erro. A cópia não contém .git próprio. Git do projeto XP está disponível (`2f1f618e909d608eb477c40c92ca5a336df05cca` antes desta etapa, docs/references não rastreado), independente da revisão informada do upstream. Datas dos arquivos extraídos indicam 08/05/2026 no filesystem, sem comprovação de data de commit. A baseline analisada fica identificada pelo SHA informado e pelo inventário/hash por arquivo da seção 5. A autenticidade do ZIP, correspondência byte a byte a esse commit e histórico do upstream não foram verificados de forma independente.

| Evidência | Resultado |
|---|---|
| Cabeçalho do plugin | 0.7.2 em [aad-sso-wordpress.php:3-12](../references/aad-sso-wordpress-master/aad-sso-wordpress.php). |
| Metadados WordPress | [readme.txt:1-10](../references/aad-sso-wordpress-master/readme.txt) informa WP mínimo 4.1, testado até 5.2.3, PHP mínimo 5.6 e stable tag 0.7.0. Não estabelece suporte a versões modernas. |
| Release pública | [v0.7.0](https://github.com/psignoret/aad-sso-wordpress/releases/tag/v0.7.0), commit indicado `905db3a9e001553b71abd8c5ff2e0230bea5b390` no link da página de [releases](https://github.com/psignoret/aad-sso-wordpress/releases); migração de Azure AD Graph para Microsoft Graph. Outubro de 2019 conforme suporte informado no prompt. |
| Branch master | Código indica alterações pós-release, nome Entra ID e versão 0.7.2. Licença com copyright até 2024. Os arquivos locais declaram a mesma versão e nome. SHA indicado no ZIP informado acima; histórico e data do último commit remoto não comprovados. |
| Licença | Plugin MIT ([LICENSE.md](../references/aad-sso-wordpress-master/LICENSE.md)); biblioteca BSD-3-Clause ([LICENSE](../references/aad-sso-wordpress-master/lib/php-jwt/LICENSE) e manifest); preservar avisos. |
| Suporte XP | Informação de ticket, versão Version: 999 e referências Azure AD Graph, aparente anterior à 0.7.0; correções VIP e cache. Evidência fornecida, sem validação por diff. |

A idade da release, metadados obsoletos, ausência de garantia do autor no README e falta de release moderno demonstrado aumentam o risco de manutenção. O master apresenta alterações posteriores, portanto não é possível afirmar abandono completo ou estabelecer uma data de última manutenção. A Microsoft confirmou o fim de acesso estendido a Azure AD Graph em 31/08/2025. [Microsoft](https://learn.microsoft.com/en-us/graph/migrate-azure-ad-graph-overview).

## 2. Componentes técnicos

| Dependência/componente | Evidência e versão conhecida | Risco e ação proposta |
|---|---|---|
| WordPress Core | APIs options, transient, WP_User, WP_Error, authenticate, HTTP API, Settings API. Metadados mínimos acima. | Verificar WP/PHP efetivos, multisite, plugins de autenticação, lifecycle, hooks. |
| PHP | readme mínimo 5.6, funções PHP sessions, JSON, arrays, PRNG, OpenSSL; manifest JWT mínimo 5.3. Runtime alvo não validado. | Modernizar conforme plataformas XP/VIP; revisão de warnings, TypeError, exceções, compatibilidade. |
| firebase/php-jwt | Cópia local em `lib/php-jwt/src/JWT.php` e três exceções, require_once principal 34-37. Namespace `AADSSO\Firebase\JWT`. Código-base do arquivo JWT corresponde à tag 4.0.0; changelog README indica 4.0.0 (17/07/2016), PEAR declara 3.0.0 com paths antigos, Composer sem campo version e lock desatualizado/vazio. | Cópia modificada no namespace e formatação, obsoleta e desatrelada de versão instalada pelo Composer. SEC-06 e SEC-12. |
| OpenSSL / JSON / mbstring (opcional) | JWT usa openssl_verify, JSON e mb_strlen quando disponível; runtime OpenSSL da XP desconhecido. | Validar algoritmos/chaves/retornos e extensões no CI. |
| Microsoft Entra ID | OIDC discovery e OAuth code flow com resource (perfil v1); endpoint common default. | Configurar tenant permitido e validar protocolo/biblioteca mantida. |
| Microsoft Graph | Defaults graph.microsoft.com/v1.0; checkMemberGroups e GET user. GraphHelper utiliza token delegado. | Confirmar consentimentos reais, mínimo escopo, limites e erros; evitar Directory.Read.All se endpoint e escopo menores forem suficientes. |
| Azure AD Graph | Mencionado no ticket XP, não é o default do upstream consultado. | Urgência operacional se ainda utilizado no fork real. Inventariar chamadas/permissions e migração. |
| jQuery e interface WP | SettingsPage::maybe_include_jquery; assets CSS e views. Versão depende do core WP alvo; view/settings.php local revisada. | Herdar versões suportadas pelo core, escaping contextual e teste. |

O endpoint checkMemberGroups suporta no máximo 20 IDs por solicitação. O GraphHelper passa a lista completa sem particionamento demonstrado. A API informa permissões específicas conforme o recurso, contexto delegado ou application-only. Evitar extrapolar a documentação antiga do plugin para permissões atuais. [Microsoft Graph](https://learn.microsoft.com/en-us/graph/api/directoryobject-checkmembergroups?view=graph-rest-1.0).

A cópia local contém 26 arquivos, 12 PHP (2543 linhas), 168.013 bytes. Não contém composer.json/lock na raiz do plugin, vendor, suíte de testes ou CI. A biblioteca tem composer.json/lock e package.xml. README descreve testes antigos, mas os arquivos de teste e configuração PHPUnit citados não se encontram na cópia. O inventário por arquivo cobre tudo que foi disponibilizado, incluindo .gitignore e arquivos binários de tradução. Dependências de WordPress/PHP e plataforma serão resolvidas conforme ambiente futuro.

## 3. Advisories consultados

[Packagist — firebase/php-jwt](https://packagist.org/packages/firebase/php-jwt/advisories) apresenta três advisories para o pacote. Consulta cruzada no GitHub Advisory Database e tentativa NVD. Foi identificada versão-base 4.0.0 do JWT local. Faixas de versão conhecidas tornam aplicável a triagem abaixo, mas a exploração depende do uso concreto da biblioteca e condições do advisory. A versão exata usada pela XP segue desconhecida.

| Advisory | Faixa publicada / correção | Avaliação do caminho observado |
|---|---|---|
| [CVE-2021-46743 / GHSA-8xf4-w7qw-pjjw](https://github.com/advisories/GHSA-8xf4-w7qw-pjjw) | <6.0.0 / 6.0.0; crítica na base | 4.0.0 dentro da faixa publicada; confusão de tipos de chave/algoritmo com keyring de tipos distintos. Helper passa PEM único por tentativa e permite somente RS256, sem escolha de keyring pelo kid. Caminho típico do advisory não demonstrado. Verificação de tipo de chave inadequada demonstrada separadamente em SEC-06. |
| [GHSA-h533-5v22-8vcp](https://github.com/advisories/GHSA-h533-5v22-8vcp) | <2.0.0 / 2.0.0; crítica na base | 4.0.0 fora da faixa <2.0.0; helper restringe RS256 e decode verifica allowlist. Token sintético none efetivamente rejeitado no teste. |
| [CVE-2025-45769 / GHSA-2x45-7fc3-mxwq](https://github.com/advisories/GHSA-2x45-7fc3-mxwq) | <7.0.0 / 7.0.0; baixa na base | 4.0.0 dentro da faixa publicada. Ausência de mínimo de tamanho na biblioteca; uso depende de chaves do IdP, cujo tamanho na XP não foi examinado. Não atribuir vulnerabilidade explorável à XP. Advisory possui histórico de discussão no [projeto](https://github.com/googleapis/php-jwt/issues/620). |
| SEC-06 (achado próprio) | Sem CVE atribuída | Confirmado no código local e reproduzido no helper com certificado EC sintético em JWKS controlado: retorno -1 aceito; RSA inválida rejeitada. Exploração do back-channel Entra real não demonstrada. |

[NVD CVE-2021-46743](https://nvd.nist.gov/vuln/detail/CVE-2021-46743) não retornou linhas legíveis. [Security overview do próprio plugin](https://github.com/psignoret/aad-sso-wordpress/security) consultado mostrou nenhuma política de segurança e nenhum advisory publicado naquela representação. Busca por nome do plugin/CVE não retornou resultado específico confiável. Isso é evidência limitada da consulta, não garantia de ausência de vulnerabilidades.

O mantenedor do pacote original tem releases atuais ([Google APIs PHP JWT](https://github.com/googleapis/php-jwt/releases)). Isso não comprova atualização da cópia incorporada nem adequação de determinada versão à XP. A versão de biblioteca será decisão futura fundamentada.

## 4. Identificação da biblioteca e ferramentas

- `lib/php-jwt/README.md:67-71` referencia a versão 4.0.0 de 17/07/2016. `package.xml` declara release/api 3.0.0 de 22/07/2015 e paths PEAR testes/Authentication ausentes na cópia. `composer.json` exige PHP >=5.3.0 e conserva namespace PSR-4 original; `composer.lock` usa PHP >=5.2.0, listas packages e packages-dev vazias e hash antigo. Nenhum deles sozinho determina a revisão do código.
- A comparação pública de [JWT.php da tag v4.0.0](https://raw.githubusercontent.com/firebase/php-jwt/v4.0.0/src/JWT.php) com o arquivo local teve 348 linhas da representação web recuperadas. Após substituir somente a declaração de namespace local pela original e normalizar espaços de início/fim e linhas vazias em ambos, as 342 linhas não vazias coincidiram integralmente. Assim, versão-base do arquivo JWT identificada com alta confiança. O arquivo físico local tem 370 linhas. Não se trata de comparação byte a byte do pacote inteiro. Tentativa de obter os raws das três exceções da tag retornou erros ou página vazia; localmente as três declaram o namespace modificado e estendem UnexpectedValueException.
- O README local menciona changelog 4.0.0 com late static binding, timestamp e correções de exceção; a versão 3.0.0 pública consultada não tem a mesma implementação. O arquivo local usa static::, timestamp e namespace alterado. [Tag 3.0.0](https://raw.githubusercontent.com/firebase/php-jwt/v3.0.0/src/JWT.php).
- Composer 2.11.3, PHP 8.5.4, OpenSSL 3.5.5. Executados na pasta `lib/php-jwt` com COMPOSER_DISABLE_NETWORK=1 e flags --no-plugins --no-scripts: `composer validate --no-check-publish` retornou 2 (manifest válido, lock desatualizado); `composer audit --locked --format=json` retornou 1 (nenhum pacote instalado/presente para auditar). O próprio pacote-raiz JWT não está listado como dependência no lock. A consulta de advisories por identidade e versão-base foi feita separadamente. Não instalar, atualizar ou regenerar lock.
- Análise estática manual e buscas locais, PHP lint em todos os 12 PHP com sucesso. PHPCS/WPCS/VIPCS, PHPStan/Psalm, PHPUnit/Pest não disponíveis no PATH nem localizados nas pastas de ferramentas consultadas. Testes CLI sintéticos, incluindo SEC-05/06, documentados em [Stage 00.A](STAGE_00A_VALIDATION_REPORT.md).
- O Stage 00 consultou GitHub, Packagist, Microsoft e documentação, e git ls-remote falhou por DNS. No Stage 00.A os 26 arquivos foram examinados e tiveram SHA-256 calculado. Não houve envio de código XP ou acesso à instância XP.
- Pendências para etapas posteriores: recuperar ZIP original/histórico autenticado se disponível, comparar fork XP saneado antes de avaliar produção, obter runtime e versões do core alvo, executar scanners/testes autorizados e selecionar biblioteca mantida com versão fixada. A proveniência residual e os testes integrados não impedem comparar alternativas no Stage 01.

## 5. Inventário físico e SHA-256

Hashes calculados sobre os bytes locais em 22/12/2026, antes dos testes. Caminhos abaixo relativos ao diretório da referência. O hash do manifesto ordenado com linhas de `sha256sum` (incluindo prefixo ./ e LF) é `86075af8c5b132cab90bbad7384a4ac63ad72b027561ab71633ae450ce77f33b`. Conferência após análise consta no relatório de validação.

| Arquivo | Bytes | SHA-256 |
|---|---:|---|
| `.gitignore` | 62 | `594dd4712d1e83669d2606f1d24fc8f5d6d5f543ab61b6ec5d84d36e6efff2a6` |
| `AuthorizationHelper.php` | 4987 | `662c30df785fcfe3d44dc1c6d5274d88dfe4d85619878fba74ffcae2f54d7faf` |
| `CONTRIBUTING.md` | 2961 | `63c5f35b7f252870ef6c841ffb33367c432f14edc18248305879ce5086c66e15` |
| `GraphHelper.php` | 3490 | `17a15e178b6e91f0a95785063c2240dcdb81576eba942db8061463a3f8aace79` |
| `LICENSE.md` | 1167 | `9105239aa222c1a960198facb78b94734dd326c395c89dc08864bdab8fe11668` |
| `README.md` | 17079 | `90ca2efe4c9440ca6cd88f683c65858174cc8f8cdb5e6280661104c51e0bdfa0` |
| `Settings.php` | 9116 | `7390cc97a107074f27473d47aaedd7ee76efb1329157425e2fc7999dd3418dfd` |
| `SettingsPage.php` | 25797 | `1290f025b2b1d7eab4df4840cf8c2cedacd003339996f81fb66137bff0889ceb` |
| `aad-sso-wordpress.php` | 25257 | `2d9a9f3a5962b61c2be8320888945d5dfad99129040ce812a3cbe486f2fb6de6` |
| `index.php` | 27 | `2453d05345c179c9ebb0def8fb45165917acc2112e7df4d3691f5ff2e17505ec` |
| `languages/aad-sso-wordpress-de_DE.mo` | 12240 | `d2e4d53f99c70b3d17bcbea3d9a8b538e51719fe44379f22d3a6d6b07263e8ec` |
| `languages/aad-sso-wordpress-de_DE.po` | 20264 | `6e6cb69eb164f8d65a4cda8e1f1da5f39ef00b3ce9026be7396e294a2f9b3d22` |
| `languages/aad-sso-wordpress.pot` | 10847 | `60f38cd1253bd2c69c94fb9cfca17997acd7ab4c0e9ccea81906ace6e6799abc` |
| `lib/php-jwt/LICENSE` | 1520 | `25af1a7912d5f01fea9c0060e2b186a1605ed23eaa8c904d1111ac64c59cb687` |
| `lib/php-jwt/README.md` | 4382 | `f65837ef981d617246d254d774ace12c01748122cee72a6a0cfac63d01702b2f` |
| `lib/php-jwt/composer.json` | 707 | `3ba88940902d80571f132c8acf909945786930e75219b5b1d98e2f53d69696ea` |
| `lib/php-jwt/composer.lock` | 559 | `75a7b724e3afbb2a6407657bd02431a8b0daafce09412ea79700e3ccffcbfda2` |
| `lib/php-jwt/package.xml` | 2139 | `10111807669c249fb238caa5215af1c3babd11965c1cfb0fc5844debc296a482` |
| `lib/php-jwt/src/BeforeValidException.php` | 104 | `157eacb4960a320da136cec559bc316b5e8ede80edf3ec778a2977cb12820b31` |
| `lib/php-jwt/src/ExpiredException.php` | 100 | `dc021077d9508a6a9fb0e0905a461307979c2189678cdb917179f6836c3addf3` |
| `lib/php-jwt/src/JWT.php` | 13852 | `3152fe93ceda4c1e27941e268165aaee6c1f27ae144f9d5490527b3cb86739a4` |
| `lib/php-jwt/src/SignatureInvalidException.php` | 109 | `653d9addf08b34b4decee77c3b6a01a52280a79f8b6ec9affca3a1f24a65d17d` |
| `login.css` | 266 | `6feb0caa54532f95f07e81f0487353a4a64d070a3dd45b788791b8fa06e4c52e` |
| `readme.txt` | 7762 | `e8b272a372aba88fad83cd6c0a2aef4a320d7296cce6f27172031fd946af4b56` |
| `uninstall.php` | 221 | `ee1bb8c10e12141ddfd2f6fd2a03f40e72aa6973993e2aaef6332c6cd7f31dab` |
| `view/settings.php` | 2998 | `8d7979368884b581c0ac7ba9dc15f3607bc6f6959021369d3a59c7ad4bda4913` |

Os arquivos `.po` e `.pot` têm 81 e 85 entradas msgid respectivamente. O binário .mo foi lido pelo Python gettext, 73 mensagens (inclui metadados), idioma de_DE, UTF-8. O template view/settings.php contém Settings API e links administrativos nonced. A cópia não apresenta outras bibliotecas incorporadas além de php-jwt.
