<?php
/**
 * Orbis subscriptions
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

/**
 * Orbis subscriptions class
 */
final class OrbisSubscriptions {
	/**
	 * Get the active Orbis domain name subscriptions, keyed by subscription name.
	 *
	 * @return array<string, list<object>>
	 */
	public static function get_domain_name_subscriptions(): array {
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
}
