<?php
/**
 * Template controller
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
 * Template controller class
 *
 * Adds the Openprovider DNS records to the main content of domain names in
 * the Orbis theme.
 */
final class TemplateController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'orbis_after_main_content', $this->maybe_include_dns_records( ... ) );
	}

	/**
	 * Maybe include the DNS records.
	 *
	 * @return void
	 */
	private function maybe_include_dns_records(): void {
		if ( 'orbis_domain_name' !== \get_post_type() ) {
			return;
		}

		$domain_name = \get_the_title();
		$records     = [];
		$error       = null;

		try {
			$records = Client::from_options()->get_dns_records( $domain_name );
		} catch ( RuntimeException $e ) {
			$error = $e->getMessage();
		}

		$zone_lines = $this->get_zone_lines( $domain_name, $records );

		include __DIR__ . '/../templates/domain-name-dns-records.php';
	}

	/**
	 * Get the DNS records as zone file lines, without the SOA and NS records.
	 *
	 * @link https://github.com/Werkspot/openprovider-dns-export
	 * @param string                                                                            $domain_name Domain name.
	 * @param list<array{name: string, type: string, value: string, prio: string, ttl: string}> $records     DNS records.
	 * @return list<string>
	 */
	private function get_zone_lines( string $domain_name, array $records ): array {
		$lines = [];

		foreach ( $records as $record ) {
			$type  = $record['type'];
			$value = $record['value'];

			if ( \in_array( $type, [ 'SOA', 'NS' ], true ) ) {
				continue;
			}

			$name = \str_replace( $domain_name, '', $record['name'] );
			$name = '' === $name ? '@' : \substr( $name, 0, -1 );

			if ( '' !== $record['prio'] ) {
				$value = $record['prio'] . ' ' . $value;
			}

			if ( \in_array( $type, [ 'CNAME', 'MX' ], true ) ) {
				$value .= '.';
			}

			if ( 'TXT' === $type && ! \str_starts_with( $value, '"' ) ) {
				$value = '"' . $value . '"';
			}

			$lines[] = \sprintf(
				"%-20s\t%d\tIN\t%s\t%s",
				$name,
				(int) $record['ttl'],
				$type,
				$value
			);
		}

		return $lines;
	}
}
