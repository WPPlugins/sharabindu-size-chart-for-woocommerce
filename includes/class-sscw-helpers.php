<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCW_Helpers {
	const CPT = 'apsc_chart';

	public static function list_url() {
		return admin_url( 'edit.php?post_type=' . self::CPT );
	}

	/* ------------------------------------------------------------ settings */

	public static function global_defaults() {
		return array(
			'head_bg'        => '#000000',
			'head_color'     => '#ffffff',
			'even_color'     => '#ffffff',
			'odd_color'      => '#f4f4f4',
			'link_title'     => __( 'Size Chart', 'sharabindu-size-chart-for-woocommerce' ),
			'link_type'      => 'button',
			'label_position' => 'before_summary',
			'label_color'    => '',
			'popup_size'     => 'medium',
		);
	}

	public static function global_settings() {
		$o = get_option( 'apsc_settings', array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::global_defaults() );
	}

	public static function chart_defaults() {
		return apply_filters(
			'apsc_chart_defaults',
			array(
				'popup_title' => '',
				'link_title'  => '',
				'link_type'   => 'global',
				'font_size'   => 'M',
				'note'        => '',
			)
		);
	}

	public static function chart_settings( $id ) {
		$s = get_post_meta( $id, '_apsc_settings', true );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::chart_defaults() );
	}

	public static function default_rows() {
		return array(
			array( 'Size', 'Chest (in)', 'Chest (cm)' ),
			array( 'S', '36-38', '91-96' ),
			array( 'M', '38-40', '96-101' ),
			array( 'L', '40-42', '101-106' ),
		);
	}

	public static function chart_rows( $id ) {
		$j = get_post_meta( $id, '_apsc_table', true );
		$r = is_string( $j ) ? json_decode( $j, true ) : null;
		if ( ! is_array( $r ) || ! $r ) {
			return self::default_rows();
		}
		return $r;
	}

	public static function meta_ids( $id, $key ) {
		$v = get_post_meta( $id, $key, true );
		return is_array( $v ) ? array_map( 'intval', $v ) : array();
	}

	public static function label_positions() {
		return array(
			'before_summary'   => __( 'Before Summary Text', 'sharabindu-size-chart-for-woocommerce' ),
			'after_title'      => __( 'After Title', 'sharabindu-size-chart-for-woocommerce' ),
			'after_price'      => __( 'After Price', 'sharabindu-size-chart-for-woocommerce' ),
			'after_short_desc' => __( 'After Short Description', 'sharabindu-size-chart-for-woocommerce' ),
			'before_cart'      => __( 'Before Add to Cart Button', 'sharabindu-size-chart-for-woocommerce' ),
			'after_cart'       => __( 'After Add to Cart Button', 'sharabindu-size-chart-for-woocommerce' ),
			'after_meta'       => __( 'After Product Meta', 'sharabindu-size-chart-for-woocommerce' ),
		);
	}

	/* ----------------------------------------------------------- sanitizing */

	public static function sanitize_rows( $rows ) {
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$out = array();
		$max = 0;
		foreach ( array_slice( $rows, 0, 300 ) as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$row = array();
			foreach ( array_slice( array_values( $r ), 0, 30 ) as $c ) {
				$row[] = sanitize_text_field( is_scalar( $c ) ? (string) $c : '' );
			}
			$max   = max( $max, count( $row ) );
			$out[] = $row;
		}
		foreach ( $out as $k => $r ) {
			$out[ $k ] = array_pad( $r, $max, '' );
		}
		return $out;
	}

	public static function sanitize_settings( $raw ) {
		$d = self::chart_defaults();
		$r = is_array( $raw ) ? $raw : array();
		$o = array();

		$o['popup_title'] = sanitize_text_field( isset( $r['popup_title'] ) ? $r['popup_title'] : '' );
		$o['link_title']  = sanitize_text_field( isset( $r['link_title'] ) ? $r['link_title'] : '' );
		$o['note']        = sanitize_text_field( isset( $r['note'] ) ? $r['note'] : '' );

		$type              = isset( $r['link_type'] ) ? $r['link_type'] : '';
		$o['link_type']    = in_array( $type, array( 'global', 'button', 'link' ), true ) ? $type : $d['link_type'];
		$size              = isset( $r['font_size'] ) ? $r['font_size'] : '';
		$o['font_size']    = in_array( $size, array( 'S', 'M', 'L', 'XL', 'XXL' ), true ) ? $size : $d['font_size'];

		return apply_filters( 'apsc_sanitized_chart_settings', $o, $o );
	}

	/** Sanitize every value of a (possibly nested) array as plain text. */
	public static function clean_deep( $v ) {
		return map_deep( $v, 'sanitize_text_field' );
	}

	/** Chart table posted by the editor: sanitize the JSON string first, then every cell. */
	public static function posted_table() {
		if ( ! isset( $_POST['apsc_table'] ) || ! is_string( $_POST['apsc_table'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce.
			return array();
		}
		$json    = sanitize_text_field( wp_unslash( $_POST['apsc_table'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$decoded = json_decode( $json, true );
		return is_array( $decoded ) ? self::clean_deep( $decoded ) : array();
	}

	/** Chart settings posted by the editor, sanitized as text. */
	public static function posted_settings() {
		if ( ! isset( $_POST['apsc_settings'] ) || ! is_array( $_POST['apsc_settings'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce.
			return array();
		}
		return self::clean_deep( wp_unslash( $_POST['apsc_settings'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by map_deep().
	}

	/** A list of IDs posted by the editor (products or categories). */
	public static function posted_ids( $key ) {
		if ( ! isset( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce.
			return array();
		}
		return self::ids( array_map( 'absint', wp_unslash( $_POST[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to integers.
	}

	public static function ids( $v ) {
		return is_array( $v ) ? array_values( array_filter( array_map( 'absint', $v ) ) ) : array();
	}

	/**
	 * Save a chart payload. Settings are merged into what is already stored, so values written
	 * by the Pro add-on are never lost when a chart is saved here. Tags and attributes are not
	 * touched in the free version.
	 */
	public static function save_chart_meta( $id, $d ) {
		$old = get_post_meta( $id, '_apsc_settings', true );
		$new = self::sanitize_settings( isset( $d['settings'] ) ? $d['settings'] : array() );
		update_post_meta( $id, '_apsc_settings', is_array( $old ) ? array_merge( $old, $new ) : $new );

		$rows = self::sanitize_rows( isset( $d['table'] ) ? $d['table'] : array() );
		update_post_meta( $id, '_apsc_table', wp_slash( wp_json_encode( $rows ) ) );
		update_post_meta( $id, '_apsc_cats', self::ids( isset( $d['cats'] ) ? $d['cats'] : array() ) );
		update_post_meta( $id, '_apsc_products', self::ids( isset( $d['products'] ) ? $d['products'] : array() ) );
	}

	/* ------------------------------------------------------------ rendering */

	/** Split rows into tables. "***Title" = section title, "**" = new table. */
	public static function split_tables( $rows ) {
		$tables  = array();
		$current = array(
			'title' => '',
			'rows'  => array(),
		);
		foreach ( $rows as $row ) {
			$first = isset( $row[0] ) ? trim( $row[0] ) : '';
			if ( 0 === strpos( $first, '**' ) ) {
				if ( $current['rows'] ) {
					$tables[] = $current;
				}
				$current = array(
					'title' => '',
					'rows'  => array(),
				);
				if ( 0 === strpos( $first, '***' ) ) {
					$current['title'] = trim( substr( $first, 3 ) );
				}
			} else {
				$current['rows'][] = $row;
			}
		}
		if ( $current['rows'] ) {
			$tables[] = $current;
		}
		return $tables;
	}

	public static function render_table( $rows ) {
		$html = '';
		foreach ( self::split_tables( $rows ) as $t ) {
			if ( $t['title'] ) {
				$html .= '<h4 class="sscw-section-title">' . esc_html( $t['title'] ) . '</h4>';
			}
			$html .= '<div class="sscw-table-wrap"><table class="sscw-table">';
			foreach ( $t['rows'] as $i => $row ) {
				if ( 0 === $i ) {
					$html .= '<thead><tr>';
					foreach ( $row as $c ) {
						$html .= '<th>' . esc_html( $c ) . '</th>';
					}
					$html .= '</tr></thead><tbody>';
				} else {
					$html .= '<tr>';
					foreach ( $row as $c ) {
						$html .= '<td>' . esc_html( $c ) . '</td>';
					}
					$html .= '</tr>';
				}
			}
			$html .= '</tbody></table></div>';
		}
		return $html;
	}

	/** Convert every number inside a string (ranges like "36-38" work). $to: cm or kg. */
	public static function convert_text( $text, $to ) {
		$map = array(
			'cm' => 2.54,
			'kg' => 0.45359237,
		);
		if ( ! isset( $map[ $to ] ) ) {
			return $text;
		}
		$f = $map[ $to ];
		return preg_replace_callback(
			'/\d+(?:[.,]\d+)?/',
			function ( $m ) use ( $f, $to ) {
				$n = (float) str_replace( ',', '.', $m[0] ) * $f;
				$d = 'cm' === $to ? ( $n < 30 ? 1 : 0 ) : 1;
				$o = number_format( round( $n, $d ), $d, '.', '' );
				return false !== strpos( $o, '.' ) ? rtrim( rtrim( $o, '0' ), '.' ) : $o;
			},
			$text
		);
	}

	/**
	 * Inline style attribute value for a chart: font size and table colors as CSS variables.
	 * The rules that use them live in front.css, so no <style> tag is printed.
	 */
	public static function chart_vars( $s, $g ) {
		$fs  = array(
			'S'   => 12,
			'M'   => 14,
			'L'   => 16,
			'XL'  => 18,
			'XXL' => 20,
		);
		$sz  = isset( $fs[ $s['font_size'] ] ) ? $fs[ $s['font_size'] ] : 14;
		$def = self::global_defaults();
		$col = array();
		foreach ( array( 'head_bg', 'head_color', 'even_color', 'odd_color' ) as $k ) {
			$c         = sanitize_hex_color( isset( $g[ $k ] ) ? $g[ $k ] : '' );
			$col[ $k ] = $c ? $c : $def[ $k ];
		}
		return '--sscw-fs:' . (int) $sz . 'px;--sscw-head-bg:' . $col['head_bg'] . ';--sscw-head-color:' . $col['head_color'] . ';--sscw-even:' . $col['even_color'] . ';--sscw-odd:' . $col['odd_color'] . ';';
	}

	/* --------------------------------------------------------- capabilities */

	public static function sync_caps() {
		$caps    = array( 'edit_apsc_chart', 'read_apsc_chart', 'delete_apsc_chart', 'edit_apsc_charts', 'edit_others_apsc_charts', 'publish_apsc_charts', 'read_private_apsc_charts', 'delete_apsc_charts', 'delete_private_apsc_charts', 'delete_published_apsc_charts', 'delete_others_apsc_charts', 'edit_private_apsc_charts', 'edit_published_apsc_charts', 'create_apsc_charts' );
		$allowed = array_unique( array_merge( array( 'administrator' ), (array) apply_filters( 'apsc_allowed_roles', array( 'administrator' ) ) ) );
		// Capabilities are only ever added here. Nothing is removed from any role, so access that
		// was granted earlier (for example by the Pro plugin) is never revoked.
		foreach ( $allowed as $name ) {
			$role = get_role( $name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/** Safety net: give administrators the capabilities once per version, even if activation was skipped. */
	public static function maybe_sync_caps() {
		if ( get_option( 'apsc_caps_version' ) === SSCW_VERSION || ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::sync_caps();
		update_option( 'apsc_caps_version', SSCW_VERSION );
		wp_get_current_user()->get_role_caps();
	}
}
