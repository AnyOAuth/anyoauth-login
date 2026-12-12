<?php
/**
 * AnyOAuth settings.
 *
 * @package AnyOAuth_Login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page and option handling.
 */
class AnyOAuth_Settings {

	public const OPTION = 'anyoauth_login_settings';

	/**
	 * Defaults.
	 */
	public static function defaults(): array {
		return array(
			'client_id'     => '',
			'client_secret' => '',
			'provider'      => 'google',
			'default_role'  => 'subscriber',
			'button_label'  => __( 'Continue with AnyOAuth', 'anyoauth-login' ),
			'api_base'      => 'https://api.anyoauth.com',
		);
	}

	/**
	 * Current settings.
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * HTTP client for the current settings.
	 */
	public static function client(): AnyOAuth_Client {
		return new AnyOAuth_Client( self::get() );
	}

	/**
	 * Exact callback URL.
	 */
	public static function callback_url(): string {
		return admin_url( 'admin-post.php?action=anyoauth_callback' );
	}

	/**
	 * Register the settings page.
	 */
	public function register_page(): void {
		add_options_page(
			__( 'AnyOAuth Login', 'anyoauth-login' ),
			__( 'AnyOAuth Login', 'anyoauth-login' ),
			'manage_options',
			'anyoauth-login',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings, sections and fields.
	 */
	public function register_settings(): void {
		register_setting(
			'anyoauth_login',
			self::OPTION,
			array( 'sanitize_callback' => array( $this, 'sanitize' ) )
		);

		add_settings_section(
			'anyoauth_login_main',
			__( 'Project credentials', 'anyoauth-login' ),
			array( $this, 'render_section' ),
			'anyoauth-login'
		);

		$this->field( 'client_id', __( 'Client ID', 'anyoauth-login' ), 'text' );
		$this->field( 'client_secret', __( 'Client secret', 'anyoauth-login' ), 'password' );
		$this->field( 'provider', __( 'Default provider', 'anyoauth-login' ), 'provider' );
		$this->field( 'default_role', __( 'New user role', 'anyoauth-login' ), 'role' );
		$this->field( 'button_label', __( 'Button label', 'anyoauth-login' ), 'text' );
	}

	/**
	 * Add one field.
	 */
	private function field( string $key, string $label, string $type ): void {
		add_settings_field(
			'anyoauth_login_' . $key,
			$label,
			array( $this, 'render_field' ),
			'anyoauth-login',
			'anyoauth_login_main',
			array(
				'key'  => $key,
				'type' => $type,
			)
		);
	}

	/**
	 * Section description.
	 */
	public function render_section(): void {
		printf(
			'<p>%s</p><p><code>%s</code></p>',
			esc_html__( 'Create a project in AnyOAuth and register the callback URL below exactly.', 'anyoauth-login' ),
			esc_html( self::callback_url() )
		);
	}

	/**
	 * Render a field.
	 *
	 * @param array $args Field args.
	 */
	public function render_field( array $args ): void {
		$settings = self::get();
		$key      = (string) $args['key'];
		$value    = (string) ( $settings[ $key ] ?? '' );
		$name     = self::OPTION . '[' . $key . ']';

		if ( 'provider' === $args['type'] ) {
			echo '<select name="' . esc_attr( $name ) . '">';
			foreach ( array(
				'google' => __( 'Google', 'anyoauth-login' ),
				'github' => __( 'GitHub', 'anyoauth-login' ),
				'email'  => __( 'Passwordless email', 'anyoauth-login' ),
			) as $id => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $id ), selected( $value, $id, false ), esc_html( $label ) );
			}
			echo '</select>';
			return;
		}

		if ( 'role' === $args['type'] ) {
			echo '<select name="' . esc_attr( $name ) . '">';
			foreach ( wp_roles()->get_names() as $role => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $role ), selected( $value, $role, false ), esc_html( translate_user_role( $label ) ) );
			}
			echo '</select>';
			return;
		}

		printf(
			'<input type="%s" name="%s" value="%s" class="regular-text" autocomplete="off" />',
			esc_attr( $args['type'] ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param mixed $input Raw input.
	 */
	public function sanitize( $input ): array {
		$old    = self::get();
		$input  = is_array( $input ) ? $input : array();
		$clean  = $old;
		$clean['client_id']    = sanitize_text_field( (string) ( $input['client_id'] ?? '' ) );
		$clean['client_secret'] = sanitize_text_field( (string) ( $input['client_secret'] ?? '' ) );
		if ( '' === $clean['client_secret'] ) {
			$clean['client_secret'] = (string) $old['client_secret'];
		}
		$clean['provider']     = in_array( ( $input['provider'] ?? '' ), array( 'google', 'github', 'email' ), true ) ? $input['provider'] : 'google';
		$clean['default_role'] = sanitize_key( (string) ( $input['default_role'] ?? 'subscriber' ) );
		if ( null === get_role( $clean['default_role'] ) ) {
			$clean['default_role'] = 'subscriber';
		}
		$clean['button_label'] = sanitize_text_field( (string) ( $input['button_label'] ?? $old['button_label'] ) );
		$clean['api_base']     = esc_url_raw( (string) ( $input['api_base'] ?? $old['api_base'] ) );
		if ( '' === $clean['api_base'] ) {
			$clean['api_base'] = 'https://api.anyoauth.com';
		}

		return $clean;
	}

	/**
	 * Settings page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AnyOAuth Login', 'anyoauth-login' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'anyoauth_login' );
				do_settings_sections( 'anyoauth-login' );
				submit_button();
				?>
			</form>
			<p><?php esc_html_e( 'Shortcode:', 'anyoauth-login' ); ?> <code>[anyoauth_login provider="github"]</code></p>
		</div>
		<?php
	}
}
