<?php
/**
 * Plugin
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Return instance of this class.
	 *
	 * @param string $plugin_file The plugin file.
	 * @return self A single instance of this class.
	 */
	public static function instance( string $plugin_file = '' ): self {
		self::$instance ??= new self( $plugin_file );

		return self::$instance;
	}

	/**
	 * Construct.
	 *
	 * @param string $plugin_file The plugin file.
	 */
	private function __construct(
		/**
		 * Plugin file.
		 */
		private readonly string $plugin_file
	) {
		( new TemplateController() )->setup();
		( new AbilitiesController() )->setup();

		if ( \is_admin() ) {
			( new AdminController() )->setup();
		}

		\add_action( 'plugins_loaded', $this->plugins_loaded( ... ) );
		\add_action( 'init', $this->maybe_add_capabilities( ... ) );
	}

	/**
	 * Plugins loaded.
	 *
	 * @return void
	 */
	private function plugins_loaded(): void {
		\add_filter( 'plugin_action_links_' . \plugin_basename( $this->plugin_file ), $this->add_plugin_action_links( ... ) );
	}

	/**
	 * Maybe add the capabilities of this plugin to the administrator role.
	 *
	 * Runs once per capabilities version, instead of on activation, because
	 * deployments update the plugin without activating it again. Capabilities
	 * that are revoked later, for example with a role editor, stay revoked.
	 *
	 * @return void
	 */
	private function maybe_add_capabilities(): void {
		if ( '1' === \get_option( 'orbis_openprovider_capabilities_version' ) ) {
			return;
		}

		$role = \get_role( 'administrator' );

		if ( null !== $role ) {
			$role->add_cap( 'read_orbis_openprovider' );
			$role->add_cap( 'edit_orbis_openprovider_nameservers' );
			$role->add_cap( 'edit_orbis_openprovider_dns_records' );
			$role->add_cap( 'edit_orbis_openprovider_domain_settings' );
			$role->add_cap( 'request_orbis_openprovider_auth_codes' );
		}

		\update_option( 'orbis_openprovider_capabilities_version', '1', true );
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array<string> $links The existing links.
	 * @return array<string> The modified links.
	 */
	private function add_plugin_action_links( array $links ): array {
		$settings_link = \sprintf(
			'<a href="%s">%s</a>',
			\esc_url( \admin_url( 'admin.php?page=orbis_settings' ) ),
			\esc_html__( 'Settings', 'orbis-openprovider' )
		);

		\array_unshift( $links, $settings_link );

		return $links;
	}
}
