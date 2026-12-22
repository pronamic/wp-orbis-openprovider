<?php
/**
 * Admin controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

use RuntimeException;

/**
 * Admin controller class
 *
 * Adds the Openprovider credentials to the Orbis settings and a page that
 * compares the Openprovider domains with the Orbis domain name subscriptions.
 */
final class AdminController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'admin_init', $this->register_settings( ... ) );
		\add_action( 'admin_menu', $this->admin_menu( ... ) );
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	private function register_settings(): void {
		\add_settings_section(
			'orbis_openprovider',
			\__( 'Openprovider', 'orbis-openprovider' ),
			'__return_false',
			'orbis'
		);

		\register_setting(
			'orbis',
			'orbis_openprovider_username',
			[
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			]
		);

		\add_settings_field(
			'orbis_openprovider_username',
			\__( 'Username', 'orbis-openprovider' ),
			$this->input_text( ... ),
			'orbis',
			'orbis_openprovider',
			[
				'label_for' => 'orbis_openprovider_username',
				'type'      => 'text',
			]
		);

		\register_setting(
			'orbis',
			'orbis_openprovider_password',
			[
				'type' => 'string',
			]
		);

		\add_settings_field(
			'orbis_openprovider_password',
			\__( 'Password', 'orbis-openprovider' ),
			$this->input_text( ... ),
			'orbis',
			'orbis_openprovider',
			[
				'label_for' => 'orbis_openprovider_password',
				'type'      => 'password',
			]
		);
	}

	/**
	 * Admin menu.
	 *
	 * @return void
	 */
	private function admin_menu(): void {
		\add_submenu_page(
			'edit.php?post_type=orbis_subscription',
			\__( 'Orbis Openprovider', 'orbis-openprovider' ),
			\__( 'Openprovider', 'orbis-openprovider' ),
			'read_orbis_openprovider',
			'orbis_openprovider',
			$this->page_domains( ... )
		);
	}

	/**
	 * Page domains.
	 *
	 * @return void
	 */
	private function page_domains(): void {
		$orbis_subscriptions  = $this->get_orbis_subscriptions();
		$openprovider_domains = [];
		$error                = null;

		try {
			$openprovider_domains = Client::from_options()->get_domains();
		} catch ( RuntimeException $e ) {
			$error = $e->getMessage();
		}

		$names = \array_unique(
			\array_merge(
				\array_keys( $orbis_subscriptions ),
				\array_keys( $openprovider_domains )
			)
		);

		\sort( $names );

		include __DIR__ . '/../admin/page-domains.php';
	}

	/**
	 * Get the active Orbis domain name subscriptions, keyed by subscription name.
	 *
	 * @return array<string, list<object>>
	 */
	private function get_orbis_subscriptions(): array {
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb ) {
			return [];
		}

		$subscriptions_table = $wpdb->orbis_subscriptions ?? null;
		$products_table      = $wpdb->orbis_products ?? null;

		if ( ! \is_string( $subscriptions_table ) || ! \is_string( $products_table ) ) {
			return [];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Orbis subscriptions table.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				<<<'SQL'
					SELECT
						subscription.id,
						subscription.post_id,
						subscription.name
					FROM
						%i AS subscription
							LEFT JOIN
						%i AS product
								ON subscription.product_id = product.id
					WHERE
						subscription.cancel_date IS NULL
							AND
						product.name LIKE %s
					;
					SQL,
				$subscriptions_table,
				$products_table,
				'%' . $wpdb->esc_like( 'Domeinnaam' ) . '%'
			)
		);

		$subscriptions = [];

		if ( ! \is_array( $results ) ) {
			return $subscriptions;
		}

		foreach ( $results as $result ) {
			if ( ! isset( $result->name ) || ! \is_string( $result->name ) ) {
				continue;
			}

			$subscriptions[ $result->name ][] = $result;
		}

		return $subscriptions;
	}

	/**
	 * Input text.
	 *
	 * @param array{label_for: string, type: string} $args Arguments.
	 * @return void
	 */
	private function input_text( array $args ): void {
		$value = \get_option( $args['label_for'], '' );

		\printf(
			'<input name="%1$s" id="%1$s" type="%2$s" value="%3$s" class="regular-text code" autocomplete="off" />',
			\esc_attr( $args['label_for'] ),
			\esc_attr( $args['type'] ),
			\esc_attr( \is_string( $value ) ? $value : '' )
		);
	}
}
