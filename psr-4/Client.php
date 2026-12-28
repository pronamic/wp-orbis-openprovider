<?php
/**
 * Client
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Openprovider
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Openprovider;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Openprovider XML element names are camelCase.

use InvalidArgumentException;
use RuntimeException;
use SimpleXMLElement;

/**
 * Client for the Openprovider XML API
 *
 * @link https://doc.openprovider.eu/
 * @phpstan-type DnsRecord array{name: string, type: string, value: string, prio: string, ttl: string}
 * @phpstan-type Nameserver array{name: string, ip: string}
 */
final readonly class Client {
	/**
	 * Construct.
	 *
	 * @param string $username Username.
	 * @param string $password Password.
	 */
	public function __construct(
		/**
		 * Username.
		 */
		private string $username,
		/**
		 * Password.
		 */
		private string $password
	) {
	}

	/**
	 * Create a client with the credentials from the Orbis settings.
	 *
	 * @return self
	 * @throws RuntimeException When the credentials are not configured.
	 */
	public static function from_options(): self {
		$username = \get_option( 'orbis_openprovider_username', '' );
		$password = \get_option( 'orbis_openprovider_password', '' );

		if ( ! \is_string( $username ) || ! \is_string( $password ) || '' === $username || '' === $password ) {
			throw new RuntimeException( \__( 'The Openprovider username and password are not configured.', 'orbis-openprovider' ) );
		}

		return new self( $username, $password );
	}

	/**
	 * Split a domain name into the name and the extension, as Openprovider
	 * expects them. The extension is everything after the first dot, so
	 * `example.co.uk` becomes `example` and `co.uk`.
	 *
	 * @param string $domain_name Domain name.
	 * @return array{name: string, extension: string}
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public static function split_domain_name( string $domain_name ): array {
		$parts = \explode( '.', $domain_name, 2 );

		if ( 2 !== \count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
			throw new InvalidArgumentException(
				\sprintf(
					/* translators: %s: domain name */
					\__( 'Invalid domain name: %s.', 'orbis-openprovider' ),
					$domain_name
				)
			);
		}

		return [
			'name'      => $parts[0],
			'extension' => $parts[1],
		];
	}

	/**
	 * Get domains, keyed by domain name.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Domain_searchDomainRequest
	 * @return array<string, array{status: string, autorenew: string, expiration_date: string}>
	 * @throws RuntimeException When the request fails.
	 */
	public function get_domains(): array {
		$reply = $this->request(
			'searchDomainRequest',
			[
				'limit' => '1000',
			]
		);

		$domains = [];

		foreach ( $this->get_result_items( $reply ) as $item ) {
			$name = (string) $item->domain->name . '.' . (string) $item->domain->extension;

			$domains[ $name ] = [
				'status'          => (string) $item->status,
				'autorenew'       => $this->get_autorenew( $item ),
				'expiration_date' => (string) $item->expirationDate,
			];
		}

		return $domains;
	}

	/**
	 * Get a domain.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Domain_retrieveDomainRequest
	 * @param string $domain_name Domain name.
	 * @return array{
	 *     name: string,
	 *     id: int,
	 *     status: string,
	 *     order_date: string,
	 *     active_date: string,
	 *     expiration_date: string,
	 *     renewal_date: string,
	 *     autorenew: string,
	 *     is_locked: bool,
	 *     is_lockable: bool,
	 *     ns_group: string,
	 *     nameservers: list<Nameserver>,
	 *     owner_handle: string,
	 *     owner_company_name: string
	 * }
	 * @throws RuntimeException When the request fails.
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public function get_domain( string $domain_name ): array {
		$reply = $this->request(
			'retrieveDomainRequest',
			[
				'domain' => self::split_domain_name( $domain_name ),
			]
		);

		$data = $reply->data;

		$nameservers = [];

		if ( isset( $data->nameServers->array->item ) ) {
			foreach ( $data->nameServers->array->item as $item ) {
				$nameservers[] = [
					'name' => (string) $item->name,
					'ip'   => (string) $item->ip,
				];
			}
		}

		return [
			'name'               => $domain_name,
			'id'                 => (int) $data->id,
			'status'             => (string) $data->status,
			'order_date'         => (string) $data->orderDate,
			'active_date'        => (string) $data->activeDate,
			'expiration_date'    => (string) $data->expirationDate,
			'renewal_date'       => (string) $data->renewalDate,
			'autorenew'          => $this->get_autorenew( $data ),
			'is_locked'          => '1' === (string) $data->isLocked,
			'is_lockable'        => '1' === (string) $data->isLockable,
			'ns_group'           => (string) $data->nsGroup,
			'nameservers'        => $nameservers,
			'owner_handle'       => (string) $data->ownerHandle,
			'owner_company_name' => (string) $data->ownerCompanyName,
		];
	}

	/**
	 * Check the availability of domain names.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Domain_checkDomainRequest
	 * @param array<int, string> $domain_names Domain names, at most 15.
	 * @return list<array{domain: string, status: string, reason: string, premium: bool}>
	 * @throws RuntimeException When the request fails.
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public function check_domains( array $domain_names ): array {
		$reply = $this->request(
			'checkDomainRequest',
			[
				'domains' => \array_map( self::split_domain_name( ... ), $domain_names ),
			]
		);

		$results = [];

		if ( ! isset( $reply->data->array->item ) ) {
			return $results;
		}

		foreach ( $reply->data->array->item as $item ) {
			$results[] = [
				'domain'  => (string) $item->domain,
				'status'  => (string) $item->status,
				'reason'  => (string) $item->reason,
				'premium' => isset( $item->premium ),
			];
		}

		return $results;
	}

	/**
	 * Modify a domain.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Domain_modifyDomainRequest
	 * @param string               $domain_name Domain name.
	 * @param array<string, mixed> $data        Data, for example `nameServers`, `nsGroup`, `autorenew` or `isLocked`.
	 * @return void
	 * @throws RuntimeException When the request fails.
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public function modify_domain( string $domain_name, array $data ): void {
		$this->request(
			'modifyDomainRequest',
			\array_merge(
				[
					'domain' => self::split_domain_name( $domain_name ),
				],
				$data
			)
		);
	}

	/**
	 * Request the authorization (EPP) code of a domain.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Domain_requestAuthCodeDomainRequest
	 * @param string $domain_name Domain name.
	 * @return string
	 * @throws RuntimeException When the request fails.
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public function request_auth_code( string $domain_name ): string {
		$reply = $this->request(
			'requestAuthCodeDomainRequest',
			[
				'domain' => self::split_domain_name( $domain_name ),
			]
		);

		return (string) $reply->data->authCode;
	}

	/**
	 * Get DNS records of a zone, with the full (FQDN) record names.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Nameserver_searchZoneRecordDnsRequest
	 * @param string $name Domain name.
	 * @return list<DnsRecord>
	 * @throws RuntimeException When the request fails.
	 */
	public function get_dns_records( string $name ): array {
		$reply = $this->request(
			'searchZoneRecordDnsRequest',
			[
				'name'  => $name,
				'limit' => '500',
			]
		);

		$records = [];

		foreach ( $this->get_result_items( $reply ) as $item ) {
			$records[] = [
				'name'  => (string) $item->name,
				'type'  => (string) $item->type,
				'value' => (string) $item->value,
				'prio'  => (string) $item->prio,
				'ttl'   => (string) $item->ttl,
			];
		}

		return $records;
	}

	/**
	 * Replace all DNS records of a zone.
	 *
	 * Openprovider replaces the complete zone with the records in this
	 * request, and expects record names relative to the zone (an empty
	 * name for the apex). SOA and NS records are managed by Openprovider and
	 * refused in this request with error 808 "Invalid record type".
	 *
	 * @link https://github.com/acmesh-official/acme.sh/blob/master/dnsapi/dns_openprovider.sh
	 * @link https://doc.openprovider.eu/API_Module_Nameserver_modifyZoneDnsRequest
	 * @param string                $domain_name Domain name.
	 * @param array<int, DnsRecord> $records     DNS records, with relative names.
	 * @return void
	 * @throws RuntimeException When the request fails.
	 * @throws InvalidArgumentException When the domain name has no extension.
	 */
	public function modify_dns_zone( string $domain_name, array $records ): void {
		$items = [];

		foreach ( $records as $record ) {
			$item = [
				'type'  => $record['type'],
				'name'  => $record['name'],
				'value' => $record['value'],
				'ttl'   => $record['ttl'],
			];

			if ( '' !== $record['prio'] ) {
				$item['prio'] = $record['prio'];
			}

			$items[] = $item;
		}

		$this->request(
			'modifyZoneDnsRequest',
			[
				'domain'  => self::split_domain_name( $domain_name ),
				'type'    => 'master',
				'records' => $items,
			]
		);
	}

	/**
	 * Get the autorenew setting of a domain element. The Openprovider
	 * examples use both `autorenew` and `autoRenew`.
	 *
	 * @param SimpleXMLElement $element Domain element.
	 * @return string
	 */
	private function get_autorenew( SimpleXMLElement $element ): string {
		if ( isset( $element->autorenew ) ) {
			return (string) $element->autorenew;
		}

		return (string) $element->autoRenew;
	}

	/**
	 * Get the result items of a reply.
	 *
	 * @param SimpleXMLElement $reply Reply.
	 * @return list<SimpleXMLElement>
	 */
	private function get_result_items( SimpleXMLElement $reply ): array {
		$items = [];

		if ( ! isset( $reply->data->results->array->item ) ) {
			return $items;
		}

		foreach ( $reply->data->results->array->item as $item ) {
			$items[] = $item;
		}

		return $items;
	}

	/**
	 * Add data to an XML element: associative arrays become child elements,
	 * lists become `<array><item>…</item></array>` as Openprovider expects.
	 *
	 * @param SimpleXMLElement $element Element.
	 * @param array<mixed>     $data    Data.
	 * @return void
	 */
	private function add_xml_data( SimpleXMLElement $element, array $data ): void {
		if ( \array_is_list( $data ) ) {
			$array = $element->addChild( 'array' );

			foreach ( $data as $value ) {
				$this->add_xml_value( $array, 'item', $value );
			}

			return;
		}

		foreach ( $data as $key => $value ) {
			$this->add_xml_value( $element, (string) $key, $value );
		}
	}

	/**
	 * Add a value to an XML element as a child element.
	 *
	 * @param SimpleXMLElement $element Element.
	 * @param string           $name    Child element name.
	 * @param mixed            $value   Value.
	 * @return void
	 */
	private function add_xml_value( SimpleXMLElement $element, string $name, mixed $value ): void {
		if ( \is_array( $value ) ) {
			$this->add_xml_data( $element->addChild( $name ), $value );

			return;
		}

		$string = match ( true ) {
			\is_bool( $value )   => $value ? '1' : '0',
			\is_scalar( $value ) => (string) $value,
			default              => '',
		};

		$element->addChild( $name, \htmlspecialchars( $string, \ENT_XML1 ) );
	}

	/**
	 * Request.
	 *
	 * @param string       $command Command, for example `searchDomainRequest`.
	 * @param array<mixed> $data    Data, nested arrays become nested elements.
	 * @return SimpleXMLElement The `reply` element.
	 * @throws RuntimeException When the request fails or Openprovider returns an error.
	 */
	private function request( string $command, array $data ): SimpleXMLElement {
		$xml = new SimpleXMLElement( '<openXML />' );

		$credentials = $xml->addChild( 'credentials' );
		$credentials->addChild( 'username', \htmlspecialchars( $this->username, \ENT_XML1 ) );
		$credentials->addChild( 'password', \htmlspecialchars( $this->password, \ENT_XML1 ) );

		$this->add_xml_data( $xml->addChild( $command ), $data );

		$response = \wp_remote_post(
			'https://api.openprovider.eu/',
			[
				'body'    => (string) $xml->asXML(),
				// phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- Searching up to 1000 domains can take a while.
				'timeout' => 60,
			]
		);

		if ( \is_wp_error( $response ) ) {
			throw new RuntimeException( $response->get_error_message() );
		}

		if ( 200 !== \wp_remote_retrieve_response_code( $response ) ) {
			throw new RuntimeException( \__( 'Unexpected response from Openprovider.', 'orbis-openprovider' ) );
		}

		$body = \simplexml_load_string( \wp_remote_retrieve_body( $response ) );

		if ( false === $body || ! isset( $body->reply ) ) {
			throw new RuntimeException( \__( 'Unexpected response from Openprovider.', 'orbis-openprovider' ) );
		}

		$reply = $body->reply;

		$code = (int) $reply->code;

		if ( 0 !== $code ) {
			throw new RuntimeException(
				\sprintf(
					/* translators: 1: Openprovider error code, 2: Openprovider error description */
					\__( 'Openprovider error %1$d: %2$s', 'orbis-openprovider' ),
					$code,
					(string) $reply->desc
				)
			);
		}

		return $reply;
	}
}
