<?php
/**
 * Durable laboratory grants and one-use transactions.
 *
 * @package CorporateSso
 */

namespace CorporateSso\WordPress;

use CorporateSso\Application\GrantRepository;
use CorporateSso\Application\LoginTransaction;
use CorporateSso\Domain\AccessGrant;
use CorporateSso\Domain\Identity;
use CorporateSso\Infrastructure\LabProfile;
use RuntimeException;
use wpdb;

/** Custom tables provide uniqueness and atomic writes; no persistent positive cache. */
final class LabStore implements GrantRepository {
	/**
	 * Grant table.
	 *
	 * @var string
	 */
	private string $grants;
	/**
	 * Transaction table.
	 *
	 * @var string
	 */
	private string $transactions;
	/**
	 * Audit table.
	 *
	 * @var string
	 */
	private string $events;

	/**
	 * Inject WordPress database connection.
	 *
	 * @param wpdb $db Database.
	 */
	public function __construct( private readonly wpdb $db ) {
		$this->grants       = $db->prefix . 'corporate_sso_grants';
		$this->transactions = $db->prefix . 'corporate_sso_transactions';
		$this->events       = $db->prefix . 'corporate_sso_audit';
	}

	/** Install the POC tables through an explicit local CLI command. */
	public function install(): void {
		$charset = $this->db->get_charset_collate();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_require_once -- WordPress schema API.
		require_once (string) constant( 'ABSPATH' ) . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$this->grants} (
			identity_key char(64) NOT NULL,
			user_id bigint unsigned NOT NULL,
			scope varchar(32) NOT NULL,
			active tinyint NOT NULL DEFAULT 0,
			blocked tinyint NOT NULL DEFAULT 0,
			epoch bigint unsigned NOT NULL DEFAULT 1,
			expires bigint unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (identity_key),
			UNIQUE KEY user_id (user_id)
		) $charset;" 
		);
		dbDelta(
			"CREATE TABLE {$this->transactions} (
			state char(64) NOT NULL,
			browser char(64) NOT NULL,
			nonce char(64) NOT NULL,
			verifier char(64) NOT NULL,
			expires bigint unsigned NOT NULL,
			PRIMARY KEY  (state),
			KEY expires (expires)
		) $charset;" 
		);
		dbDelta(
			"CREATE TABLE {$this->events} (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			event varchar(40) NOT NULL,
			correlation char(36) NOT NULL,
			user_id bigint unsigned NOT NULL DEFAULT 0,
			occurred bigint unsigned NOT NULL,
			PRIMARY KEY  (id)
		) $charset;" 
		);
	}

	/**
	 * Record a minimal event without tokens or protocol parameters.
	 *
	 * @param string $event Event type.
	 * @param string $correlation Correlation ID.
	 * @param int    $user_id Local ID.
	 */
	public function audit( string $event, string $correlation, int $user_id = 0 ): void {
		$result = $this->db->insert(
			$this->events,
			array(
				'event'       => $event,
				'correlation' => $correlation,
				'user_id'     => $user_id,
				'occurred'    => time(),
			) 
		);
		if ( 1 !== $result ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Fixed failure indicator, never protocol or credential data.
			error_log( 'Corporate SSO audit unavailable.' );
		}
	}

	/**
	 * Store a transaction for at most five minutes.
	 *
	 * @throws RuntimeException On persistence failure.
	 * @param LoginTransaction $transaction Transaction.
	 * @param string           $browser Browser binding.
	 */
	public function store( LoginTransaction $transaction, string $browser ): void {
		$this->db->query( $this->db->prepare( 'DELETE FROM %i WHERE expires < %d', $this->transactions, time() ) );
		$previous = $this->db->suppress_errors( true );
		try {
			$result = $this->db->insert(
				$this->transactions,
				array(
					'state'    => hash( 'sha256', $transaction->state ),
					'browser'  => hash( 'sha256', $browser ),
					'nonce'    => $transaction->nonce,
					'verifier' => $transaction->verifier,
					'expires'  => time() + 300,
				) 
			);
		} finally {
			$this->db->suppress_errors( $previous );
		}
		if ( 1 !== $result ) {
			throw new RuntimeException( 'Transaction unavailable.' );
		}
	}

	/**
	 * Consume exactly once, atomically, with browser and TTL binding.
	 *
	 * @param string $state State from callback.
	 * @param string $browser Browser binding.
	 */
	public function consume( string $state, string $browser ): ?LoginTransaction {
		$key     = hash( 'sha256', $state );
		$binding = hash( 'sha256', $browser );
		$row     = $this->db->get_row( $this->db->prepare( 'SELECT nonce, verifier FROM %i WHERE state = %s AND browser = %s AND expires >= %d', $this->transactions, $key, $binding, time() ), 'ARRAY_A' );
		if ( ! is_array( $row ) || 1 !== $this->db->query( $this->db->prepare( 'DELETE FROM %i WHERE state = %s AND browser = %s AND expires >= %d', $this->transactions, $key, $binding, time() ) ) ) {
			return null;
		}
		return new LoginTransaction( $state, $row['nonce'], $row['verifier'] );
	}

	/**
	 * Compute a stable identity key from configured issuer and opaque subject.
	 *
	 * @param Identity $identity Identity.
	 */
	private function key( Identity $identity ): string {
		return hash( 'sha256', $identity->issuer . "\0" . $identity->subject );
	}

	/**
	 * Map verified identity to grant.
	 *
	 * @param Identity $identity Identity.
	 */
	public function for_identity( Identity $identity ): ?AccessGrant {
		return $this->snapshot( $this->db->get_row( $this->db->prepare( 'SELECT * FROM %i WHERE identity_key = %s', $this->grants, $this->key( $identity ) ), 'ARRAY_A' ) );
	}

	/**
	 * Map local ID to grant.
	 *
	 * @param int $user_id Local ID.
	 */
	public function for_user( int $user_id ): ?AccessGrant {
		return $this->snapshot( $this->db->get_row( $this->db->prepare( 'SELECT * FROM %i WHERE user_id = %d', $this->grants, $user_id ), 'ARRAY_A' ) );
	}

	/**
	 * Hydrate a grant.
	 *
	 * @param mixed $row Database row.
	 */
	private function snapshot( mixed $row ): ?AccessGrant {
		if ( ! is_array( $row ) ) {
			return null;
		}
		return new AccessGrant( (int) $row['user_id'], (string) $row['scope'], (bool) $row['active'], (bool) $row['blocked'], (int) $row['epoch'], (int) $row['expires'] );
	}

	/**
	 * Add a unique explicit association, initially denied.
	 *
	 * @param int      $user_id Local ID.
	 * @param Identity $identity Identity.
	 * @throws RuntimeException On binding failure.
	 */
	public function bind( int $user_id, Identity $identity ): void {
		if ( 1 !== $this->db->insert(
			$this->grants,
			array(
				'identity_key' => $this->key( $identity ),
				'user_id'      => $user_id,
				'scope'        => LabProfile::SCOPE,
			) 
		) ) {
			throw new RuntimeException( 'Binding not created.' );
		}
	}

	/**
	 * Atomically update grant state and invalidate the previous generation.
	 *
	 * @param int    $user_id Local ID.
	 * @param string $action Explicit operation.
	 * @throws RuntimeException On transition failure.
	 */
	public function transition( int $user_id, string $action ): void {
		$expires = time() + 900;
		$result  = match ( $action ) {
			'grant' => $this->db->query( $this->db->prepare( 'UPDATE %i SET active = 1, expires = %d, epoch = epoch + 1 WHERE user_id = %d AND blocked = 0', $this->grants, $expires, $user_id ) ),
			'revoke' => $this->db->query( $this->db->prepare( 'UPDATE %i SET active = 0, expires = 0, epoch = epoch + 1 WHERE user_id = %d', $this->grants, $user_id ) ),
			'block' => $this->db->query( $this->db->prepare( 'UPDATE %i SET active = 0, blocked = 1, expires = 0, epoch = epoch + 1 WHERE user_id = %d', $this->grants, $user_id ) ),
			'reactivate' => $this->db->query( $this->db->prepare( 'UPDATE %i SET active = 1, blocked = 0, expires = %d, epoch = epoch + 1 WHERE user_id = %d AND blocked = 1', $this->grants, $expires, $user_id ) ),
			default => false,
		};
		if ( 1 !== $result ) {
			throw new RuntimeException( 'Grant transition denied.' );
		}
	}
}
