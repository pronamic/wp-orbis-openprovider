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

use RuntimeException;
use SimpleXMLElement;

/**
 * Client for the Openprovider XML API
 *
 * @link https://doc.openprovider.eu/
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
	 * Get domains, keyed by domain name.
	 *
	 * @return array<string, array{status: string, autorenew: string}>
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
				'status'    => (string) $item->status,
				'autorenew' => (string) $item->autorenew,
			];
		}

		return $domains;
	}

	/**
	 * Get DNS records of a zone.
	 *
	 * @link https://doc.openprovider.eu/API_Module_Nameserver_searchZoneRecordDnsRequest
	 * @param string $name Domain name.
	 * @return list<array{name: string, type: string, value: string, prio: string, ttl: string}>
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
	 * Request.
	 *
	 * @param string                $command Command, for example `searchDomainRequest`.
	 * @param array<string, string> $data    Data.
	 * @return SimpleXMLElement The `reply` element.
	 * @throws RuntimeException When the request fails or Openprovider returns an error.
	 */
	private function request( string $command, array $data ): SimpleXMLElement {
		$xml = new SimpleXMLElement( '<openXML />' );

		$credentials = $xml->addChild( 'credentials' );
		$credentials->addChild( 'username', \htmlspecialchars( $this->username, \ENT_XML1 ) );
		$credentials->addChild( 'password', \htmlspecialchars( $this->password, \ENT_XML1 ) );

		$request = $xml->addChild( $command );

		foreach ( $data as $key => $value ) {
			$request->addChild( $key, \htmlspecialchars( $value, \ENT_XML1 ) );
		}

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
