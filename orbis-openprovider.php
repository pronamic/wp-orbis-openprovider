<?php
/**
 * Orbis Openprovider
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 *
 * @wordpress-plugin
 * Plugin Name:       Orbis Openprovider
 * Plugin URI:        https://github.com/pronamic/wp-orbis-openprovider
 * Description:       The Orbis Openprovider plugin can check domains against Orbis subscriptions.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.2
 * Author:            Pronamic
 * Author URI:        https://www.pronamic.eu/
 * Text Domain:       orbis-openprovider
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub URI:        https://github.com/pronamic/wp-orbis-openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	Plugin::instance( __FILE__ );
} )();
