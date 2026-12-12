<?php
/**
 * AnyOAuth HTTP client.
 *
 * @package AnyOAuth_Login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Talks to the AnyOAuth authorization, token and profile endpoints.
 */
class AnyOAuth_Client {

	/**
	 * API origin.
	 *
	 * @var string
	 */
	private string $base_url;

	/**
	 * Project client ID.
	 *
	 * @var string
	 */
	private string $client_id;

	/**
	 * Project client secret.
	 *
	 * @var string
	 */
	private string $client_secret;

	/**
	 * Constructor.
	 *
	 * @param array $settings Plugin settings.
	 */
	public function __construct( array $settings ) {
		$this->base_url      = rtrim( (string) ( $settings['api_base'] ?? 'https://api.anyoauth.com' ), '/' );
		$this->client_id     = (string) ( $settings['client_id'] ?? '' );
		$this->client_secret = (string) ( $settings['client_secret'] ?? '' );
	}

	/**
	 * Whether the project credentials are present.
	 */
	public function is_configured(): bool {
		return '' !== $this->client_id && '' !== $this->client_secret;
	}

	/**
	 * Build the authorization URL.
	 *
	 * @param string $provider  google, github or email.
	 * @param string $state     Opaque state.
	 * @param string $challenge PKCE S256 challenge.
	 * @param string $redirect  Exact callback URL.
	 */
	public function authorize_url( string $provider, string $state, string $challenge, string $redirect ): string {
		$query = http_build_query(
			array(
				'client_id'             => $this->client_id,
				'provider'              => $provider,
				'redirect_uri'          => $redirect,
				'response_type'         => 'code',
				'state'                 => $state,
				'code_challenge'        => $challenge,
				'code_challenge_method' => 'S256',
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);

		return $this->base_url . '/authorize?' . $query;
	}

	/**
	 * Exchange an authorization code for a profile token.
	 *
	 * @param string $code     Authorization code.
	 * @param string $verifier PKCE verifier.
	 * @param string $redirect Exact callback URL.
	 * @return array|WP_Error
	 */
	public function exchange_code( string $code, string $verifier, string $redirect ) {
		$response = wp_remote_post(
			$this->base_url . '/v1/token',
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'client_id'     => $this->client_id,
					'client_secret' => $this->client_secret,
					'code'          => $code,
					'redirect_uri'  => $redirect,
					'code_verifier' => $verifier,
				),
			)
		);

		return $this->decode( $response, 'token' );
	}

	/**
	 * Read the verified profile.
	 *
	 * @param string $access_token Profile token.
	 * @return array|WP_Error
	 */
	public function profile( string $access_token ) {
		$response = wp_remote_get(
			$this->base_url . '/v1/profile',
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . $access_token,
				),
			)
		);

		$profile = $this->decode( $response, 'profile' );
		if ( is_wp_error( $profile ) ) {
			return $profile;
		}
		if ( ! isset( $profile['subject'] ) || ! is_string( $profile['subject'] ) || '' === $profile['subject'] ) {
			return new WP_Error( 'anyoauth_invalid_profile', __( 'AnyOAuth returned an invalid profile.', 'anyoauth-login' ) );
		}

		return $profile;
	}

	/**
	 * Decode a WordPress HTTP response.
	 *
	 * @param array|WP_Error $response HTTP response.
	 * @param string         $context  token or profile.
	 * @return array|WP_Error
	 */
	private function decode( $response, string $context ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );
		$data   = json_decode( $body, true );

		if ( $status < 200 || $status >= 300 ) {
			return new WP_Error(
				'anyoauth_http_' . $context,
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'AnyOAuth returned HTTP %d.', 'anyoauth-login' ),
					$status
				)
			);
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'anyoauth_invalid_json', __( 'AnyOAuth returned an invalid response.', 'anyoauth-login' ) );
		}

		return $data;
	}

	/**
	 * Base64url-encoded SHA-256 PKCE challenge.
	 *
	 * @param string $verifier PKCE verifier.
	 */
	public static function code_challenge( string $verifier ): string {
		return rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );
	}

	/**
	 * Random base64url token.
	 *
	 * @param int $bytes Entropy bytes.
	 */
	public static function random_token( int $bytes = 32 ): string {
		return rtrim( strtr( base64_encode( random_bytes( $bytes ) ), '+/', '-_' ), '=' );
	}
}
