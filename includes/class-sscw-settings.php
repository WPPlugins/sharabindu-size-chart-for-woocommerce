<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCW_Settings {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action(
			'admin_enqueue_scripts',
			function ( $hook ) {
				if ( false !== strpos( $hook, 'apsc-settings' ) ) {
					wp_enqueue_style( 'sscw-admin', SSCW_URL . 'assets/admin.css', array(), SSCW_VERSION );
					wp_enqueue_style( 'sscw-admin-ui', SSCW_URL . 'assets/admin-ui.css', array( 'sscw-admin' ), SSCW_VERSION );
				}
			}
		);
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . SSCW_Helpers::CPT, __( 'Size Chart Settings', 'sharabindu-size-chart-for-woocommerce' ), __( 'Settings', 'sharabindu-size-chart-for-woocommerce' ), 'manage_options', 'apsc-settings', array( __CLASS__, 'page' ) );
	}

	public static function register() {
		register_setting(
			'apsc_settings_group',
			'apsc_settings',
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) )
		);
	}

	/**
	 * Values already stored that this screen does not edit (for example roles saved by the Pro
	 * plugin) are kept as they are.
	 */
	public static function sanitize( $in ) {
		$d   = SSCW_Helpers::global_defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		$v                 = sanitize_text_field( isset( $in['link_title'] ) ? $in['link_title'] : '' );
		$out['link_title'] = '' !== $v ? $v : $d['link_title'];

		$out['link_type']      = ( isset( $in['link_type'] ) && in_array( $in['link_type'], array( 'button', 'link' ), true ) ) ? $in['link_type'] : 'button';
		$out['label_position'] = ( isset( $in['label_position'] ) && isset( SSCW_Helpers::label_positions()[ $in['label_position'] ] ) ) ? $in['label_position'] : 'before_summary';
		$out['popup_size']     = ( isset( $in['popup_size'] ) && in_array( $in['popup_size'], array( 'small', 'medium', 'large' ), true ) ) ? $in['popup_size'] : 'medium';

		foreach ( array( 'head_bg', 'head_color', 'even_color', 'odd_color' ) as $k ) {
			$c       = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$lc                  = isset( $in['label_color'] ) ? sanitize_hex_color( $in['label_color'] ) : '';
		$out['label_color'] = $lc ? $lc : '';

		$old = get_option( 'apsc_settings', array() );
		$out = array_merge( is_array( $old ) ? $old : array(), $out );
		return apply_filters( 'apsc_sanitize_global_settings', $out, $in );
	}

	private static function color_field( $name, $val ) {
		return '<input type="text" class="sscw-color" name="apsc_settings[' . esc_attr( $name ) . ']" value="' . esc_attr( $val ) . '" placeholder="#000000" maxlength="7" pattern="#[0-9a-fA-F]{6}" style="width:110px"> <input type="color" value="' . esc_attr( $val ? $val : '#000000' ) . '" oninput="this.previousElementSibling.value=this.value" aria-label="' . esc_attr__( 'Pick a color', 'sharabindu-size-chart-for-woocommerce' ) . '">';
	}

	private static function frow( $label, $html, $desc = '' ) {
		echo '<tr><th>' . esc_html( $label );
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	private static function sel( $name, $opts, $cur ) {
		$h = '<select name="apsc_settings[' . esc_attr( $name ) . ']">';
		foreach ( $opts as $v => $l ) {
			$h .= '<option value="' . esc_attr( $v ) . '"' . selected( $cur, $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$g = SSCW_Helpers::global_settings();
		echo '<div class="wrap sscw-wrap"><h1>' . esc_html__( 'Sharabindu Size Chart – Settings', 'sharabindu-size-chart-for-woocommerce' ) . '</h1>';
		echo '<div class="sscw-hero"><div class="sscw-hero-l"><span class="sscw-hero-ico">' . wp_kses_post( SSCW_Admin::hero_icon() ) . '</span><div><h2>' . esc_html__( 'Size Chart Settings', 'sharabindu-size-chart-for-woocommerce' ) . '<span class="sscw-ver">v' . esc_html( SSCW_VERSION ) . '</span></h2><p>' . esc_html__( 'Colors, labels and popup behaviour in one place.', 'sharabindu-size-chart-for-woocommerce' ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<a class="sscw-btn-hero" href="' . esc_url( SSCW_Helpers::list_url() ) . '">' . esc_html__( '← All Size Charts', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div>';

		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'sharabindu-size-chart-for-woocommerce' ) . '</p></div>';
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'apsc_settings_group' );
		echo '<div class="sscw-cards">';

		/* 1. Table style */
		echo '<div class="sscw-card"><h3>' . esc_html__( 'Table Style', 'sharabindu-size-chart-for-woocommerce' ) . '</h3><p class="description">' . esc_html__( 'Colors used by every size chart table. Use hex colors such as #000000.', 'sharabindu-size-chart-for-woocommerce' ) . '</p><table class="form-table"><tbody>';
		self::frow( __( 'Table Head Background Color', 'sharabindu-size-chart-for-woocommerce' ), self::color_field( 'head_bg', $g['head_bg'] ) );
		self::frow( __( 'Table Head Font Color', 'sharabindu-size-chart-for-woocommerce' ), self::color_field( 'head_color', $g['head_color'] ) );
		self::frow( __( 'Table Even Row Color', 'sharabindu-size-chart-for-woocommerce' ), self::color_field( 'even_color', $g['even_color'] ) );
		self::frow( __( 'Table Odd Row Color', 'sharabindu-size-chart-for-woocommerce' ), self::color_field( 'odd_color', $g['odd_color'] ) );
		echo '</tbody></table></div>';

		/* 2. Button / link */
		echo '<div class="sscw-card"><h3>' . esc_html__( 'Button / Link', 'sharabindu-size-chart-for-woocommerce' ) . '</h3><p class="description">' . esc_html__( 'Used by all size charts unless a chart sets its own.', 'sharabindu-size-chart-for-woocommerce' ) . '</p><table class="form-table"><tbody>';
		self::frow( __( 'Size Chart Link Title', 'sharabindu-size-chart-for-woocommerce' ), '<input type="text" class="regular-text" name="apsc_settings[link_title]" value="' . esc_attr( $g['link_title'] ) . '">' );
		self::frow(
			__( 'Size Chart Link Type', 'sharabindu-size-chart-for-woocommerce' ),
			self::sel(
				'link_type',
				array(
					'button' => __( 'Button', 'sharabindu-size-chart-for-woocommerce' ),
					'link'   => __( 'Link', 'sharabindu-size-chart-for-woocommerce' ),
				),
				$g['link_type']
			)
		);
		self::frow( __( 'Label Text Color', 'sharabindu-size-chart-for-woocommerce' ), self::color_field( 'label_color', $g['label_color'] ), __( 'Hex color of the button or link (e.g. #1a73e8). Leave empty to use your theme color.', 'sharabindu-size-chart-for-woocommerce' ) );
		echo '</tbody></table></div>';

		/* 3. Pop up */
		echo '<div class="sscw-card"><h3>' . esc_html__( 'Pop Up Settings', 'sharabindu-size-chart-for-woocommerce' ) . '</h3><table class="form-table"><tbody>';
		self::frow( __( 'Chart Popup Label Position', 'sharabindu-size-chart-for-woocommerce' ), self::sel( 'label_position', SSCW_Helpers::label_positions(), $g['label_position'] ) );
		self::frow(
			__( 'Chart Popup Size', 'sharabindu-size-chart-for-woocommerce' ),
			self::sel(
				'popup_size',
				array(
					'small'  => __( 'Small', 'sharabindu-size-chart-for-woocommerce' ),
					'medium' => __( 'Medium', 'sharabindu-size-chart-for-woocommerce' ),
					'large'  => __( 'Large', 'sharabindu-size-chart-for-woocommerce' ),
				),
				$g['popup_size']
			)
		);
		echo '</tbody></table></div>';

		echo '</div>';
		submit_button( __( 'Save Changes', 'sharabindu-size-chart-for-woocommerce' ) );
		echo '</form></div>';
	}
}
