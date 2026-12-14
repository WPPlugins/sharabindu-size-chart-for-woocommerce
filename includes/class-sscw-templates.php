<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A few ready-made size charts, imported on demand as a draft chart.
 */
class SSCW_Templates {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_apsc_import_template', array( __CLASS__, 'import' ) );
		add_action(
			'admin_enqueue_scripts',
			function ( $hook ) {
				if ( false !== strpos( $hook, 'apsc-templates' ) ) {
					wp_enqueue_style( 'sscw-admin', SSCW_URL . 'assets/admin.css', array(), SSCW_VERSION );
					wp_enqueue_style( 'sscw-admin-ui', SSCW_URL . 'assets/admin-ui.css', array( 'sscw-admin' ), SSCW_VERSION );
				}
			}
		);
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . SSCW_Helpers::CPT, __( 'Template Library', 'sharabindu-size-chart-for-woocommerce' ), __( 'Templates', 'sharabindu-size-chart-for-woocommerce' ), 'edit_apsc_charts', 'apsc-templates', array( __CLASS__, 'page' ) );
	}

	/**
	 * Measurements are stored in inches / lb; the cm / kg columns are generated.
	 * meas: array( label, 'len'|'wt' ).
	 */
	public static function all() {
		return array(
			'mens-tops'    => array(
				'name'  => __( "Men's T-Shirts & Tops", 'sharabindu-size-chart-for-woocommerce' ),
				'emoji' => '👕',
				'desc'  => __( 'Chest and waist ranges from XS to 3XL.', 'sharabindu-size-chart-for-woocommerce' ),
				'fixed' => array( 'Size' ),
				'meas'  => array( array( 'Chest', 'len' ), array( 'Waist', 'len' ) ),
				'rows'  => array(
					array( 'XS', '32-34', '26-28' ),
					array( 'S', '34-36', '28-30' ),
					array( 'M', '38-40', '32-34' ),
					array( 'L', '42-44', '36-38' ),
					array( 'XL', '46-48', '40-42' ),
					array( 'XXL', '50-52', '44-46' ),
					array( '3XL', '54-56', '48-50' ),
				),
			),
			'womens-shoes' => array(
				'name'  => __( "Women's Shoes", 'sharabindu-size-chart-for-woocommerce' ),
				'emoji' => '👠',
				'desc'  => __( 'US, UK and EU sizes with foot length.', 'sharabindu-size-chart-for-woocommerce' ),
				'fixed' => array( 'US', 'UK', 'EU' ),
				'meas'  => array( array( 'Foot Length', 'len' ) ),
				'rows'  => array(
					array( '5', '3', '35.5', '8.5' ),
					array( '6', '4', '36.5', '8.8' ),
					array( '7', '5', '37.5', '9.1' ),
					array( '8', '6', '38.5', '9.5' ),
					array( '9', '7', '39.5', '9.8' ),
					array( '10', '8', '40.5', '10.1' ),
					array( '11', '9', '41.5', '10.4' ),
				),
				'note'  => __( 'Between two sizes? We recommend choosing the larger size.', 'sharabindu-size-chart-for-woocommerce' ),
			),
		);
	}

	public static function build( $tpl ) {
		$head = $tpl['fixed'];
		foreach ( $tpl['meas'] as $m ) {
			if ( 'wt' === $m[1] ) {
				$head[] = $m[0] . ' (lb)';
				$head[] = $m[0] . ' (kg)';
			} else {
				$head[] = $m[0] . ' (in)';
				$head[] = $m[0] . ' (cm)';
			}
		}
		$rows = array( $head );
		$nf   = count( $tpl['fixed'] );
		foreach ( $tpl['rows'] as $r ) {
			$out = array_slice( $r, 0, $nf );
			foreach ( $tpl['meas'] as $i => $m ) {
				$v     = isset( $r[ $nf + $i ] ) ? $r[ $nf + $i ] : '';
				$out[] = $v;
				$out[] = SSCW_Helpers::convert_text( $v, 'wt' === $m[1] ? 'kg' : 'cm' );
			}
			$rows[] = $out;
		}
		return $rows;
	}

	public static function page() {
		if ( ! current_user_can( 'edit_apsc_charts' ) ) {
			return;
		}
		echo '<div class="wrap sscw-wrap">';
		echo '<div class="sscw-hero"><div class="sscw-hero-l"><span class="sscw-hero-ico">' . wp_kses_post( SSCW_Admin::hero_icon() ) . '</span><div><h2>' . esc_html__( 'Template Library', 'sharabindu-size-chart-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Import a ready-made size chart in one click, then assign it to products and edit anything you like.', 'sharabindu-size-chart-for-woocommerce' ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<a class="sscw-btn-hero" href="' . esc_url( SSCW_Helpers::list_url() ) . '">' . esc_html__( '← All Size Charts', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div>';
		echo '<div class="sscw-tpl-grid">';
		foreach ( self::all() as $id => $tpl ) {
			$table = self::build( $tpl );
			$keep  = array();
			foreach ( $table[0] as $i => $h ) {
				if ( ! preg_match( '/\((cm|kg)\)/i', $h ) && count( $keep ) < 4 ) {
					$keep[] = $i;
				}
			}
			echo '<div class="sscw-tpl"><div class="sscw-tpl-top"><span class="sscw-tpl-emoji">' . esc_html( $tpl['emoji'] ) . '</span><div><h3>' . esc_html( $tpl['name'] ) . '</h3><p>' . esc_html( $tpl['desc'] ) . '</p></div></div>';
			echo '<div class="sscw-tpl-prev"><table><thead><tr>';
			foreach ( $keep as $i ) {
				echo '<th>' . esc_html( $table[0][ $i ] ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( array_slice( $table, 1, 4 ) as $r ) {
				echo '<tr>';
				foreach ( $keep as $i ) {
					echo '<td>' . esc_html( $r[ $i ] ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table></div>';
			echo '<div class="sscw-tpl-foot"><span class="sscw-chip"><b>' . (int) ( count( $table ) - 1 ) . '</b>' . esc_html__( 'sizes', 'sharabindu-size-chart-for-woocommerce' ) . '</span>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="apsc_import_template"><input type="hidden" name="template" value="' . esc_attr( $id ) . '">';
			wp_nonce_field( 'apsc_tpl_' . $id );
			echo '<button type="submit" class="button button-primary">' . esc_html__( 'Import template', 'sharabindu-size-chart-for-woocommerce' ) . '</button></form></div></div>';
		}
		echo '</div>';
		echo '</div>';
	}

	/** Create a chart post from a template. Returns the new post ID or 0. */
	public static function create( $id, $status = 'draft' ) {
		$all = self::all();
		if ( ! isset( $all[ $id ] ) ) {
			return 0;
		}
		$tpl = $all[ $id ];
		$new = wp_insert_post(
			array(
				'post_type'   => SSCW_Helpers::CPT,
				'post_status' => $status,
				'post_title'  => $tpl['name'],
			)
		);
		if ( ! $new || is_wp_error( $new ) ) {
			return 0;
		}
		SSCW_Helpers::save_chart_meta(
			$new,
			array(
				'settings' => array( 'note' => isset( $tpl['note'] ) ? $tpl['note'] : '' ),
				'table'    => self::build( $tpl ),
			)
		);
		update_post_meta( $new, '_apsc_template', $id );
		return (int) $new;
	}

	public static function import() {
		$id = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
		check_admin_referer( 'apsc_tpl_' . $id );
		if ( ! current_user_can( 'edit_apsc_charts' ) || ! isset( self::all()[ $id ] ) ) {
			wp_die( esc_html__( 'Not allowed.', 'sharabindu-size-chart-for-woocommerce' ) );
		}
		$new = self::create( $id, 'draft' );
		if ( ! $new ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . SSCW_Helpers::CPT . '&page=apsc-templates' ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $new . '&action=edit' ) );
		exit;
	}
}
