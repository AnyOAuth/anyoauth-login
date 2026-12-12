<?php
/**
 * Dependency-free checks for the AnyOAuth client helpers.
 */

define( 'ABSPATH', __DIR__ );

require_once __DIR__ . '/../includes/class-anyoauth-client.php';

$failures = array();

function check( bool $condition, string $message ): void {
	global $failures;
	if ( ! $condition ) {
		$failures[] = $message;
	}
}

$client = new AnyOAuth_Client(
	array(
		'client_id'     => 'prj_test',
		'client_secret' => 'secret',
		'api_base'      => 'https://api.anyoauth.com/',
	)
);

check( $client->is_configured(), 'configured client' );
check( ! ( new AnyOAuth_Client( array() ) )->is_configured(), 'unconfigured client' );

$verifier  = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
$challenge = AnyOAuth_Client::code_challenge( $verifier );
check( 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM' === $challenge, 'RFC 7636 challenge' );

$url   = $client->authorize_url( 'github', 'state-value', $challenge, 'https://app.example/callback' );
$query = array();
parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
check( 'https://api.anyoauth.com/authorize' === strtok( $url, '?' ), 'authorize origin' );
check( 'prj_test' === $query['client_id'], 'client id' );
check( 'github' === $query['provider'], 'provider' );
check( 'state-value' === $query['state'], 'state' );
check( 'S256' === $query['code_challenge_method'], 'PKCE method' );
check( $challenge === $query['code_challenge'], 'PKCE challenge' );

$token = AnyOAuth_Client::random_token( 32 );
check( 43 === strlen( $token ), 'random token length' );
check( $token !== AnyOAuth_Client::random_token( 32 ), 'random token uniqueness' );

if ( $failures ) {
	fwrite( STDERR, "FAIL\n" . implode( "\n", $failures ) . "\n" );
	exit( 1 );
}

echo "PASS AnyOAuth WordPress client helpers\n";
