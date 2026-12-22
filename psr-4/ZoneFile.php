<?php
/**
 * Zone file
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

/**
 * Zone file class
 *
 * @phpstan-import-type DnsRecord from Client
 */
final class ZoneFile {
	/**
	 * Get the name of a record relative to the zone: an empty string for
	 * the apex, `www` for `www.example.com`.
	 *
	 * @param string $domain_name Domain name.
	 * @param string $name        Record name, full (FQDN) or relative.
	 * @return string
	 */
	public static function get_relative_name( string $domain_name, string $name ): string {
		$name        = \strtolower( \rtrim( $name, '.' ) );
		$domain_name = \strtolower( $domain_name );

		if ( '' === $name || '@' === $name || $domain_name === $name ) {
			return '';
		}

		$suffix = '.' . $domain_name;

		if ( \str_ends_with( $name, $suffix ) ) {
			return \substr( $name, 0, -\strlen( $suffix ) );
		}

		return $name;
	}

	/**
	 * Get the DNS records as zone file lines, without the SOA and NS records.
	 *
	 * @link https://github.com/Werkspot/openprovider-dns-export
	 * @param string                $domain_name Domain name.
	 * @param array<int, DnsRecord> $records     DNS records.
	 * @return list<string>
	 */
	public static function get_lines( string $domain_name, array $records ): array {
		$lines = [];

		foreach ( $records as $record ) {
			$type  = $record['type'];
			$value = $record['value'];

			if ( \in_array( $type, [ 'SOA', 'NS' ], true ) ) {
				continue;
			}

			$name = self::get_relative_name( $domain_name, $record['name'] );
			$name = '' === $name ? '@' : $name;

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
