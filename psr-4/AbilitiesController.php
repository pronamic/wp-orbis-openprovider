<?php
/**
 * Abilities controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

use InvalidArgumentException;
use RuntimeException;
use WP_Error;

/**
 * Abilities controller class
 *
 * @link https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/
 * @phpstan-import-type DnsRecord from Client
 */
final class AbilitiesController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );

		\add_filter( 'orbis_mcp_server_tools', $this->mcp_server_tools( ... ) );
	}

	/**
	 * Add abilities to the Orbis MCP server tools.
	 *
	 * @link https://github.com/pronamic/orbis-mcp-server
	 * @param string[] $tools Ability names.
	 * @return string[]
	 */
	private function mcp_server_tools( $tools ) {
		$tools[] = 'orbis-openprovider/search-domains';
		$tools[] = 'orbis-openprovider/get-domain';
		$tools[] = 'orbis-openprovider/check-domains';
		$tools[] = 'orbis-openprovider/get-dns-records';
		$tools[] = 'orbis-openprovider/update-nameservers';
		$tools[] = 'orbis-openprovider/update-dns-records';
		$tools[] = 'orbis-openprovider/update-domain-settings';
		$tools[] = 'orbis-openprovider/request-auth-code';

		return $tools;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'orbis-openprovider',
			[
				'label'       => \__( 'Orbis Openprovider', 'orbis-openprovider' ),
				'description' => \__( 'Abilities for working with domain names and DNS at the Openprovider registrar.', 'orbis-openprovider' ),
			]
		);
	}

	/**
	 * Get the JSON schema of the `ai` input of abilities that change something.
	 *
	 * @return array<string, mixed>
	 */
	private function get_ai_schema(): array {
		return [
			'type'                 => 'object',
			'description'          => \__( 'The exact AI provider and model you run on. Recorded in the comment about the change on the Orbis domain name.', 'orbis-openprovider' ),
			'required'             => [ 'provider_id', 'model_id' ],
			'properties'           => [
				'provider_id'   => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI provider, for example "anthropic", "openai" or "google".', 'orbis-openprovider' ),
					'minLength'   => 1,
				],
				'provider_name' => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI provider, for example "Anthropic", "OpenAI" or "Google".', 'orbis-openprovider' ),
				],
				'model_id'      => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI model.', 'orbis-openprovider' ),
					'minLength'   => 1,
				],
				'model_name'    => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI model.', 'orbis-openprovider' ),
				],
			],
			'additionalProperties' => false,
		];
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$domain = [
			'type'        => 'string',
			'description' => \__( 'Domain name, for example example.com or example.co.uk.', 'orbis-openprovider' ),
			'minLength'   => 3,
		];

		$link = [
			'type'       => 'object',
			'properties' => [
				'href'  => [ 'type' => 'string' ],
				'title' => [ 'type' => 'string' ],
			],
		];

		$orbis_subscriptions = [
			'type'        => 'array',
			'description' => \__( 'Active Orbis subscriptions of domain name products with this name.', 'orbis-openprovider' ),
			'items'       => [
				'type'       => 'object',
				'properties' => [
					'id'      => [ 'type' => 'integer' ],
					'post_id' => [ 'type' => [ 'integer', 'null' ] ],
				],
			],
		];

		$nameservers = [
			'type'  => 'array',
			'items' => [
				'type'       => 'object',
				'properties' => [
					'name' => [ 'type' => 'string' ],
					'ip'   => [ 'type' => 'string' ],
				],
			],
		];

		$record = [
			'type'       => 'object',
			'properties' => [
				'name'  => [
					'type'        => 'string',
					'description' => \__( 'Record name relative to the zone, @ for the domain itself.', 'orbis-openprovider' ),
				],
				'fqdn'  => [ 'type' => 'string' ],
				'type'  => [ 'type' => 'string' ],
				'value' => [ 'type' => 'string' ],
				'prio'  => [ 'type' => [ 'integer', 'null' ] ],
				'ttl'   => [ 'type' => 'integer' ],
			],
		];

		$records = [
			'type'  => 'array',
			'items' => $record,
		];

		$record_types = $this->get_record_types();

		$record_input_properties = [
			'name'  => [
				'type'        => 'string',
				'description' => \__( 'Record name relative to the zone: @ for the domain itself, www for www.example.com, * for a wildcard.', 'orbis-openprovider' ),
			],
			'type'  => [
				'type'        => 'string',
				'description' => \__( 'Record type. SOA and NS records cannot be changed; use update-nameservers for the nameservers of the domain.', 'orbis-openprovider' ),
				'enum'        => $record_types,
			],
			'value' => [
				'type'        => 'string',
				'description' => \__( 'Record value, for example an IP address, a hostname without trailing dot, or the TXT text without quotes.', 'orbis-openprovider' ),
				'minLength'   => 1,
			],
			'prio'  => [
				'type'        => 'integer',
				'description' => \__( 'Priority, for MX and SRV records.', 'orbis-openprovider' ),
				'minimum'     => 0,
			],
		];

		$readonly_meta = [
			'show_in_rest' => true,
			'annotations'  => [
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			],
		];

		$can_read = fn() => \current_user_can( 'read_orbis_openprovider' );

		\wp_register_ability(
			'orbis-openprovider/search-domains',
			[
				'label'               => \__( 'Search Openprovider domains', 'orbis-openprovider' ),
				'description'         => \__( 'Searches the domain names at Openprovider and the active Orbis domain name subscriptions, and shows for each name whether it is at Openprovider (with status, autorenew and expiration date) and which Orbis subscriptions it has. Use this to find domains without a subscription, or subscriptions without a domain at Openprovider. Openprovider statuses are, among others, ACT (active), REQ (requested), FAI (failed), DEL (deleted) and SCH (scheduled).', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'   => [
							'type'        => 'string',
							'description' => \__( 'Part of the domain name.', 'orbis-openprovider' ),
						],
						'status'   => [
							'type'        => 'string',
							'description' => \__( 'Only return domains with this Openprovider status, for example ACT.', 'orbis-openprovider' ),
						],
						'orbis'    => [
							'type'        => 'string',
							'description' => \__( 'Filter on the match between Openprovider and Orbis.', 'orbis-openprovider' ),
							'enum'        => [ 'any', 'with_subscription', 'without_subscription', 'not_at_openprovider' ],
							'default'     => 'any',
						],
						'per_page' => [
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 500,
							'default' => 50,
						],
						'page'     => [
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'total'    => [ 'type' => 'integer' ],
						'page'     => [ 'type' => 'integer' ],
						'per_page' => [ 'type' => 'integer' ],
						'domains'  => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'name'                => [ 'type' => 'string' ],
									'openprovider'        => [
										'type'       => [ 'object', 'null' ],
										'properties' => [
											'status'    => [ 'type' => 'string' ],
											'autorenew' => [ 'type' => 'string' ],
											'expiration_date' => [ 'type' => 'string' ],
										],
									],
									'orbis_subscriptions' => $orbis_subscriptions,
								],
							],
						],
					],
				],
				'execute_callback'    => $this->search_domains( ... ),
				'permission_callback' => $can_read,
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-openprovider/get-domain',
			[
				'label'               => \__( 'Get Openprovider domain', 'orbis-openprovider' ),
				'description'         => \__( 'Gets the status of a domain name at Openprovider: status, order, activation, expiration and renewal dates, autorenew (on, off or default), transfer lock, nameservers or nameserver group, and owner. Also returns the matching Orbis subscriptions and a link to the Orbis domain name.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain' ],
					'properties'           => [
						'domain' => $domain,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'_links'              => [
							'type'       => 'object',
							'properties' => [
								'orbis-domain-name' => $link,
							],
						],
						'name'                => [ 'type' => 'string' ],
						'id'                  => [ 'type' => 'integer' ],
						'status'              => [ 'type' => 'string' ],
						'order_date'          => [ 'type' => 'string' ],
						'active_date'         => [ 'type' => 'string' ],
						'expiration_date'     => [ 'type' => 'string' ],
						'renewal_date'        => [ 'type' => 'string' ],
						'autorenew'           => [ 'type' => 'string' ],
						'is_locked'           => [ 'type' => 'boolean' ],
						'is_lockable'         => [ 'type' => 'boolean' ],
						'ns_group'            => [ 'type' => 'string' ],
						'nameservers'         => $nameservers,
						'owner_handle'        => [ 'type' => 'string' ],
						'owner_company_name'  => [ 'type' => 'string' ],
						'orbis_subscriptions' => $orbis_subscriptions,
					],
				],
				'execute_callback'    => $this->get_domain( ... ),
				'permission_callback' => $can_read,
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-openprovider/check-domains',
			[
				'label'               => \__( 'Check domain availability', 'orbis-openprovider' ),
				'description'         => \__( 'Checks at Openprovider whether domain names are free to register. Status free means available, active means taken.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domains' ],
					'properties'           => [
						'domains' => [
							'type'     => 'array',
							'items'    => $domain,
							'minItems' => 1,
							'maxItems' => 15,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domains' => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'domain'  => [ 'type' => 'string' ],
									'status'  => [ 'type' => 'string' ],
									'reason'  => [ 'type' => 'string' ],
									'premium' => [ 'type' => 'boolean' ],
								],
							],
						],
					],
				],
				'execute_callback'    => $this->check_domains( ... ),
				'permission_callback' => $can_read,
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-openprovider/get-dns-records',
			[
				'label'               => \__( 'Get Openprovider DNS records', 'orbis-openprovider' ),
				'description'         => \__( 'Gets the DNS records of a zone at Openprovider, and a zone file export without the SOA and NS records, for example to move the DNS to another provider.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain' ],
					'properties'           => [
						'domain' => $domain,
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domain'    => [ 'type' => 'string' ],
						'records'   => $records,
						'zone_file' => [ 'type' => 'string' ],
					],
				],
				'execute_callback'    => $this->get_dns_records( ... ),
				'permission_callback' => $can_read,
				'meta'                => $readonly_meta,
			]
		);

		\wp_register_ability(
			'orbis-openprovider/update-nameservers',
			[
				'label'               => \__( 'Update Openprovider nameservers', 'orbis-openprovider' ),
				'description'         => \__( 'Changes the nameservers of a domain name at Openprovider, either to a list of nameservers or to an Openprovider nameserver group (for example dns-openprovider for the Openprovider DNS). This moves the DNS of the domain, so check the DNS records at the new nameservers first. Returns the old and new nameservers.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain', 'ai' ],
					'properties'           => [
						'domain'      => $domain,
						'nameservers' => [
							'type'        => 'array',
							'description' => \__( 'The new nameservers. Pass either nameservers or ns_group.', 'orbis-openprovider' ),
							'minItems'    => 2,
							'maxItems'    => 13,
							'items'       => [
								'type'                 => 'object',
								'required'             => [ 'name' ],
								'properties'           => [
									'name' => [
										'type'        => 'string',
										'description' => \__( 'Hostname of the nameserver, for example ns1.example.net.', 'orbis-openprovider' ),
										'minLength'   => 3,
									],
									'ip'   => [
										'type'        => 'string',
										'description' => \__( 'IP address, only needed for glue records (a nameserver within the domain itself).', 'orbis-openprovider' ),
									],
								],
								'additionalProperties' => false,
							],
						],
						'ns_group'    => [
							'type'        => 'string',
							'description' => \__( 'Openprovider nameserver group, for example dns-openprovider. Pass either nameservers or ns_group.', 'orbis-openprovider' ),
							'minLength'   => 1,
						],
						'ai'          => $this->get_ai_schema(),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domain'     => [ 'type' => 'string' ],
						'old'        => [
							'type'       => 'object',
							'properties' => [
								'ns_group'    => [ 'type' => 'string' ],
								'nameservers' => $nameservers,
							],
						],
						'new'        => [
							'type'       => 'object',
							'properties' => [
								'ns_group'    => [ 'type' => 'string' ],
								'nameservers' => $nameservers,
							],
						],
						'comment_id' => [ 'type' => [ 'integer', 'null' ] ],
					],
				],
				'execute_callback'    => $this->update_nameservers( ... ),
				'permission_callback' => fn() => \current_user_can( 'edit_orbis_openprovider_nameservers' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => true,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-openprovider/update-dns-records',
			[
				'label'               => \__( 'Update Openprovider DNS records', 'orbis-openprovider' ),
				'description'         => \__( 'Adds and removes DNS records of a zone at Openprovider. To change a record, remove the old one and add the new one in the same call. Records that are not mentioned stay as they are. The change is refused as a whole when a record to remove does not exist or a record to add already exists. Get the current records with get-dns-records first. Returns the old and new records.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain', 'ai' ],
					'properties'           => [
						'domain' => $domain,
						'add'    => [
							'type'        => 'array',
							'description' => \__( 'Records to add.', 'orbis-openprovider' ),
							'default'     => [],
							'items'       => [
								'type'                 => 'object',
								'required'             => [ 'name', 'type', 'value' ],
								'properties'           => \array_merge(
									$record_input_properties,
									[
										'ttl' => [
											'type'        => 'integer',
											'description' => \__( 'Time to live in seconds, at least 600, for example 900, 3600 or 86400.', 'orbis-openprovider' ),
											'minimum'     => 600,
											'default'     => 3600,
										],
									]
								),
								'additionalProperties' => false,
							],
						],
						'remove' => [
							'type'        => 'array',
							'description' => \__( 'Records to remove, matched on name, type and value (and prio when given).', 'orbis-openprovider' ),
							'default'     => [],
							'items'       => [
								'type'                 => 'object',
								'required'             => [ 'name', 'type', 'value' ],
								'properties'           => $record_input_properties,
								'additionalProperties' => false,
							],
						],
						'ai'     => $this->get_ai_schema(),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domain'      => [ 'type' => 'string' ],
						'added'       => $records,
						'removed'     => $records,
						'old_records' => $records,
						'new_records' => $records,
						'comment_id'  => [ 'type' => [ 'integer', 'null' ] ],
					],
				],
				'execute_callback'    => $this->update_dns_records( ... ),
				'permission_callback' => fn() => \current_user_can( 'edit_orbis_openprovider_dns_records' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => true,
						'idempotent'  => false,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-openprovider/update-domain-settings',
			[
				'label'               => \__( 'Update Openprovider domain settings', 'orbis-openprovider' ),
				'description'         => \__( 'Changes the autorenew setting and/or the transfer lock of a domain name at Openprovider. Autorenew off means the domain expires at the expiration date; default follows the Openprovider account setting. Returns the old and new settings.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain', 'ai' ],
					'properties'           => [
						'domain'    => $domain,
						'autorenew' => [
							'type' => 'string',
							'enum' => [ 'on', 'off', 'default' ],
						],
						'is_locked' => [
							'type'        => 'boolean',
							'description' => \__( 'Transfer lock. Unlock a domain before a transfer to another registrar.', 'orbis-openprovider' ),
						],
						'ai'        => $this->get_ai_schema(),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domain'     => [ 'type' => 'string' ],
						'old'        => [
							'type'       => 'object',
							'properties' => [
								'autorenew' => [ 'type' => 'string' ],
								'is_locked' => [ 'type' => 'boolean' ],
							],
						],
						'new'        => [
							'type'       => 'object',
							'properties' => [
								'autorenew' => [ 'type' => 'string' ],
								'is_locked' => [ 'type' => 'boolean' ],
							],
						],
						'comment_id' => [ 'type' => [ 'integer', 'null' ] ],
					],
				],
				'execute_callback'    => $this->update_domain_settings( ... ),
				'permission_callback' => fn() => \current_user_can( 'edit_orbis_openprovider_domain_settings' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-openprovider/request-auth-code',
			[
				'label'               => \__( 'Request Openprovider auth code', 'orbis-openprovider' ),
				'description'         => \__( 'Requests the authorization (EPP) code of a domain name at Openprovider, needed to transfer the domain to another registrar. The code is a secret: only pass it on to the domain owner or the new registrar, and do not store it in comments or posts. The request is recorded in a comment on the Orbis domain name, without the code.', 'orbis-openprovider' ),
				'category'            => 'orbis-openprovider',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'domain', 'ai' ],
					'properties'           => [
						'domain' => $domain,
						'ai'     => $this->get_ai_schema(),
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'domain'     => [ 'type' => 'string' ],
						'auth_code'  => [ 'type' => 'string' ],
						'comment_id' => [ 'type' => [ 'integer', 'null' ] ],
					],
				],
				'execute_callback'    => $this->request_auth_code( ... ),
				'permission_callback' => fn() => \current_user_can( 'request_orbis_openprovider_auth_codes' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);
	}

	/**
	 * Search domains.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function search_domains( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		try {
			$openprovider_domains = Client::from_options()->get_domains();
		} catch ( RuntimeException $e ) {
			return $this->error( $e );
		}

		$orbis_subscriptions = OrbisSubscriptions::get_domain_name_subscriptions();

		$search   = \strtolower( $this->get_string( $input, 'search' ) );
		$status   = \strtoupper( $this->get_string( $input, 'status' ) );
		$orbis    = $this->get_string( $input, 'orbis' );
		$per_page = $this->get_int( $input, 'per_page', 50 );
		$page     = $this->get_int( $input, 'page', 1 );

		$names = \array_unique(
			\array_merge(
				\array_map( strval( ... ), \array_keys( $orbis_subscriptions ) ),
				\array_map( strval( ... ), \array_keys( $openprovider_domains ) )
			)
		);

		\sort( $names );

		$domains = [];

		foreach ( $names as $name ) {
			$openprovider_domain = $openprovider_domains[ $name ] ?? null;
			$subscriptions       = $this->format_subscriptions( $orbis_subscriptions[ $name ] ?? [] );

			if ( '' !== $search && ! \str_contains( \strtolower( $name ), $search ) ) {
				continue;
			}

			if ( '' !== $status && ( null === $openprovider_domain || \strtoupper( $openprovider_domain['status'] ) !== $status ) ) {
				continue;
			}

			$matches = match ( $orbis ) {
				'with_subscription'    => null !== $openprovider_domain && [] !== $subscriptions,
				'without_subscription' => null !== $openprovider_domain && [] === $subscriptions,
				'not_at_openprovider'  => null === $openprovider_domain,
				default                => true,
			};

			if ( ! $matches ) {
				continue;
			}

			$domains[] = [
				'name'                => $name,
				'openprovider'        => $openprovider_domain,
				'orbis_subscriptions' => $subscriptions,
			];
		}

		return [
			'total'    => \count( $domains ),
			'page'     => $page,
			'per_page' => $per_page,
			'domains'  => \array_slice( $domains, ( $page - 1 ) * $per_page, $per_page ),
		];
	}

	/**
	 * Get domain.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_domain( $input = [] ): array|WP_Error {
		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		try {
			$domain = Client::from_options()->get_domain( $domain_name );
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}

		$links = [];

		$post_id = AuditTrail::find_domain_name_post_id( $domain_name );

		if ( null !== $post_id ) {
			$links['orbis-domain-name'] = [
				'href'  => (string) \get_permalink( $post_id ),
				'title' => \__( 'Domain name in Orbis', 'orbis-openprovider' ),
			];
		}

		$subscriptions = OrbisSubscriptions::get_domain_name_subscriptions();

		return \array_merge(
			[
				'_links' => (object) $links,
			],
			$domain,
			[
				'orbis_subscriptions' => $this->format_subscriptions( $subscriptions[ $domain_name ] ?? [] ),
			]
		);
	}

	/**
	 * Check domains.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function check_domains( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$domain_names = [];

		foreach ( \is_array( $input['domains'] ?? null ) ? $input['domains'] : [] as $value ) {
			$domain_name = $this->normalize_domain_name( \is_string( $value ) ? $value : '' );

			if ( $domain_name instanceof WP_Error ) {
				return $domain_name;
			}

			$domain_names[] = $domain_name;
		}

		try {
			return [
				'domains' => Client::from_options()->check_domains( $domain_names ),
			];
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}
	}

	/**
	 * Get DNS records.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_dns_records( $input = [] ): array|WP_Error {
		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		try {
			$records = Client::from_options()->get_dns_records( $domain_name );
		} catch ( RuntimeException $e ) {
			return $this->error( $e );
		}

		return [
			'domain'    => $domain_name,
			'records'   => $this->format_records( $domain_name, $records ),
			'zone_file' => \implode( "\n", ZoneFile::get_lines( $domain_name, $records ) ),
		];
	}

	/**
	 * Update nameservers.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_nameservers( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		$ns_group    = $this->get_string( $input, 'ns_group' );
		$nameservers = [];

		foreach ( \is_array( $input['nameservers'] ?? null ) ? $input['nameservers'] : [] as $nameserver ) {
			$nameserver = \is_array( $nameserver ) ? $nameserver : [];

			$item = [
				'name' => \strtolower( \rtrim( $this->get_string( $nameserver, 'name' ), '.' ) ),
			];

			$ip = $this->get_string( $nameserver, 'ip' );

			if ( '' !== $ip ) {
				$item['ip'] = $ip;
			}

			$nameservers[] = $item;
		}

		if ( ( [] === $nameservers ) === ( '' === $ns_group ) ) {
			return new WP_Error(
				'orbis_openprovider_invalid_nameservers',
				\__( 'Pass either nameservers or ns_group.', 'orbis-openprovider' ),
				[ 'status' => 400 ]
			);
		}

		$data = '' === $ns_group ? [ 'nameServers' => $nameservers ] : [ 'nsGroup' => $ns_group ];

		try {
			$client = Client::from_options();

			$old = $client->get_domain( $domain_name );

			$client->modify_domain( $domain_name, $data );

			$new = $client->get_domain( $domain_name );
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}

		$comment_id = AuditTrail::add(
			$domain_name,
			'orbis-openprovider/update-nameservers',
			$this->get_ai( $input ),
			[
				\sprintf(
					/* translators: %s: nameservers */
					\__( 'Old nameservers: %s', 'orbis-openprovider' ),
					$this->describe_nameservers( $old['nameservers'], $old['ns_group'] )
				),
				\sprintf(
					/* translators: %s: nameservers */
					\__( 'New nameservers: %s', 'orbis-openprovider' ),
					$this->describe_nameservers( $new['nameservers'], $new['ns_group'] )
				),
			]
		);

		return [
			'domain'     => $domain_name,
			'old'        => [
				'ns_group'    => $old['ns_group'],
				'nameservers' => $old['nameservers'],
			],
			'new'        => [
				'ns_group'    => $new['ns_group'],
				'nameservers' => $new['nameservers'],
			],
			'comment_id' => $comment_id,
		];
	}

	/**
	 * Update DNS records.
	 *
	 * Openprovider replaces the complete zone on every change, so the current
	 * records are read, the changes are applied and all records are sent.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_dns_records( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		$add    = $this->get_record_inputs( $domain_name, $input['add'] ?? [], '3600' );
		$remove = $this->get_record_inputs( $domain_name, $input['remove'] ?? [], '' );

		if ( [] === $add && [] === $remove ) {
			return new WP_Error(
				'orbis_openprovider_no_changes',
				\__( 'Pass at least one record to add or remove.', 'orbis-openprovider' ),
				[ 'status' => 400 ]
			);
		}

		try {
			$client = Client::from_options();

			$old_records = $client->get_dns_records( $domain_name );
		} catch ( RuntimeException $e ) {
			return $this->error( $e );
		}

		/**
		 * Openprovider manages the SOA record and the NS records of the zone
		 * itself, and refuses them in a zone change. Other records that can
		 * not be sent, such as the NS records of a delegated subdomain, could
		 * get lost because the complete zone is replaced.
		 */
		$records = [];

		foreach ( $old_records as $record ) {
			$record['name'] = ZoneFile::get_relative_name( $domain_name, $record['name'] );

			if ( 'SOA' === $record['type'] || ( 'NS' === $record['type'] && '' === $record['name'] ) ) {
				continue;
			}

			if ( ! \in_array( $record['type'], $this->get_record_types(), true ) ) {
				return new WP_Error(
					'orbis_openprovider_unsupported_record',
					\sprintf(
						/* translators: %s: DNS record */
						\__( 'The zone has a DNS record that cannot be kept in a change: %s. Nothing was changed.', 'orbis-openprovider' ),
						$this->describe_record( $domain_name, $record )
					),
					[ 'status' => 400 ]
				);
			}

			$records[] = $record;
		}

		$removed = [];

		foreach ( $remove as $record ) {
			$index = $this->find_record( $records, $record, '' !== $record['prio'] );

			if ( null === $index ) {
				return new WP_Error(
					'orbis_openprovider_record_not_found',
					\sprintf(
						/* translators: %s: DNS record */
						\__( 'DNS record to remove not found: %s. Nothing was changed.', 'orbis-openprovider' ),
						$this->describe_record( $domain_name, $record )
					),
					[ 'status' => 400 ]
				);
			}

			$removed[] = $records[ $index ];

			\array_splice( $records, $index, 1 );
		}

		foreach ( $add as $record ) {
			if ( null !== $this->find_record( $records, $record, true ) ) {
				return new WP_Error(
					'orbis_openprovider_record_exists',
					\sprintf(
						/* translators: %s: DNS record */
						\__( 'DNS record to add already exists: %s. Nothing was changed.', 'orbis-openprovider' ),
						$this->describe_record( $domain_name, $record )
					),
					[ 'status' => 400 ]
				);
			}

			$records[] = $record;
		}

		try {
			$client->modify_dns_zone( $domain_name, $records );

			$new_records = $client->get_dns_records( $domain_name );
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}

		$lines = [];

		foreach ( $removed as $record ) {
			$lines[] = '- ' . $this->describe_record( $domain_name, $record );
		}

		foreach ( $add as $record ) {
			$lines[] = '+ ' . $this->describe_record( $domain_name, $record );
		}

		$comment_id = AuditTrail::add(
			$domain_name,
			'orbis-openprovider/update-dns-records',
			$this->get_ai( $input ),
			$lines
		);

		return [
			'domain'      => $domain_name,
			'added'       => $this->format_records( $domain_name, $add ),
			'removed'     => $this->format_records( $domain_name, $removed ),
			'old_records' => $this->format_records( $domain_name, $old_records ),
			'new_records' => $this->format_records( $domain_name, $new_records ),
			'comment_id'  => $comment_id,
		];
	}

	/**
	 * Update domain settings.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_domain_settings( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		$data = [];

		$autorenew = $this->get_string( $input, 'autorenew' );

		if ( '' !== $autorenew ) {
			$data['autorenew'] = $autorenew;
		}

		if ( \is_bool( $input['is_locked'] ?? null ) ) {
			$data['isLocked'] = $input['is_locked'];
		}

		if ( [] === $data ) {
			return new WP_Error(
				'orbis_openprovider_no_changes',
				\__( 'Pass autorenew and/or is_locked.', 'orbis-openprovider' ),
				[ 'status' => 400 ]
			);
		}

		try {
			$client = Client::from_options();

			$old = $client->get_domain( $domain_name );

			$client->modify_domain( $domain_name, $data );

			$new = $client->get_domain( $domain_name );
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}

		$comment_id = AuditTrail::add(
			$domain_name,
			'orbis-openprovider/update-domain-settings',
			$this->get_ai( $input ),
			[
				\sprintf(
					/* translators: %s: domain settings */
					\__( 'Old: %s', 'orbis-openprovider' ),
					$this->describe_settings( $old['autorenew'], $old['is_locked'] )
				),
				\sprintf(
					/* translators: %s: domain settings */
					\__( 'New: %s', 'orbis-openprovider' ),
					$this->describe_settings( $new['autorenew'], $new['is_locked'] )
				),
			]
		);

		return [
			'domain'     => $domain_name,
			'old'        => [
				'autorenew' => $old['autorenew'],
				'is_locked' => $old['is_locked'],
			],
			'new'        => [
				'autorenew' => $new['autorenew'],
				'is_locked' => $new['is_locked'],
			],
			'comment_id' => $comment_id,
		];
	}

	/**
	 * Request auth code.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function request_auth_code( $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$domain_name = $this->get_domain_name( $input );

		if ( $domain_name instanceof WP_Error ) {
			return $domain_name;
		}

		try {
			$auth_code = Client::from_options()->request_auth_code( $domain_name );
		} catch ( RuntimeException | InvalidArgumentException $e ) {
			return $this->error( $e );
		}

		$comment_id = AuditTrail::add(
			$domain_name,
			'orbis-openprovider/request-auth-code',
			$this->get_ai( $input ),
			[
				\__( 'Auth code requested.', 'orbis-openprovider' ),
			]
		);

		return [
			'domain'     => $domain_name,
			'auth_code'  => $auth_code,
			'comment_id' => $comment_id,
		];
	}

	/**
	 * Convert an exception to an error.
	 *
	 * @param \Exception $e Exception.
	 * @return WP_Error
	 */
	private function error( \Exception $e ): WP_Error {
		return new WP_Error(
			$e instanceof InvalidArgumentException ? 'orbis_openprovider_invalid_input' : 'orbis_openprovider_request_failed',
			$e->getMessage(),
			[ 'status' => $e instanceof InvalidArgumentException ? 400 : 502 ]
		);
	}

	/**
	 * Get a string from the input.
	 *
	 * @param array<mixed> $input Input.
	 * @param string       $key   Key.
	 * @return string
	 */
	private function get_string( array $input, string $key ): string {
		$value = $input[ $key ] ?? '';

		return \is_string( $value ) ? \trim( $value ) : '';
	}

	/**
	 * Get an integer from the input.
	 *
	 * @param array<mixed> $input   Input.
	 * @param string       $key     Key.
	 * @param int          $fallback Fallback.
	 * @return int
	 */
	private function get_int( array $input, string $key, int $fallback ): int {
		$value = $input[ $key ] ?? $fallback;

		return \is_int( $value ) && $value > 0 ? $value : $fallback;
	}

	/**
	 * Get the `ai` input.
	 *
	 * @param array<mixed> $input Input.
	 * @return array<string, mixed>
	 */
	private function get_ai( array $input ): array {
		$ai = $input['ai'] ?? [];

		if ( ! \is_array( $ai ) ) {
			return [];
		}

		$result = [];

		foreach ( $ai as $key => $value ) {
			$result[ (string) $key ] = $value;
		}

		return $result;
	}

	/**
	 * Get the normalized domain name from the input.
	 *
	 * @param mixed $input Input.
	 * @return string|WP_Error
	 */
	private function get_domain_name( $input ): string|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		return $this->normalize_domain_name( $this->get_string( $input, 'domain' ) );
	}

	/**
	 * Normalize a domain name: lowercase, without trailing dot.
	 *
	 * @param string $domain_name Domain name.
	 * @return string|WP_Error
	 */
	private function normalize_domain_name( string $domain_name ): string|WP_Error {
		$domain_name = \strtolower( \rtrim( \trim( $domain_name ), '.' ) );

		if ( 1 !== \preg_match( '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $domain_name ) ) {
			return new WP_Error(
				'orbis_openprovider_invalid_domain',
				\sprintf(
					/* translators: %s: domain name */
					\__( 'Invalid domain name: %s.', 'orbis-openprovider' ),
					$domain_name
				),
				[ 'status' => 400 ]
			);
		}

		return $domain_name;
	}

	/**
	 * Format subscriptions for ability output.
	 *
	 * @param array<int, object> $subscriptions Subscription rows.
	 * @return list<array{id: int, post_id: int|null}>
	 */
	private function format_subscriptions( array $subscriptions ): array {
		return \array_values(
			\array_map(
				fn( object $subscription ) => [
					'id'      => (int) ( \is_numeric( $subscription->id ?? null ) ? $subscription->id : 0 ),
					'post_id' => \is_numeric( $subscription->post_id ?? null ) ? (int) $subscription->post_id : null,
				],
				$subscriptions
			)
		);
	}

	/**
	 * Get the record types that Openprovider accepts in a zone change.
	 *
	 * @return list<string>
	 */
	private function get_record_types(): array {
		return [ 'A', 'AAAA', 'CAA', 'CNAME', 'MX', 'SPF', 'SRV', 'SSHFP', 'TLSA', 'TXT' ];
	}

	/**
	 * Get the records from a list of record inputs, with relative names and
	 * normalized values.
	 *
	 * @param string $domain_name Domain name.
	 * @param mixed  $inputs      Record inputs.
	 * @param string $default_ttl TTL when the input has none, empty for records to remove.
	 * @return list<DnsRecord>
	 */
	private function get_record_inputs( string $domain_name, $inputs, string $default_ttl ): array {
		$records = [];

		foreach ( \is_array( $inputs ) ? $inputs : [] as $input ) {
			$input = \is_array( $input ) ? $input : [];

			$type  = \strtoupper( $this->get_string( $input, 'type' ) );
			$value = $this->get_string( $input, 'value' );

			$prio = $input['prio'] ?? null;
			$ttl  = $input['ttl'] ?? null;

			$records[] = [
				'name'  => ZoneFile::get_relative_name( $domain_name, $this->get_string( $input, 'name' ) ),
				'type'  => $type,
				'value' => $this->normalize_record_value( $type, $value ),
				'prio'  => \is_int( $prio ) ? (string) $prio : '',
				'ttl'   => \is_int( $ttl ) ? (string) $ttl : $default_ttl,
			];
		}

		return $records;
	}

	/**
	 * Normalize a record value for comparison and for Openprovider: TXT
	 * values without surrounding quotes, hostnames without trailing dot.
	 *
	 * @param string $type  Record type.
	 * @param string $value Value.
	 * @return string
	 */
	private function normalize_record_value( string $type, string $value ): string {
		$value = \trim( $value );

		if ( \in_array( $type, [ 'TXT', 'SPF' ], true ) && \strlen( $value ) >= 2 && \str_starts_with( $value, '"' ) && \str_ends_with( $value, '"' ) ) {
			return \substr( $value, 1, -1 );
		}

		if ( \in_array( $type, [ 'CNAME', 'MX', 'NS' ], true ) ) {
			return \strtolower( \rtrim( $value, '.' ) );
		}

		return $value;
	}

	/**
	 * Find a record in a list of records with relative names.
	 *
	 * @param array<int, DnsRecord>                                                       $records    Records.
	 * @param array{name: string, type: string, value: string, prio: string, ttl: string} $record     Record to find.
	 * @param bool                                                                        $match_prio Whether the priority must match too.
	 * @return int|null The index, or null when not found.
	 */
	private function find_record( array $records, array $record, bool $match_prio ): ?int {
		foreach ( $records as $index => $candidate ) {
			if (
				\strtolower( $candidate['name'] ) === \strtolower( $record['name'] )
					&&
				$candidate['type'] === $record['type']
					&&
				$this->normalize_record_value( $candidate['type'], $candidate['value'] ) === $record['value']
					&&
				( ! $match_prio || (int) $candidate['prio'] === (int) $record['prio'] )
			) {
				return $index;
			}
		}

		return null;
	}

	/**
	 * Describe a record in one line, zone file style.
	 *
	 * @param string                                                                      $domain_name Domain name.
	 * @param array{name: string, type: string, value: string, prio: string, ttl: string} $record      Record.
	 * @return string
	 */
	private function describe_record( string $domain_name, array $record ): string {
		$name = ZoneFile::get_relative_name( $domain_name, $record['name'] );

		$parts = [
			'' === $name ? '@' : $name,
			$record['ttl'],
			'IN',
			$record['type'],
			$record['prio'],
			$record['value'],
		];

		return \implode( ' ', \array_filter( $parts, fn( $part ) => '' !== $part ) );
	}

	/**
	 * Describe nameservers in one line.
	 *
	 * @param array<int, array{name: string, ip: string}> $nameservers Nameservers.
	 * @param string                                      $ns_group    Nameserver group.
	 * @return string
	 */
	private function describe_nameservers( array $nameservers, string $ns_group ): string {
		$description = \implode( ', ', \array_column( $nameservers, 'name' ) );

		if ( '' !== $ns_group ) {
			$description .= ' (' . $ns_group . ')';
		}

		return $description;
	}

	/**
	 * Describe domain settings in one line.
	 *
	 * @param string $autorenew Autorenew setting.
	 * @param bool   $is_locked Whether the domain is locked.
	 * @return string
	 */
	private function describe_settings( string $autorenew, bool $is_locked ): string {
		return \sprintf(
			/* translators: 1: autorenew setting, 2: yes or no */
			\__( 'autorenew %1$s, locked %2$s', 'orbis-openprovider' ),
			$autorenew,
			$is_locked ? \__( 'yes', 'orbis-openprovider' ) : \__( 'no', 'orbis-openprovider' )
		);
	}

	/**
	 * Format records for ability output.
	 *
	 * @param string                                                                                  $domain_name Domain name.
	 * @param array<int, array{name: string, type: string, value: string, prio: string, ttl: string}> $records     Records.
	 * @return list<array{name: string, fqdn: string, type: string, value: string, prio: int|null, ttl: int}>
	 */
	private function format_records( string $domain_name, array $records ): array {
		$result = [];

		foreach ( $records as $record ) {
			$result[] = $this->format_record( $domain_name, $record );
		}

		return $result;
	}

	/**
	 * Format a record for ability output.
	 *
	 * @param string                                                                      $domain_name Domain name.
	 * @param array{name: string, type: string, value: string, prio: string, ttl: string} $record      Record, with a full or relative name.
	 * @return array{name: string, fqdn: string, type: string, value: string, prio: int|null, ttl: int}
	 */
	private function format_record( string $domain_name, array $record ): array {
		$name = ZoneFile::get_relative_name( $domain_name, $record['name'] );

		return [
			'name'  => '' === $name ? '@' : $name,
			'fqdn'  => '' === $name ? $domain_name : $name . '.' . $domain_name,
			'type'  => $record['type'],
			'value' => $record['value'],
			'prio'  => '' === $record['prio'] ? null : (int) $record['prio'],
			'ttl'   => (int) $record['ttl'],
		];
	}
}
