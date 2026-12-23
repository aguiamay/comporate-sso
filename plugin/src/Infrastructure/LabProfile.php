<?php
/**
 * Fixed local Keycloak profile.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Infrastructure;

/** Trust configuration exclusively for the local POC. */
final class LabProfile {
	public const ISSUER        = 'https://corporate-sso-keycloak.ddev.site:8443/realms/corporate-sso-lab';
	public const CLIENT        = 'wordpress-lab';
	public const REDIRECT      = 'https://wp.ddev.site/sso-lab/callback';
	public const SITE          = 'https://wp.ddev.site';
	public const SCOPE         = 'wp-lab';
	public const DISCOVERY     = self::ISSUER . '/.well-known/openid-configuration';
	public const AUTHORIZATION = self::ISSUER . '/protocol/openid-connect/auth';
	public const TOKEN         = self::ISSUER . '/protocol/openid-connect/token';
	public const JWKS          = self::ISSUER . '/protocol/openid-connect/certs';
}
