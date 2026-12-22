<?php
/**
 * Audit trail
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

/**
 * Audit trail class
 *
 * Records changes made at Openprovider as a comment on the Orbis domain
 * name post. The comment meta uses the same keys as the AI attribution of
 * the Orbis MCP server, so the AI provider and model show up there too.
 * Skipped when the Orbis domain names plugin or the post is missing.
 *
 * @link https://github.com/pronamic/orbis-mcp-server
 */
final class AuditTrail {
	/**
	 * Find the Orbis domain name post ID by domain name.
	 *
	 * @param string $domain_name Domain name.
	 * @return int|null
	 */
	public static function find_domain_name_post_id( string $domain_name ): ?int {
		if ( ! \post_type_exists( 'orbis_domain_name' ) ) {
			return null;
		}

		$query = new \WP_Query(
			[
				'post_type'              => 'orbis_domain_name',
				'post_status'            => 'any',
				'title'                  => $domain_name,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			]
		);

		$post_id = $query->posts[0] ?? null;

		return \is_int( $post_id ) ? $post_id : null;
	}

	/**
	 * Add a comment about a change to the Orbis domain name post.
	 *
	 * @param string               $domain_name  Domain name.
	 * @param string               $ability_name Ability name.
	 * @param array<string, mixed> $ai           AI provider and model (`provider_id`, `provider_name`, `model_id`, `model_name`).
	 * @param array<int, string>   $lines        Lines that describe the change.
	 * @return int|null The comment ID, or null when there is no post.
	 */
	public static function add( string $domain_name, string $ability_name, array $ai, array $lines ): ?int {
		$post_id = self::find_domain_name_post_id( $domain_name );

		if ( null === $post_id ) {
			return null;
		}

		$user = \wp_get_current_user();

		$meta = [
			'_orbis_ability_name' => $ability_name,
		];

		$keys = [
			'provider_id'   => '_orbis_ai_provider_id',
			'provider_name' => '_orbis_ai_provider_name',
			'model_id'      => '_orbis_ai_model_id',
			'model_name'    => '_orbis_ai_model_name',
		];

		foreach ( $keys as $key => $meta_key ) {
			$value = \is_string( $ai[ $key ] ?? null ) ? \sanitize_text_field( $ai[ $key ] ) : '';

			if ( '' !== $value ) {
				$meta[ $meta_key ] = $value;
			}
		}

		$model = $meta['_orbis_ai_model_name'] ?? $meta['_orbis_ai_model_id'] ?? '';

		$content = \sprintf(
			/* translators: 1: ability name, 2: AI model */
			\__( 'Openprovider change via %1$s (AI: %2$s):', 'orbis-openprovider' ),
			$ability_name,
			$model
		);

		$content .= "\n\n" . \implode( "\n", $lines );

		$comment_id = \wp_insert_comment(
			[
				'comment_post_ID'      => $post_id,
				'comment_content'      => $content,
				'comment_approved'     => 1,
				'user_id'              => $user->ID,
				'comment_author'       => $user->display_name,
				'comment_author_email' => $user->user_email,
				'comment_meta'         => $meta,
			]
		);

		return false === $comment_id ? null : $comment_id;
	}
}
