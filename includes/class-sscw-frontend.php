<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCW_Frontend {
	private static $modals  = array();
	private static $printed = array();

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		$g   = SSCW_Helpers::global_settings();
		$map = array(
			'before_summary'   => array( 'woocommerce_single_product_summary', 4 ),
			'after_title'      => array( 'woocommerce_single_product_summary', 6 ),
			'after_price'      => array( 'woocommerce_single_product_summary', 11 ),
			'after_short_desc' => array( 'woocommerce_single_product_summary', 21 ),
			'before_cart'      => array( 'woocommerce_before_add_to_cart_button', 10 ),
			'after_cart'       => array( 'woocommerce_after_add_to_cart_button', 10 ),
			'after_meta'       => array( 'woocommerce_single_product_summary', 41 ),
		);
		$pos = isset( $map[ $g['label_position'] ] ) ? $map[ $g['label_position'] ] : $map['before_summary'];
		add_action( $pos[0], array( __CLASS__, 'render_links' ), $pos[1] );
		add_filter( 'render_block', array( __CLASS__, 'inject_in_block_theme' ), 10, 3 );
		add_action( 'wp_footer', array( __CLASS__, 'print_modals' ) );
		add_shortcode( 'apsc_size_chart', array( __CLASS__, 'shortcode' ) );
	}

	public static function register_assets() {
		wp_register_style( 'sscw-front', SSCW_URL . 'assets/front.css', array(), SSCW_VERSION );
		wp_register_script( 'sscw-front', SSCW_URL . 'assets/front.js', array(), SSCW_VERSION, true );
		if ( function_exists( 'is_product' ) && is_product() ) {
			self::enqueue();
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'sscw-front' );
		wp_enqueue_script( 'sscw-front' );
	}

	/* ------------------------------------------------------------- matching */

	/** Published charts assigned to a product, directly or through its categories. */
	public static function charts_for( $product ) {
		$pid = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		static $cache = array();
		if ( ! isset( $cache[ $pid ] ) ) {
			$cache[ $pid ] = apply_filters( 'apsc_matching_chart_ids', self::match( $pid ), $pid );
		}
		return $cache[ $pid ];
	}

	private static function match( $pid ) {
		$ids = get_posts(
			array(
				'post_type'        => SSCW_Helpers::CPT,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'orderby'          => 'menu_order date',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		if ( ! $ids ) {
			return array();
		}
		$cats = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'ids' ) );
		$cats = is_wp_error( $cats ) ? array() : $cats;
		foreach ( $cats as $c ) {
			$cats = array_merge( $cats, get_ancestors( $c, 'product_cat' ) );
		}
		$cats = array_map( 'intval', array_unique( $cats ) );
		$out  = array();
		foreach ( $ids as $id ) {
			if ( in_array( (int) $pid, SSCW_Helpers::meta_ids( $id, '_apsc_products' ), true )
				|| array_intersect( SSCW_Helpers::meta_ids( $id, '_apsc_cats' ), $cats ) ) {
				$out[] = (int) $id;
			}
		}
		return $out;
	}

	/* -------------------------------------------------------------- display */

	/** Button markup for a product (also used for block themes). */
	public static function links_html( $prod ) {
		if ( ! $prod instanceof WC_Product ) {
			return '';
		}
		// WooCommerce template functions read the global $product, so it is set temporarily and restored.
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		$old                = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $prod;
		ob_start();
		self::render_links();
		$html               = ob_get_clean();
		$GLOBALS['product'] = $old;
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		return $html;
	}

	public static function render_links() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$pid = $product->get_id();
		if ( isset( self::$printed[ $pid ] ) ) {
			return;
		}
		$ids = self::charts_for( $product );
		if ( ! $ids ) {
			return;
		}
		self::$printed[ $pid ] = true;
		self::enqueue();
		$g = SSCW_Helpers::global_settings();
		echo '<div class="sscw-links">';
		foreach ( $ids as $id ) {
			$s     = SSCW_Helpers::chart_settings( $id );
			$type  = 'global' === $s['link_type'] ? $g['link_type'] : $s['link_type'];
			$title = '' !== $s['link_title'] ? $s['link_title'] : $g['link_title'];
			$cls   = 'sscw-open ' . ( 'button' === $type ? 'sscw-btn' : 'sscw-lnk' ) . ' sscw-size-chart-link';
			$color = sanitize_hex_color( (string) $g['label_color'] );
			$style = $color ? ' style="color:' . esc_attr( $color ) . '"' : '';
			printf(
				'<a href="#" role="button" class="%s" data-sscw-target="sscw-modal-%d"%s><span>%s</span></a>',
				esc_attr( $cls ),
				(int) $id,
				$style, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				esc_html( $title )
			);
			self::$modals[ $id ] = $product->get_id();
		}
		echo '</div>';
	}

	public static function print_modals() {
		if ( ! self::$modals ) {
			return;
		}
		$g = SSCW_Helpers::global_settings();
		foreach ( self::$modals as $id => $mpid ) {
			$s     = SSCW_Helpers::chart_settings( $id );
			$title = '' !== $s['popup_title'] ? $s['popup_title'] : get_the_title( $id );
			$body  = self::render_chart( $id, (int) $mpid );
			if ( '' === $body ) {
				continue;
			}
			echo self::modal_html( 'sscw-modal-' . (int) $id, $title, $body, $g['popup_size'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in modal_html() and render_chart().
		}
		self::$modals = array();
	}

	private static function modal_html( $dom_id, $title, $body, $size, $open ) {
		return sprintf(
			'<div class="sscw-modal sscw-pos-center sscw-size-%s%s" id="%s" aria-hidden="%s" role="dialog" aria-label="%s"><div class="sscw-overlay" data-sscw-close></div><div class="sscw-dialog"><button type="button" class="sscw-close" data-sscw-close aria-label="%s">&times;</button><h3 class="sscw-title">%s</h3>%s</div></div>',
			esc_attr( $size ),
			$open ? ' is-open' : '',
			esc_attr( $dom_id ),
			$open ? 'false' : 'true',
			esc_attr( $title ),
			esc_attr__( 'Close', 'sharabindu-size-chart-for-woocommerce' ),
			esc_html( $title ),
			$body
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'apsc_size_chart' );
		self::enqueue();
		$pid = 0;
		if ( function_exists( 'is_product' ) && is_product() ) {
			$pid = (int) get_queried_object_id();
		} elseif ( isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product ) {
			$pid = $GLOBALS['product']->get_id();
		}
		return self::render_chart( absint( $atts['id'] ), $pid );
	}

	/** Exact storefront markup for the Preview button in the chart editor. */
	public static function render_preview( $id, $s, $rows, $title ) {
		$g     = SSCW_Helpers::global_settings();
		$body  = self::render_chart(
			$id,
			0,
			array(
				'settings' => $s,
				'rows'     => $rows,
			)
		);
		$title = '' !== $s['popup_title'] ? $s['popup_title'] : $title;
		return array(
			'mode' => 'popup',
			'html' => '<div id="sscw-pv-root">' . self::modal_html( 'sscw-modal-preview', $title, $body, $g['popup_size'], true ) . '</div>',
		);
	}

	public static function render_chart( $id, $pid = 0, $pv = null ) {
		if ( null === $pv ) {
			$post = get_post( $id );
			if ( ! $post || SSCW_Helpers::CPT !== $post->post_type || 'publish' !== $post->post_status ) {
				return '';
			}
		}
		$s    = $pv ? $pv['settings'] : SSCW_Helpers::chart_settings( $id );
		$g    = SSCW_Helpers::global_settings();
		$rows = $pv ? $pv['rows'] : SSCW_Helpers::chart_rows( $id );

		$html = SSCW_Helpers::render_table( $rows );
		if ( '' !== $s['note'] ) {
			$html .= '<p class="sscw-note">' . esc_html( $s['note'] ) . '</p>';
		}
		$html = apply_filters( 'apsc_chart_inner_html', $html, $id, $s, $rows );

		return '<div class="sscw-chart sscw-c-' . (int) $id . '" data-sscw-id="' . (int) $id . '" data-sscw-pid="' . (int) $pid . '" style="' . esc_attr( SSCW_Helpers::chart_vars( $s, $g ) ) . '">' . $html . '</div>';
	}

	/* ---------------------------------------------------------- block themes */

	/** Block themes ignore the classic single product hooks, so add the button next to the matching block. */
	public static function inject_in_block_theme( $content, $parsed, $block = null ) {
		static $map = null;
		if ( null === $map ) {
			$map = array(
				'before_summary'   => array( 'core/post-title', 'before' ),
				'after_title'      => array( 'core/post-title', 'after' ),
				'after_price'      => array( 'woocommerce/product-price', 'after' ),
				'after_short_desc' => array( 'woocommerce/product-summary', 'after' ),
				'before_cart'      => array( 'woocommerce/add-to-cart-form', 'before' ),
				'after_cart'       => array( 'woocommerce/add-to-cart-form', 'after' ),
				'after_meta'       => array( 'woocommerce/product-meta', 'after' ),
			);
		}
		if ( empty( $parsed['blockName'] ) || ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return $content;
		}
		$g = SSCW_Helpers::global_settings();
		if ( ! isset( $map[ $g['label_position'] ] ) ) {
			return $content;
		}
		list( $target, $where ) = $map[ $g['label_position'] ];
		$name                   = $parsed['blockName'];
		if ( $name !== $target && ! ( 'woocommerce/product-summary' === $target && 'core/post-excerpt' === $name ) ) {
			return $content;
		}
		$pid = ( $block && isset( $block->context['postId'] ) ) ? (int) $block->context['postId'] : (int) get_the_ID();
		if ( ! $pid || (int) get_queried_object_id() !== $pid || ( $block && ! empty( $block->context['queryId'] ) ) ) {
			return $content;
		}
		$product = wc_get_product( $pid );
		$html    = $product ? self::links_html( $product ) : '';
		if ( '' === $html ) {
			return $content;
		}
		return 'before' === $where ? $html . $content : $content . $html;
	}
}
