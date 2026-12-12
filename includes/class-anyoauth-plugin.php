<?php
/**
 * AnyOAuth login flow, shortcode and block.
 *
 * @package AnyOAuth_Login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin orchestration.
 */
class AnyOAuth_Plugin {

	private const STATE_PREFIX = 'anyoauth_state_';

	/**
	 * Singleton.
	 *
	 * @var AnyOAuth_Plugin|null
	 */
	private static ?AnyOAuth_Plugin $instance = null;

	/**
	 * Settings.
	 *
	 * @var AnyOAuth_Settings
	 */
	private AnyOAuth_Settings $settings;

	/**
	 * Instance.
	 */
	public static function instance(): AnyOAuth_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new AnyOAuth_Settings();
		add_action( 'admin_menu', array( $this->settings, 'register_page' ) );
		add_action( 'admin_init', array( $this->settings, 'register_settings' ) );
		add_action( 'admin_post_nopriv_anyoauth_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_anyoauth_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_nopriv_anyoauth_callback', array( $this, 'handle_callback' ) );
		add_action( 'admin_post_anyoauth_callback', array( $this, 'handle_callback' ) );
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Login URL for a provider.
	 */
	public function login_url( string $provider ): string {
		return add_query_arg(
			array(
				'action'   => 'anyoauth_login',
				'provider' => $provider,
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Register the shortcode.
	 */
	public function register_shortcode(): void {
		add_shortcode( 'anyoauth_login', array( $this, 'shortcode' ) );
	}

	/**
	 * Register a server-rendered block, no build step required.
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			'anyoauth/login',
			array(
				'api_version'     => 3,
				'attributes'      => array(
					'provider' => array(
						'type'    => 'string',
						'default' => '',
					),
					'label'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Shortcode output.
	 *
	 * @param array $atts Shortcode attributes.
	 */
	public function shortcode( $atts = array() ): string {
		$settings = AnyOAuth_Settings::get();
		$atts     = shortcode_atts(
			array(
				'provider' => $settings['provider'],
				'label'    => $settings['button_label'],
			),
			$atts,
			'anyoauth_login'
		);

		$provider = in_array( $atts['provider'], array( 'google', 'github', 'email' ), true ) ? $atts['provider'] : 'google';
		$label    = '' !== $atts['label'] ? $atts['label'] : __( 'Continue with AnyOAuth', 'anyoauth-login' );

		if ( ! AnyOAuth_Settings::client()->is_configured() ) {
			return current_user_can( 'manage_options' )
				? '<p>' . esc_html__( 'AnyOAuth is not configured. Add the client ID and secret in Settings → AnyOAuth Login.', 'anyoauth-login' ) . '</p>'
				: '';
		}

		return sprintf(
			'<a class="button anyoauth-login-button anyoauth-login-%1$s" href="%2$s" rel="nofollow">%3$s</a>',
			esc_attr( $provider ),
			esc_url( $this->login_url( $provider ) ),
			esc_html( $label )
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 */
	public function render_block( array $attributes ): string {
		return $this->shortcode(
			array(
				'provider' => (string) ( $attributes['provider'] ?? '' ),
				'label'    => (string) ( $attributes['label'] ?? '' ),
			)
		);
	}

	/**
	 * Start the login redirect.
	 */
	public function handle_login(): void {
		$settings = AnyOAuth_Settings::get();
		$provider = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : $settings['provider'];
		if ( ! in_array( $provider, array( 'google', 'github', 'email' ), true ) ) {
			$this->fail( 'invalid_provider' );
		}

		$client = AnyOAuth_Settings::client();
		if ( ! $client->is_configured() ) {
			$this->fail( 'not_configured' );
		}

		$state    = AnyOAuth_Client::random_token( 24 );
		$verifier = AnyOAuth_Client::random_token( 64 );
		$challenge = AnyOAuth_Client::code_challenge( $verifier );

		set_transient(
			self::STATE_PREFIX . $state,
			array(
				'verifier' => $verifier,
				'provider' => $provider,
			),
			10 * MINUTE_IN_SECONDS
		);

		$url = $client->authorize_url( $provider, $state, $challenge, AnyOAuth_Settings::callback_url() );
		wp_redirect( esc_url_raw( $url ) );
		exit;
	}

	/**
	 * Complete the login.
	 */
	public function handle_callback(): void {
		if ( isset( $_GET['error'] ) ) {
			$this->fail( 'access_denied' );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		if ( '' === $state || '' === $code ) {
			$this->fail( 'missing_code' );
		}

		$pending = get_transient( self::STATE_PREFIX . $state );
		delete_transient( self::STATE_PREFIX . $state );
		if ( ! is_array( $pending ) || empty( $pending['verifier'] ) || empty( $pending['provider'] ) ) {
			$this->fail( 'invalid_state' );
		}

		$client = AnyOAuth_Settings::client();
		$token  = $client->exchange_code( $code, (string) $pending['verifier'], AnyOAuth_Settings::callback_url() );
		if ( is_wp_error( $token ) || empty( $token['access_token'] ) ) {
			$this->fail( 'token_exchange_failed' );
		}

		$profile = $client->profile( (string) $token['access_token'] );
		if ( is_wp_error( $profile ) ) {
			$this->fail( 'profile_failed' );
		}

		$user = $this->find_or_create_user( $profile );
		if ( is_wp_error( $user ) ) {
			$this->fail( $user->get_error_code() );
		}

		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );

		$redirect = apply_filters( 'anyoauth_login_redirect', home_url( '/' ), $user, $profile );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Find the AnyOAuth user, or create one without email linking.
	 *
	 * @param array $profile Verified profile.
	 * @return WP_User|WP_Error
	 */
	private function find_or_create_user( array $profile ) {
		$subject = (string) $profile['subject'];
		$found   = get_users(
			array(
				'meta_key'   => 'anyoauth_subject',
				'meta_value' => $subject,
				'number'     => 1,
				'fields'     => 'all',
			)
		);
		if ( ! empty( $found ) ) {
			return $found[0];
		}

		$email = isset( $profile['email'] ) ? sanitize_email( (string) $profile['email'] ) : '';
		if ( '' !== $email && email_exists( $email ) ) {
			return new WP_Error( 'account_exists', __( 'An account with this email already exists. Sign in with your existing method.', 'anyoauth-login' ) );
		}

		$base = isset( $profile['username'] ) && '' !== $profile['username'] ? $profile['username'] : ( $profile['name'] ?? 'anyoauth' );
		$base = sanitize_user( (string) $base, true );
		if ( '' === $base ) {
			$base = 'anyoauth';
		}
		$username = $base;
		$suffix   = 1;
		while ( username_exists( $username ) ) {
			$username = $base . '-' . $suffix;
			++$suffix;
		}

		$settings = AnyOAuth_Settings::get();
		$user_id  = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'display_name' => (string) ( $profile['name'] ?? $username ),
				'user_pass'    => wp_generate_password( 32, true, true ),
				'role'         => $settings['default_role'],
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( $user_id, 'anyoauth_subject', $subject );
		update_user_meta( $user_id, 'anyoauth_provider', (string) ( $profile['provider'] ?? '' ) );

		return get_user_by( 'id', $user_id );
	}

	/**
	 * Redirect back with an error code.
	 */
	private function fail( string $code ): void {
		wp_safe_redirect(
			add_query_arg(
				'anyoauth_error',
				sanitize_key( $code ),
				home_url( '/' )
			)
		);
		exit;
	}
}
