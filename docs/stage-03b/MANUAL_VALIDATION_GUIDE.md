# Guia manual — laboratório local

Pré-condição: DDEV `wp` e Keycloak em execução. WordPress https://wp.ddev.site/wp-login.php e [console Keycloak](https://corporate-sso-keycloak.ddev.site:8443/admin/). Nenhum sistema corporativo.

## 1. Configurar cliente e fixtures

No realm `corporate-sso-lab`, abra Clients → wordpress-lab. Confirme Client authentication ON, Standard flow ON, Direct access grants OFF, redirect exato `https://wp.ddev.site/sso-lab/callback`, PKCE S256 e RS256. Em Credentials, copie o segredo para arquivo local `lab/keycloak/.local/client-secret` com acesso somente ao proprietário (`chmod 600 lab/keycloak/.local/client-secret`), ou disponibilize `CORPORATE_SSO_LAB_SECRET` ao runtime local. Não cole segredo no chat, comando shell ou Git. O arquivo está ignorado e fora do document root. O bootstrap relê a configuração a cada request. Sem segredo o fluxo nega.

Em Users, localize `alice-lab` e `bob-lab`, crie `revoked-lab` caso ausente, defina senhas fictícias no console e anote os UUIDs de cada usuário (campo ID, identidade imutável; não usar email). Os seguintes WP users foram criados no Stage 03.B, inicialmente sem grants:

| WP login | ID observado | Pessoa Keycloak |
|---|---:|---|
| sso-lab-alice | 2 | alice-lab |
| sso-lab-bob | 3 | bob-lab |
| sso-lab-revoked | 4 | revoked-lab |
| sso-lab-independent | 5 | conta independente, sem vínculo |

Os IDs podem variar em outra instalação. Inspecionar `wp user get <login> --field=ID` antes de vincular. Execute a partir do host DDEV existente:

```bash
docker exec -it ddev-wp-web bash
cd /mnt/corporate-sso
export PATH="$PWD/.tools:$PATH"
composer check
wp --path=/var/www/html corporate-sso setup
wp --path=/var/www/html corporate-sso bind 2 UUID_ALICE
wp --path=/var/www/html corporate-sso bind 3 UUID_BOB
wp --path=/var/www/html corporate-sso bind 4 UUID_REVOKED
wp --path=/var/www/html corporate-sso grant 2
wp --path=/var/www/html corporate-sso block 4
wp --path=/var/www/html user update 5 --prompt=user_pass
```

Substituir placeholders pelos UUIDs reais do realm. Binding é única operação, se já existir não repetir. Alice tem grant 15 minutos; Bob tem vínculo porém nenhum grant; quarto perfil bloqueado. Comando user update usa entrada interativa local para senha nativa fictícia, não incluí-la em histórico shell. Qualquer renovação de grant é explícita.

## 2. Testes manuais

- [ ] Navegador independente: login nativo `sso-lab-independent`, perfil WP acessível.
- [ ] Navegador A: botão Entrar com SSO, alice-lab, consentimento se solicitado, retorno profile.php, WP ID 2 e subscriber.
- [ ] Navegador B separado: mesma Alice, nova sessão.
- [ ] Navegador C: Bob, autenticação IdP aceita, WordPress apresenta mensagem de acesso negado, nenhum usuário criado.
- [ ] Navegador separado: revoked-lab, negação mesmo com identidade IdP autenticada.
- [ ] Executar `wp --path=/var/www/html corporate-sso block 2`, atualizar A/B, ambos perdem acesso, independente mantém sessão. `wp user get 2 --field=ID` preservado.
- [ ] Tentar `corporate-sso grant 2` enquanto bloqueado, comando falha. Executar `corporate-sso reactivate 2` e autenticar novamente; sessão antiga não pode ser reutilizada.
- [ ] Testar `corporate-sso revoke 2`, atualizar perfil protegido; nova autenticação nega até `corporate-sso grant 2` explícito.
- [ ] Verificar login nativo e recuperação de senha de gerido negados, conta independente intacta. Validar REST/protected surfaces usando apenas contas fictícias.
- [ ] Logout WordPress local; sessão WP invalidada, IdP pode continuar logado e um próximo SSO pode reutilizar IdP.
- [ ] Deixar grant expirar 15 min, recarregar e confirmar negação. Revisar eventos de audit somente por tipo/correlação/ID, sem copiar protocolo ou credencial.

Não interromper o Keycloak ou alterar chaves durante sessões de outros testes sem coordenar. Para indisponibilidade/rotação, reproduzir em revisão controlada no laboratório, confirmar HTTPS e retorno seguro. Este guia não foi integralmente executado pelo assistente porque segredo local e UUIDs ainda não estão disponíveis. Os testes automatizados de contrato e governança já passaram, e o botão é visível. O WP-CLI foi executado apenas em `wp` e o ambiente se mantém ativo.
