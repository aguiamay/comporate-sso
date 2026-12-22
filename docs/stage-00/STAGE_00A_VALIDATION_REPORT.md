# Stage 00.A — Upstream Baseline Verification

**Data:** 22/12/2026. **Resultado:** validação técnica da baseline local concluída; recomendação de prosseguir para Stage 01 após aprovação humana. O código customizado em produção XP permanece indisponível. Os achados abaixo dizem respeito à referência upstream disponibilizada e os ensaios sintéticos; não comprovaram vulnerabilidades na produção XP.

## 1. Baseline analisada

| Item | Evidência |
|---|---|
| Origem informada | [psignoret/aad-sso-wordpress](https://github.com/psignoret/aad-sso-wordpress), ZIP do master fornecido pelo responsável. |
| Local efetivo | `docs/references/aad-sso-wordpress-master/`, divergente do caminho relativo references/ especificado no prompt. [Cópia local](../references/aad-sso-wordpress-master/). |
| Revisão indicada no ZIP | `741dde044584c3386ab1745a496491514ff40d60` (informação do prompt). O diretório extraído não tem .git próprio; acesso à página remota do commit não retornou conteúdo. |
| SHA-256 esperado do ZIP | `6b911b5249c0a3a1c70bf4db5d5592143de0247975bf11f70a3166a644f9565f`. Original não localizado no workspace nem na busca nominal em Downloads e /tmp. Não verificado. |
| Versão e licenças | Plugin 0.7.2 (aad-sso-wordpress.php 3–12), MIT. Biblioteca JWT BSD-3-Clause, arquivo-base da tag 4.0.0 com namespace e formatação modificados. |
| Inventário | 26 arquivos, 168.013 bytes, 12 PHP com 2.543 linhas. 26 hashes individuais, manifestos e versões em [DEPENDENCY_INVENTORY.md](DEPENDENCY_INVENTORY.md). |
| Integridade antes/depois | Os 26 arquivos passaram no `sha256sum -c`. A nova enumeração e manifesto ordenado foram idênticos (cmp exit 0). SHA-256 do manifesto `86075af8c5b132cab90bbad7384a4ac63ad72b027561ab71633ae450ce77f33b`. |
| Git do projeto | HEAD `2f1f618e909d608eb477c40c92ca5a336df05cca`, diferente da revisão upstream informada. A cópia em docs/references estava não rastreada. Nenhum commit foi criado nesta etapa. |
| Metadados WP/PHP | readme indica WP mínimo 4.1, tested up to 5.2.3, PHP mínimo 5.6 e stable tag 0.7.0. Runtime e versões dos projetos XP/VIP desconhecidos. |

A identificação é suficiente para referenciar precisamente o material auditado. O checksum do diretório e o SHA informado não equivalem à validação criptográfica da autenticidade do arquivo original.

## 2. Revisão dos findings do Stage 00

Foram examinados todos os arquivos PHP, manifestos/licenças, arquivos de interface e traduções. As linhas físicas foram atualizadas em [SECURITY_AUDIT.md](SECURITY_AUDIT.md) e [LEGACY_FUNCTIONAL_INVENTORY.md](LEGACY_FUNCTIONAL_INVENTORY.md). A classificação continua qualitativa, considerando condições de exploração.

| ID | Resultado Stage 00.A | Evidência principal na baseline | Severidade / confiança |
|---|---|---|---|
| SEC-01 | Confirmado; teste de matching | Principal 392–417: objetos com oid distinto e mesmo UPN sintético receberam mesmo ID simulado. | Alta / confirmado |
| SEC-02 | Confirmado; teste de role residual | Principal 493–527: falta de grupo retorna erro e role anterior permanece; hooks 73–96 não revogam sessão WP. | Alta / confirmado |
| SEC-03 | Confirmado o caminho alternativo | Principal 67–95, 153–193, 250–390: auto-forward dispensável, autenticação local e perda de gate se configuração incompleta. Credencial válida e políticas do ambiente condicionam exploração. | Alta / configuração |
| SEC-04 | Confirmado o desenho | Principal 421–483, 493–527; SettingsPage 389–423: default e provisioning permissivos conforme configuração; UI de roles não é allowlist no handler. | Alta / configuração |
| SEC-05 | Confirmado; reprodução direta no helper | AuthorizationHelper 109–156 e JWT 67–135: tokens RSA assinados com audience, issuer ou tenant divergentes, claims obrigatórias ausentes e exp não numérico aceitos. | Média / confirmado |
| SEC-06 | Confirmado; reprodução direta no helper | JWT 107–110, 218–232; AuthorizationHelper 122–144: retorno -1 de OpenSSL aceito com x5c EC sintético e token rotulado RS256; também aceita assinatura EC válida com label RS256. Com RSA ensaiada, assinatura inválida rejeitada. | Média / confirmado |
| SEC-07 | Confirmado; teste de transação e nonce | Principal 258–276,548–552,723–742; Helper 21–38,50–64,151–155: state/nonce iguais, sem PKCE, estado retido e nonce booleano aceito no helper. | Média / confirmado |
| SEC-08 | Confirmado; demonstração com stub | Settings 211–250: zero chamadas com cache presente, uma com refresh GET. | Média / confirmado |
| SEC-09 | Confirmado o caminho de confiança | Settings 211–250,259–291: metadata sintética alterou client_id; URLs têm origem configurável. | Média / configuração |
| SEC-10 | Confirmado; teste de hook | Principal 668–707: hook recebe marcador mesmo com debug falso. Graph 97–105 inclui corpo/cabeçalho. | Média / confirmado |
| SEC-11 | Confirmado; teste de token retido | Helper 75–99: access token sintético ficou em sessão sem id_token. SettingsPage 517–523,712–719 renderiza secret. | Média / confirmado |
| SEC-12 | Confirmado; confiança elevada | Principal 34–37, README biblioteca 67–71, JWT.php, Composer/PEAR: arquivo-base 4.0.0 identificado, lock vazio e inconsistente. | Média / confirmado (antes provável) |
| SEC-13 | Confirmada lacuna de defesa | SettingsPage 29–42,61–118,162–188, view 14–68. Nonce presente, capability no menu, ausente no handler. Não comprovada obtenção de nonce de outro perfil. | Baixa / defense-in-depth |

**Refutados:** nenhum dos 13 identificadores precisou ser encerrado. Foram refinadas premissas específicas: o JWT tem arquivo-base v4.0.0 identificável, array de JWKS vazio foi rejeitado no ensaio, HS256 e none foram rejeitados, e erro de OpenSSL ficou reproduzido sob chave EC sintética. A severidade dos 13 registros foi preservada, incluindo SEC-06, cujo cenário local depende de controle da resposta de token e do conjunto de chaves. Não foi demonstrado caminho externo de manipulação do back-channel legítimo Entra.

### Novos achados

| ID | Evidência | Severidade / confiança |
|---|---|---|
| SEC-14 | Principal 373–383 injeta error_description não escapado em WP_Error. Marcador inerte preservado no teste. WP 6.3.2 imprime erros sem sanitização no sink de login; core master consultado usa wp_admin_notice com wp_kses_post. Risco de XSS condicionado à versão, filtros e vítima. | Média / configuração |
| SEC-15 | SettingsPage 74–118: redirect para invalid_json sem retorno, sobrescrita de opção e exclusão do arquivo de origem mesmo diante de JSON inválido. Confirmados com opção em memória e arquivo temporário sintético; inclui mapa legado referenciando variável indefinida. | Média / confirmado |
| SEC-16 | SettingsPage 123–156: avisos globais acionados por GET, path da configuração em mensagem, uso da constante sem verificar definição. Error obtido no PHP 8.5.4 sem constante. Risco limitado à resposta/admin e exposição de caminho. | Baixa / confirmado |

| Severidade | Stage 00 | Stage 00.A |
|---|---:|---:|
| Crítica | 0 | 0 |
| Alta | 4 | 4 |
| Média | 8 | 10 |
| Baixa | 1 | 2 |
| Total | 13 | 16 |

Confiança consolidada: 11 confirmados no código analisado, 4 dependentes de configuração, 1 defense-in-depth, 0 prováveis, 0 exclusivos de runtime, 0 não aplicáveis. SEC-12 mudou de provável para confirmado. A aceitação indevida de assinaturas no helper é concreta em laboratório; a severidade média reflete os pré-requisitos adicionais necessários para explorar o fluxo real. Nenhum CVSS foi inventado.

## 3. Ferramentas e comandos

Todas as verificações foram realizadas localmente sobre os arquivos públicos e em laboratório CLI sintético ou por consulta de fontes públicas. O WordPress real não foi carregado. Não foram instaladas ferramentas/dependências.

| Ferramenta | Comando/escopo | Resultado |
|---|---|---|
| Git 2.53.0 | `git status --short`, `git rev-parse --show-toplevel HEAD`, `git ls-files`, find de .git/AGENTS | Git do projeto acessível; upstream como diretório extraído, sem Git próprio. AGENTS.md aplicável não localizado. |
| GNU sha256sum, find, sort, xargs e cmp (versões individuais não aferidas) | Na baseline, `find . -type f -print0 \| sort -z \| xargs -0 sha256sum`, manifesto antes/depois, `sha256sum -c /tmp/xp-sso-stage00a-before.sha256`, `cmp /tmp/xp-sso-stage00a-before.sha256 /tmp/xp-sso-stage00a-after.sha256` | 26/26 OK, inventário e hashes idênticos, exit 0. |
| PHP 8.5.4, OpenSSL 3.5.5 | `find . -type f -name '*.php' -print0 \| sort -z \| xargs -0 -n 1 php -l` | 12/12 sem erro de sintaxe. `php -m` confirma módulos OpenSSL, JSON, hash, mbstring e session. Lint verifica sintaxe, sem garantir compatibilidade com WP/VIP. |
| ripgrep 16.0.0, nl, sed, leitura manual | `rg -n 'function \|add_(action\|filter)\|apply_filters\|do_action\|register_(activation\|deactivation)_hook\|\$_(GET\|POST\|SERVER\|REQUEST\|SESSION)\|wp_remote\|wp_redirect\|wp_safe_redirect\|file_get_contents\|unlink\(' --glob '*.php' .`, revisão integral dos PHP e manifestos | Entradas, funções, hooks, chamadas externas e persistência confrontados com os findings; referências físicas revalidadas. Análise estática textual/manual, sem relatório de SAST especializado. |
| Composer 2.11.3 (na pasta lib/php-jwt) | `COMPOSER_DISABLE_NETWORK=1 composer --no-plugins --no-scripts validate --no-check-publish` | Exit 2: composer.json válido, composer.lock desatualizado. |
| Composer 2.11.3 (mesma pasta) | `COMPOSER_DISABLE_NETWORK=1 composer --no-plugins --no-scripts audit --locked --format=json` | Exit 1: nenhum pacote instalado/encontrado para auditoria. Lock vazio, não abrange pacote-raiz JWT manualmente incluído. Não é um audit limpo. |
| Python 3.14.4 | pathlib/hashlib, leitura de .mo por gettext.GNUTranslations, script de consistência documental | 26 arquivos e 168.013 bytes, catálogo de_DE UTF-8 com 73 entradas incluindo metadados. Hashes conferidos. |
| Consulta web (versão não exposta) e comparação textual JS | Tag JWT v4.0.0 raw em 7 janelas, regex de numeração L, mapa de 348 linhas; trim e filtro de vazios, substituição do namespace local somente em memória; igualdade linha a linha | 342 linhas não vazias iguais; README local declara 4.0.0, PEAR 3.0.0. Identificação da base do arquivo principal; comparação das três exceções remotas indisponível. [JWT v4.0.0](https://raw.githubusercontent.com/firebase/php-jwt/v4.0.0/src/JWT.php). |
| Consulta de advisories | Reconsulta Packagist e três GHSA publicadas para firebase/php-jwt, cotejo das faixas e paths | CVE-2021-46743 (<6), CVE-2025-45769 (<7), GHSA-h533-5v22-8vcp (<2). Aplicabilidade analisada em [Dependências](DEPENDENCY_INVENTORY.md). RS256 e keyring PEM único restringem cenário de confusão de algoritmos; none rejeitado. |
| PHP/OpenSSL isolado | `php -d display_errors=stderr /tmp/xp-sso-stage00a-probe.php "$PWD/docs/references/aad-sso-wordpress-master"` executado no root do projeto | Helpers e métodos originais com stubs in-memory e certificados gerados em memória. Resultado na seção 4. Script temporário reproduzido no apêndice deste relatório. |
| PHPCS/WPCS/VIPCS; PHPStan/Psalm; Pest/PHPUnit | `command -v`, busca direcionada nas pastas locais de tooling | Ferramentas não disponibilizadas. Nenhuma instalação; resultados desses scans não aferidos. |

Skill OWASP solicitada no Stage 00 foi utilizada como referência metodológica, incluindo as páginas checklist, PHP e supply chain já consultadas. Busca dirigida de cópia local em docs/references, .codex e .claude não encontrou uma cópia revisada. O snapshot público do [SKILL.md](https://github.com/agamm/claude-code-owasp/blob/bfaf257b2859986a6a84d2b7491e1fab2218cd53/.claude/skills/owasp-security/SKILL.md) no SHA bfaf257b2859986a6a84d2b7491e1fab2218cd53 foi reconsultado; referências complementares continuam as do Stage 00 na branch main. Mapeamento ASVS L2/L3 e controles específicos no relatório de auditoria. Não constitui certificação de conformidade.

## 4. Testes CLI sintéticos

O harness inclui o arquivo principal original com mínimo de funções simuladas para impedir atividade WordPress/HTTP. wp_remote_get e wp_remote_post aceitam apenas URLs fictícias e retornam fixtures locais. Certificados RSA 2048 e EC P-256 autoassinados gerados em memória pelo OpenSSL. WP_User e WP_Error são doubles, banco e cache em memória, sem credenciais ou dados da XP. A prova de migração opera apenas em um arquivo criado via tempnam fora do projeto. Nenhum navegador, serviço remoto ou aplicação WordPress iniciado.

| Ensaio | Resultado observado |
|---|---|
| ID Token RSA válido e claims corretas | Aceito. |
| aud, iss, tid divergentes, individualmente | Todos aceitos. |
| iss/aud/tid/exp/iat/sub ausentes, individualmente | Todos aceitos. |
| exp textual não numérico | Aceito. |
| nonce divergente / nonce ausente | Rejeitados (nonce ausente gera warning em AuthorizationHelper 151). |
| nonce booleano true, esperado string não vazia | Aceito por comparação frouxa. |
| exp vencido / iat futura / nbf futura | Rejeitados pelas exceções da biblioteca. |
| Assinatura RSA inválida, HS256, none | Rejeitados. |
| Certificado EC em JWKS sintético, assinatura DER inválida sob RS256 | openssl_verify retornou -1; helper aceitou. |
| Certificado EC em JWKS sintético, assinatura EC válida rotulada RS256 | Aceito. |
| Array keys vazio | DomainException, rejeitado. |
| Erro GET com markup inerte | WP_Error preservou o markup. Não se executou script ou HTML em browser. |
| Aviso de migração sem constante | Error em PHP 8.5.4. |
| Migração de JSON inválido em fixture temporária | Redirect invalid_json seguido de success. Opção simulada sobrescrita, fixture deletada. Warning de índice openid_configuration_endpoint ausente em SettingsPage 428. |
| Dois oids sintéticos com mesmo UPN | Mesmo ID local 42 em WP_User simulado. |
| Sem grupos com fallback vazio | WP_Error, role anterior editor retida, warning da variável aad_user_id indefinida. |
| Início e mismatch de state | state=nonce; sem code_challenge; valor retido após mismatch. |
| Cache presente, sem e com refresh GET | 0 e 1 chamadas de discovery respectivamente, interceptadas pelo stub. |
| Metadata inclui client_id | Atribuiu valor da metadata em settings. |
| Resposta token sem id_token | Access token sintético permaneceu em sessão simulada. |
| aadsso_debug_log com debug falso | Hook recebeu marcador sintético. |

Estes resultados confirmam decisões internas dos métodos originais nas condições do harness. Aceitação de token com erro de assinatura requer a combinação testada e uma origem de chaves controlada. Não há evidência de que esse cenário seja alcançável por usuário remoto contra Entra legítimo. Não foram executadas sessões, cookies, handlers Core da WP, DB, CSP ou controles VIP reais. O teste SEC-14 foi limitado a texto inerte em WP_Error e rastreio estático dos sinks do core, sem prova de XSS em runtime.

## 5. Riscos para Stage 01

- Vínculo imutável, autorização explícita, deny-by-default, governança de desligamento e role manual/gerida, revogação de sessões e canais alternativos permanecem requisitos obrigatórios. A evidência SEC-01/02/03/04 reforça a prioridade.
- Exigir biblioteca mantida e verificação de algoritmo, tipo de chave, issuer/audience/tenant/subject, claims temporais e state/nonce/PKCE conforme protocolo escolhido. SEC-05/06/07 e SEC-12 comprovam a necessidade de critérios negativos de autenticação.
- Configuração de confiança/metadata, SSRF, refresh de cache, secrets/logs, erros e operações administrativas (SEC-08 a 11, SEC-13 a 16) devem ser avaliados como critérios de seleção/migração, incluindo WordPress alvo e suporte VIP.
- Validação de SLO de revogação, licenças, definição de IAM e compatibilidade VIP continuam necessárias. Testes integrados, scans automatizados e risco real do fork XP devem ser tratados antes da adoção/implantação.

## 6. Critérios de aceite do Stage 00.A

| Critério | Resultado |
|---|---|
| Recuperar contexto e preservar IDs/requisitos | Atendido. Todos os documentos Stage 00 lidos; SEC-01 a SEC-13 preservados, requisitos GOV e decisões de protocolo mantidos. |
| Identificar e inventariar baseline física | Atendido quanto à cópia fornecida, 26 arquivos/hashes, versão, licenças, manifests. |
| Autenticar ZIP/commit e histórico Git remoto | Não atendido. ZIP original ausente, revisão informada no prompt, diretório sem histórico e página do commit inacessível. Trata-se de limitação de proveniência não bloqueante para avaliação comparativa. |
| Revalidar findings e áreas não examinadas | Atendido. 13 revalidados, três novos, referências locais e novos testes. |
| Avaliar biblioteca incorporada e advisories | Atendido na base de código, identidade da versão-base e advisories. Autenticação de todos os arquivos da distribuição e exploração em ambiente XP seguem pendentes. |
| Skill versionada local | Parcial. Referência pública identificada, cópia revisada local ausente; método e versão principal documentados. |
| PHP lint | Atendido (12/12). |
| PHPCS/WPCS/VIPCS e SAST especializado | Não executados por indisponibilidade e restrição a instalar. Análise estática manual realizada. |
| Teste isolado para esclarecer findings | Atendido com stubs/fixtures sintéticas e chaves de laboratório. Integração WP e VIP seguem futuras. |
| Preservação upstream | Atendido. 26/26 hashes após análise, comparação de manifesto idêntica. |
| Documentos atualizados e relatório criado | Atendido. Ver [PROJECT_STATE](../PROJECT_STATE.md), [aceite](STAGE_00_ACCEPTANCE.md), [auditoria](SECURITY_AUDIT.md), [dependências](DEPENDENCY_INVENTORY.md), [discovery](DISCOVERY_REPORT.md) e [inventário funcional](LEGACY_FUNCTIONAL_INVENTORY.md). |
| Nenhuma implementação ou escolha OIDC/SAML | Atendido. Stage 01 não iniciado. |

## 7. Recomendação fundamentada

**Prosseguir para a avaliação de alternativas no Stage 01, após aprovação humana.** Há referência local reproduzível para os propósitos de descoberta e comparação. Os requisitos de governança e risco estão estabelecidos e a auditoria tem linhas físicas e evidência adicional.

- Bloqueador real para iniciar Stage 01 é o aceite/decisão humana exigido pelo prompt. As informações IAM, suporte VIP e requisitos mandatórios devem ser validadas durante a comparação. Uma alternativa final sem suporte/requisitos essenciais comprováveis permanece pendente.
- Pendências de proveniência do ZIP, histórico de upstream, fork XP, scanners não instalados, ambiente de integração, custos/licenças e testes de SLO podem seguir em fases adequadas. A ausência do fork XP limita avaliação de produção; não impede o desenho de alternativas de uma nova solução.
- A recomendação não constitui aprovação para implantar ou reutilizar o upstream. Adoção em produção dependerá de arquitetura aprovada, remediação dos riscos, testes, revisão de segurança e aceite operacional.

## Apêndice — Harness de laboratório

O teste abaixo foi executado em arquivo temporário `/tmp/xp-sso-stage00a-probe.php`, SHA-256 `1d718f8b1ac21b9f3307bf8babff3c54ff67d34faeb981c946dcca4bb4a260cd`. Reproduzir exclusivamente em CLI local com fixtures sintéticas e caminho da referência como argumento. Este registro permite revisar exatamente o que foi ensaiado.

```php
<?php
// Local-only test harness. No WordPress runtime, sockets, real accounts, or secrets.
$root = $argv[1];
define('ABSPATH', '/synthetic/');
function plugin_dir_url($file) { return 'https://example.invalid/plugin/'; }
function plugin_dir_path($file) { return dirname($file); }
function get_option($name, $default = false) { return $GLOBALS['fixture_options'] ?? []; }
function get_transient($name) { return $GLOBALS['fixture_transient'] ?? []; }
function set_transient($name, $value, $ttl) {}
function is_admin() { return false; }
function plugin_basename($file) { return basename($file); }
function add_filter(...$args) {}
function add_action(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function __($s, $domain = '') { return $s; }
function esc_html($s) { return htmlspecialchars($s); }
function esc_html__($s, $domain = '') { return esc_html($s); }
function do_action(...$args) { if ($args[0] === 'aadsso_debug_log') { $GLOBALS['fixture_logs'][] = $args[1]; } }
function apply_filters($name, $value) { return $value; }
function wp_remote_get($url) {
    if ($url === 'https://example.invalid/keys') { return ['body' => json_encode($GLOBALS['fixture_jwks'])]; }
    if ($url === 'https://example.invalid/discovery') { $GLOBALS['fixture_discovery_calls']++; return ['body' => json_encode($GLOBALS['fixture_metadata'])]; }
    throw new LogicException('Unexpected request in fixture');
}
function wp_remote_retrieve_body($response) { return $response['body']; }
class WP_User {
    public $roles = ['editor'];
    public function __construct(public $ID) {}
    public function set_role($role) { $this->roles = $role === '' ? [] : [$role]; }
    public function add_role($role) { $this->roles[] = $role; }
}
function get_user_by($field, $value) { return $value === 'synthetic@example.invalid' ? new WP_User(42) : false; }
class WP_Error {
    public function __construct(public $code, public $message) {}
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_post($url, $args) { if ($url !== 'https://example.invalid/token') { throw new LogicException('Unexpected request in fixture'); } return ['body' => json_encode(['access_token'=>'SYNTHETIC_ACCESS_TOKEN','token_type'=>'Bearer'])]; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'synthetic-approved' && $action === 'aadsso_migrate_from_json'; }
function admin_url($path) { return 'https://example.invalid/admin/' . $path; }
function wp_redirect($url) { $GLOBALS['fixture_redirects'][] = $url; return true; }
function update_option($key, $value) { $GLOBALS['fixture_option'] = $value; return true; }
function delete_transient($name) {}
function sanitize_text_field($s) { return is_string($s) ? trim(strip_tags($s)) : ''; }
require $root . '/aad-sso-wordpress.php';
use AADSSO\Firebase\JWT\JWT;
function run_case($name, $callback) {
    try {
        $result = $callback();
        echo $name, ': ', $result, PHP_EOL;
    } catch (Throwable $e) {
        echo $name, ': rejected ', get_class($e), PHP_EOL;
    }
}
function cert_key(array $config) {
    $key = openssl_pkey_new($config);
    if (!$key) { throw new RuntimeException('Key generation failed'); }
    $csr = openssl_csr_new(['commonName' => 'stage00a synthetic'], $key, ['digest_alg' => 'sha256']);
    $cert = openssl_csr_sign($csr, null, $key, 1, ['digest_alg' => 'sha256']);
    if (!$cert || !openssl_x509_export($cert, $pem)) { throw new RuntimeException('Certificate generation failed'); }
    $x5c = preg_replace('/-----[^-]+-----|\s+/', '', $pem);
    return [$key, $pem, $x5c];
}
function set_jwks($x5c) { $GLOBALS['fixture_jwks'] = ['keys' => [['kid' => 'fixture', 'x5c' => [$x5c]]]]; }
$settings = new AADSSO_Settings();
$settings->jwks_uri = 'https://example.invalid/keys';
$settings->client_id = 'expected-client';
$nonce = 'synthetic-nonce';
$claims = ['nonce' => $nonce, 'iss' => 'https://example.invalid/issuer', 'aud' => 'expected-client', 'tid' => 'synthetic-tenant', 'sub' => 'synthetic-sub', 'oid' => 'synthetic-object', 'exp' => time()+300, 'iat' => time()-10];
[$rsa, $rsaPem, $rsaX5c] = cert_key(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
set_jwks($rsaX5c);
$validate = function($jwt) use ($settings, $nonce) { AADSSO_AuthorizationHelper::validate_id_token($jwt, $settings, $nonce); return 'accepted'; };
$jwt = JWT::encode($claims, $rsa, 'RS256', 'fixture');
run_case('valid_RSA', fn() => $validate($jwt));
foreach (['aud'=>'other-client', 'iss'=>'https://other.invalid/issuer','tid'=>'other-tenant','nonce'=>'different','exp'=>time()-1,'iat'=>time()+1000,'nbf'=>time()+1000] as $field=>$value) {
    run_case('changed_'.$field, fn() => $validate(JWT::encode(array_replace($claims, [$field=>$value]), $rsa, 'RS256')));
}
foreach (['iss','aud','tid','exp','iat','sub','nonce'] as $field) {
    $missing = $claims;
    unset($missing[$field]);
    run_case('missing_'.$field, fn() => $validate(JWT::encode($missing, $rsa, 'RS256')));
}
run_case('non_numeric_exp', fn() => $validate(JWT::encode(array_replace($claims, ['exp'=>'synthetic-invalid']), $rsa, 'RS256')));
run_case('boolean_nonce', fn() => $validate(JWT::encode(array_replace($claims, ['nonce'=>true]), $rsa, 'RS256')));
$parts = explode('.', $jwt);
$parts[2] = JWT::urlsafeB64Encode(str_repeat('X', 256));
run_case('invalid_RSA_signature', fn() => $validate(implode('.', $parts)));
run_case('HS256_denied', fn() => $validate(JWT::encode($claims, 'synthetic-HMAC-key-long-enough-test', 'HS256')));
$unsigned = JWT::urlsafeB64Encode(json_encode(['alg'=>'none'])).'.'.JWT::urlsafeB64Encode(json_encode($claims)).'.';
run_case('none_denied', fn() => $validate($unsigned));
// Incompatible EC certificate supplied by the synthetic JWKS; Entra RSA keys were not used.
[$ec, $ecPem, $ecX5c] = cert_key(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
set_jwks($ecX5c);
$message = $parts[0].'.'.$parts[1];
$invalidSignature = 'synthetic-malformed-der';
echo 'EC_malformed_signature_OpenSSL_return: ', var_export(openssl_verify($message, $invalidSignature, $ecPem, OPENSSL_ALGO_SHA256), true), PHP_EOL;
run_case('EC_malformed_signature_RS256_label', fn() => $validate($message.'.'.JWT::urlsafeB64Encode($invalidSignature)));
run_case('EC_signature_RS256_label', fn() => $validate(JWT::encode($claims, $ec, 'RS256')));
$GLOBALS['fixture_jwks'] = ['keys' => []];
run_case('empty_JWKS', fn() => $validate($jwt));
$plugin = (new ReflectionClass(AADSSO::class))->newInstanceWithoutConstructor();
$_GET = ['error' => 'synthetic_error', 'error_description' => '<b>STAGE00A_INERT_MARKER</b>'];
$err = $plugin->authenticate(null, '', '');
echo 'error_markup_preserved: ', str_contains($err->message, '<b>STAGE00A_INERT_MARKER</b>') ? 'yes' : 'no', PHP_EOL;
$admin = (new ReflectionClass(AADSSO_Settings_Page::class))->newInstanceWithoutConstructor();
$_GET = ['aadsso_migrate_from_json_status'=>'manual'];
ob_start();
try { $admin->notify_json_migrate_status(); echo 'notice_rendered'; }
catch (Throwable $e) { $noticeError = get_class($e); }
ob_end_clean();
echo 'notice_missing_constant: ', $noticeError ?? 'no_error', PHP_EOL;
$fixturePath = tempnam(sys_get_temp_dir(), 'xp-stage00a-migration-');
file_put_contents($fixturePath, '{invalid JSON');
define('AADSSO_SETTINGS_PATH', $fixturePath);
$_GET = ['aadsso_nonce'=>'synthetic-approved'];
$GLOBALS['fixture_redirects'] = [];
$GLOBALS['fixture_option'] = ['original' => true];
$admin->maybe_migrate_settings();
echo 'invalid_migration_redirects: ', implode(',', array_map(fn($url)=>parse_url($url, PHP_URL_QUERY), $GLOBALS['fixture_redirects'])), PHP_EOL;
echo 'invalid_migration_overwrote_option: ', isset($GLOBALS['fixture_option']['original']) ? 'no' : 'yes', PHP_EOL;
echo 'invalid_migration_deleted_fixture: ', file_exists($fixturePath) ? 'no' : 'yes', PHP_EOL;
if (file_exists($fixturePath)) { unlink($fixturePath); }

$pluginSettings = new AADSSO_Settings();
$pluginSettings->field_to_match_to_upn = 'email';
$pluginSettings->authorization_endpoint = 'https://example.invalid/authorize';
$pluginSettings->aad_group_to_wp_role_map = ['expected-group'=>'editor'];
$pluginSettings->enable_aad_group_to_wp_role = true;
$prop = new ReflectionProperty(AADSSO::class, 'settings');
$prop->setValue($plugin,$pluginSettings);
$subject1 = (object)['upn'=>'synthetic@example.invalid','oid'=>'first'];
$subject2 = (object)['upn'=>'synthetic@example.invalid','oid'=>'second'];
$matched1 = $plugin->get_wp_user_from_aad_user($subject1, null);
$matched2 = $plugin->get_wp_user_from_aad_user($subject2, null);
echo 'same_UPN_distinct_oid_same_local_ID: ', $matched1->ID === $matched2->ID ? 'yes' : 'no', PHP_EOL;
set_error_handler(function($severity,$message){echo 'fixture_warning: ', $message, PHP_EOL; return true;});
$staleUser = new WP_User(42);
$roleError = $plugin->update_wp_user_roles($staleUser, (object)['value'=>[]]);
restore_error_handler();
echo 'group_removal_denied_login: ', $roleError instanceof WP_Error ? 'yes' : 'no', PHP_EOL;
echo 'group_removal_previous_role_remains: ', in_array('editor', $staleUser->roles, true) ? 'yes' : 'no', PHP_EOL;
$state = $plugin->get_login_url();
parse_str(parse_url($state, PHP_URL_QUERY), $params);
echo 'state_equals_nonce: ', $params['state'] === $params['nonce'] ? 'yes' : 'no', PHP_EOL;
echo 'authorize_PKCE_present: ', isset($params['code_challenge']) ? 'yes' : 'no', PHP_EOL;
$_GET=['code'=>'synthetic-code','state'=>'wrong-state'];
$plugin->authenticate(null,'','');
echo 'state_retained_after_mismatch: ', isset($_SESSION['aadsso_antiforgery-id']) ? 'yes' : 'no', PHP_EOL;
$GLOBALS['fixture_options'] = ['openid_configuration_endpoint'=>'https://example.invalid/discovery'];
$GLOBALS['fixture_transient'] = ['token_endpoint'=>'https://example.invalid/cached-token'];
$GLOBALS['fixture_metadata'] = ['client_id'=>'metadata-overrides-local','token_endpoint'=>'https://example.invalid/token'];
$GLOBALS['fixture_discovery_calls'] = 0;
$_GET=[];
AADSSO_Settings::init();
echo 'discovery_calls_with_cache: ', $GLOBALS['fixture_discovery_calls'], PHP_EOL;
$_GET=['aadsso_reload_openid_config'=>'fixture'];
$loaded=AADSSO_Settings::init();
echo 'discovery_calls_with_refresh: ', $GLOBALS['fixture_discovery_calls'], PHP_EOL;
echo 'metadata_overrides_client_id: ', $loaded->client_id === 'metadata-overrides-local' ? 'yes' : 'no', PHP_EOL;
AADSSO_AuthorizationHelper::get_and_process_access_token('synthetic', $loaded);
echo 'token_retained_without_id_token: ', ($_SESSION['aadsso_access_token'] ?? null) === 'SYNTHETIC_ACCESS_TOKEN' ? 'yes' : 'no', PHP_EOL;
$GLOBALS['fixture_logs']=[];
AADSSO::debug_log('synthetic-claim-marker',50);
echo 'log_hook_runs_with_debug_false: ', in_array('synthetic-claim-marker',$GLOBALS['fixture_logs'],true) ? 'yes' : 'no', PHP_EOL;
```
