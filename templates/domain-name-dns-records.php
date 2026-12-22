<?php
/**
 * Domain name DNS records
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 *
 * @var list<array{name: string, type: string, value: string, prio: string, ttl: string}> $records    DNS records.
 * @var list<string>                                                                    $zone_lines Zone file lines.
 * @var string|null                                                                     $error      Error message.
 */

namespace Pronamic\Orbis\Openprovider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="card mb-3">
	<div class="card-header"><?php \esc_html_e( 'Openprovider DNS records', 'orbis-openprovider' ); ?></div>

	<div class="card-body">
		<?php if ( null !== $error ) : ?>

			<div class="alert alert-danger" role="alert">
				<?php echo \esc_html( $error ); ?>
			</div>

		<?php endif; ?>

		<?php if ( [] !== $records ) : ?>

			<table class="table table-striped">
				<thead>
					<tr>
						<th scope="col"><?php \esc_html_e( 'Name', 'orbis-openprovider' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Type', 'orbis-openprovider' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Value', 'orbis-openprovider' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Prio', 'orbis-openprovider' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'TTL', 'orbis-openprovider' ); ?></th>
					</tr>
				</thead>

				<tbody>

					<?php foreach ( $records as $record ) : ?>

						<tr>
							<td>
								<?php echo \esc_html( $record['name'] ); ?>
							</td>
							<td>
								<?php echo \esc_html( $record['type'] ); ?>
							</td>
							<td>
								<?php echo \esc_html( $record['value'] ); ?>
							</td>
							<td>
								<?php echo \esc_html( $record['prio'] ); ?>
							</td>
							<td>
								<?php echo \esc_html( $record['ttl'] ); ?>
							</td>
						</tr>

					<?php endforeach; ?>

				</tbody>
			</table>

		<?php endif; ?>

		<?php if ( [] !== $zone_lines ) : ?>

			<textarea class="form-control text-nowrap font-monospace" rows="10" cols="60" readonly><?php echo \esc_textarea( \implode( "\r\n", $zone_lines ) ); ?></textarea>

		<?php endif; ?>
	</div>
</div>
