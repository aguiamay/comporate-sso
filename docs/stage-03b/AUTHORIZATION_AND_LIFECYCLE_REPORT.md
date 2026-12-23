# Autorização e lifecycle D1

Fonte manual local. `corporate_sso_grants` com chave única SHA-256 do par issuer/sub e índice único WP user ID, escopo `wp-lab`, active, blocked, epoch e expires. Tabelas com prefixo WordPress criadas via dbDelta em comando `setup`. `corporate_sso_transactions` state hash único e browser hash com TTL, nonce/verifier mínimos; `corporate_sso_audit` eventos mínimos com correlação, ID WP, timestamp. Não persistir tokens ou segredo do cliente. O marcador usermeta classifica conta gerida mesmo se consulta ao grant falhar; o grant durável é a autoridade de acesso. O domínio depende somente de valores e tempo explícito.

| Operação | Estado e efeito |
|---|---|
| bind | Identidade e WP user explícitos, role/caps subscriber, conflito negado, active=0, sessões anteriores destruídas |
| grant | Active=1, blocked=0 obrigatório, TTL 900 s, nova geração |
| revoke | Active=0, TTL zero, nova geração, destrói sessões |
| block | Active=0, blocked=1, TTL zero, nova geração, destrói sessões |
| reactivate | Exige identidade previamente bloqueada e operação explícita; active=1, blocked=0, TTL 900 s, nova geração |

O grant não é autoridade Entra. Um único sinal local representa autorização e elegibilidade provisória, sem renovação automática. Nenhuma implementação Graph/SCIM/reconciliação. Operador local WP-CLI tem acesso de shell; comandos limitados a fixtures `sso-lab-*` com caps subscriber; usuário administrador WP não é vinculado. Contas não provisionadas pelo login. Role subscriber preservada durante bloqueio; nenhum papel é elevado. A sessão é emitida com geração e TTL, reconsulta estado antes de emitir cookie; determine_current_user exige grant vigente e geração equivalente mais role/caps atuais. `authenticate` nega login nativo para geridos, filtros de application passwords e reset bloqueiam caminhos correspondentes. Sessão antiga não volta a valer após nova concessão. WP_Session_Tokens::destroy_all após persistência; falha na remoção é registrada se detectada, a política continua negando gerações antigas. Nenhum mecanismo de cancelamento de requisição já iniciada. Logout WP nativo termina sessão local, não IdP.

## Evidência executada

Integração usa conta própria `sso-lab-contract-managed` com UUID sintético fixo e conta independente separada. Comandos bind/grant/revoke/block/reactivate, dois tokens reais emitidos por SessionGuard::issue, WP auth cookie verificada e inválida após block, ambas sessões destruídas, independent token preservado, login nativo independente real com senha efêmera, senha gerida negada, tentativa de grant enquanto bloqueado rejeitada. Restauração defensiva de sessão antiga ainda nega por geração e reativação não revive cookie anterior. Usuário WP permanece. Estado final do fixture gerido é revoked. Outros sujeitos/issuer/escopo e grant vencido negam. Fixture Alice/Bob/revoked real Keycloak ainda sem binding; estado classificado e deny-by-default.

Limites: teste real é via WP-CLI e funções/cookies WordPress, dois browsers reais pendentes; REST/admin/AJAX/XML-RPC completos e plugins alternativos pendentes. Não testadas concorrência verdadeira ou falha de réplica/cache, dedup de eventos externos (nenhum canal implementado). CLI explícita é operação síncrona, não prova SLA. Recusa ao grant bloqueado demonstrada. Reautorização exige comando explícito. Não há política de retenção audit final, monitoramento ou retry distribuído.
