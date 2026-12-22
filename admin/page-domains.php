<?php
/**
 * Admin page domains
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 *
 * @var array<string, list<object>>                           $orbis_subscriptions  Orbis domain name subscriptions, keyed by name.
 * @var array<string, array{status: string, autorenew: string, expiration_date: string}> $openprovider_domains Openprovider domains, keyed by name.
 * @var string[]                                              $names                Domain names.
 * @var string|null                                           $error                Error message.
 */

namespace Pronamic\Orbis\Openprovider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
	<h1><?php echo \esc_html( \get_admin_page_title() ); ?></h1>

	<?php if ( null !== $error ) : ?>

		<div class="notice notice-error">
			<p><?php echo \esc_html( $error ); ?></p>
		</div>

	<?php endif; ?>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th scope="col"><?php \esc_html_e( 'Name', 'orbis-openprovider' ); ?></th>
				<th scope="col"><?php \esc_html_e( 'Orbis', 'orbis-openprovider' ); ?></th>
				<th scope="col"><?php \esc_html_e( 'Openprovider', 'orbis-openprovider' ); ?></th>
				<th scope="col"><?php \esc_html_e( 'Status', 'orbis-openprovider' ); ?></th>
				<th scope="col"><?php \esc_html_e( 'Autorenew', 'orbis-openprovider' ); ?></th>
			</tr>
		</thead>

		<tbody>

			<?php foreach ( $names as $name ) : ?>

				<?php $openprovider_domain = $openprovider_domains[ $name ] ?? null; ?>

				<tr>
					<td>
						<?php echo \esc_html( $name ); ?>
					</td>
					<td>
						<span class="dashicons dashicons-<?php echo \esc_attr( isset( $orbis_subscriptions[ $name ] ) ? 'yes' : 'no' ); ?>"></span>
					</td>
					<td>
						<span class="dashicons dashicons-<?php echo \esc_attr( null !== $openprovider_domain ? 'yes' : 'no' ); ?>"></span>
					</td>
					<td>
						<?php if ( null !== $openprovider_domain ) : ?>

							<code><?php echo \esc_html( $openprovider_domain['status'] ); ?></code>

						<?php endif; ?>
					</td>
					<td>
						<?php if ( null !== $openprovider_domain ) : ?>

							<code><?php echo \esc_html( $openprovider_domain['autorenew'] ); ?></code>

						<?php endif; ?>
					</td>
				</tr>

			<?php endforeach; ?>

		</tbody>
	</table>
</div>
