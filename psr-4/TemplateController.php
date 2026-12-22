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

		$zone_lines = ZoneFile::get_lines( $domain_name, $records );

		include __DIR__ . '/../templates/domain-name-dns-records.php';
	}
}
