<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin dashboard: overview, quick start, templates, blog, docs and support links.
 */
class SSCW_Dashboard {
	/** Change the URLs below (or use the apsc_dashboard_links filter) to match your site. */
	public static function links() {
		return apply_filters( 'apsc_dashboard_links', array(
			'site'    => 'https://sharabindu.com',
			'docs'    => 'https://sizechart.woodevkit.com/docs/introduction/',
			'quick'   => 'https://sizechart.woodevkit.com/docs/quick-start/',
			'assign'  => 'https://sizechart.woodevkit.com/docs/assigning-charts/',
			'popup'   => 'https://sizechart.woodevkit.com/docs/popup-settings/',
			'blog'    => 'https://sharabindu.com/blog/',
			'support' => 'https://sharabindu.com/contact-us/',
			'plugins' => 'https://sharabindu.com/plugins/',
			'review'  => 'https://wordpress.org/support/plugin/sharabindu-size-chart-for-woocommerce/reviews/#new-post',
		) );
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'wp_ajax_apsc_toggle_status', array( __CLASS__, 'ajax_toggle' ) );
		add_action( 'admin_enqueue_scripts', function ( $hook ) {
			if ( false !== strpos( $hook, 'apsc-dashboard' ) ) {
				wp_enqueue_style( 'sscw-admin', SSCW_URL . 'assets/admin.css', array(), SSCW_VERSION );
				wp_enqueue_style( 'sscw-admin-ui', SSCW_URL . 'assets/admin-ui.css', array( 'sscw-admin' ), SSCW_VERSION );
				wp_enqueue_script( 'apsc-dashboard', SSCW_URL . 'assets/dashboard.js', array( 'jquery' ), SSCW_VERSION, true );
				wp_localize_script( 'apsc-dashboard', 'SSCW_DASH', array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'apsc_toggle' ),
				) );
			}
		} );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . SSCW_Helpers::CPT, __( 'Size Charts Dashboard', 'sharabindu-size-chart-for-woocommerce' ), __( 'Dashboard', 'sharabindu-size-chart-for-woocommerce' ), 'edit_apsc_charts', 'apsc-dashboard', array( __CLASS__, 'page' ), 0 );
	}

	public static function ajax_toggle() {
		check_ajax_referer( 'apsc_toggle', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || SSCW_Helpers::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error();
		}
		$on = ! empty( $_POST['on'] );
		wp_update_post( array( 'ID' => $id, 'post_status' => $on ? 'publish' : 'draft' ) );
		wp_send_json_success( array( 'label' => $on ? __( 'Published', 'sharabindu-size-chart-for-woocommerce' ) : __( 'Draft', 'sharabindu-size-chart-for-woocommerce' ) ) );
	}

	private static function icon( $d ) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
	}

	public static function page() {
		if ( ! current_user_can( 'edit_apsc_charts' ) ) {
			return;
		}
		$L       = self::links();
		$new_url = admin_url( 'post-new.php?post_type=' . SSCW_Helpers::CPT );
		$tpl_url = admin_url( 'edit.php?post_type=' . SSCW_Helpers::CPT . '&page=apsc-templates' );
		$all_url = admin_url( 'edit.php?post_type=' . SSCW_Helpers::CPT );
		$counts  = wp_count_posts( SSCW_Helpers::CPT );
		$total   = (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) $counts->private;
		$recent  = get_posts( array( 'post_type' => SSCW_Helpers::CPT, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 6, 'orderby' => 'modified', 'order' => 'DESC' ) );

		$has_assign = false;
		$assigned   = 0;
		foreach ( $recent as $p ) {
			foreach ( SSCW_Admin::assigned_names( $p->ID ) as $names ) {
				if ( $names ) {
					$has_assign = true;
					$assigned++;
					break;
				}
			}
		}
		$steps = array(
			array( $total > 0, __( 'Create a chart or import a template', 'sharabindu-size-chart-for-woocommerce' ), $total > 0 ? $all_url : $tpl_url ),
			array( $has_assign, __( 'Assign it to products or categories', 'sharabindu-size-chart-for-woocommerce' ), $all_url ),
			array( (int) $counts->publish > 0, __( 'Publish the chart', 'sharabindu-size-chart-for-woocommerce' ), $all_url ),
		);

		echo '<div class="wrap sscw-wrap sscw-dash"><h1>' . esc_html__( 'Size Charts Dashboard', 'sharabindu-size-chart-for-woocommerce' ) . '</h1>';

		/* Hero */
		echo '<div class="sscw-hero sscw-hero-big"><div class="sscw-hero-l"><span class="sscw-hero-ico">' . wp_kses_post( SSCW_Admin::hero_icon() ) . '</span><div><h2>' . esc_html__( 'Show the right size. Sell with confidence.', 'sharabindu-size-chart-for-woocommerce' ) . '<span class="sscw-ver">v' . esc_html( SSCW_VERSION ) . '</span></h2><p>' . esc_html__( 'Create size charts, assign them to products or categories and show them in a popup.', 'sharabindu-size-chart-for-woocommerce' ) . '</p><div class="sscw-hero-btns sscw-hero-cta"><a class="sscw-btn-hero" href="' . esc_url( $new_url ) . '"><b>+</b> ' . esc_html__( 'Create Size Chart', 'sharabindu-size-chart-for-woocommerce' ) . '</a><a class="sscw-btn-ghost" href="' . esc_url( $tpl_url ) . '">' . esc_html__( 'Browse Templates', 'sharabindu-size-chart-for-woocommerce' ) . '</a><a class="sscw-btn-ghost" href="' . esc_url( $L['docs'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation ↗', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div></div></div>';
		echo '<div class="sscw-hero-mock" aria-hidden="true"><div class="m-bar"><i></i><i></i><i></i></div><div class="m-row m-h"><b>Size</b><b>Chest</b><b>Waist</b></div><div class="m-row"><span>S</span><span>34-36</span><span>28-30</span></div><div class="m-row hit"><span>M</span><span>38-40</span><span>32-34</span></div><div class="m-row"><span>L</span><span>42-44</span><span>36-38</span></div><div class="m-tag">&#10024; Recommended: M</div></div></div>';

		/* KPIs */
		echo '<div class="sscw-kpis">';
		$kp = array(
			array( 'k1', '▦', __( 'Total size charts', 'sharabindu-size-chart-for-woocommerce' ), number_format_i18n( $total ), sprintf( /* translators: %d: published */ __( '%d published', 'sharabindu-size-chart-for-woocommerce' ), (int) $counts->publish ) ),
			array( 'k2', '◧', __( 'Drafts', 'sharabindu-size-chart-for-woocommerce' ), number_format_i18n( (int) $counts->draft ), __( 'not published yet', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( 'k3', '⚑', __( 'Assigned charts', 'sharabindu-size-chart-for-woocommerce' ), number_format_i18n( $assigned ), __( 'to products or categories', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( 'k4', '✓', __( 'Published', 'sharabindu-size-chart-for-woocommerce' ), number_format_i18n( (int) $counts->publish ), __( 'live on your store', 'sharabindu-size-chart-for-woocommerce' ) ),
		);
		foreach ( $kp as $k ) {
			echo '<div class="sscw-kpi ' . esc_attr( $k[0] ) . '"><i>' . esc_html( $k[1] ) . '</i><div><span>' . esc_html( $k[2] ) . '</span><strong>' . esc_html( $k[3] ) . '</strong><small>' . esc_html( $k[4] ) . '</small></div></div>';
		}
		echo '</div>';

		/* Charts + quick start */
		echo '<div class="sscw-g2"><div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'Your size charts', 'sharabindu-size-chart-for-woocommerce' ) . '</h3><a class="sscw-link" href="' . esc_url( $new_url ) . '">+ ' . esc_html__( 'Add New', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div>';
		if ( $recent ) {
			echo '<table class="sscw-tbl sscw-dtbl"><thead><tr><th>' . esc_html__( 'Chart', 'sharabindu-size-chart-for-woocommerce' ) . '</th><th>' . esc_html__( 'Display', 'sharabindu-size-chart-for-woocommerce' ) . '</th><th>' . esc_html__( 'Assigned', 'sharabindu-size-chart-for-woocommerce' ) . '</th><th>' . esc_html__( 'Status', 'sharabindu-size-chart-for-woocommerce' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $recent as $p ) {
				$n     = 0;
				foreach ( SSCW_Admin::assigned_names( $p->ID ) as $names ) {
					$n += count( $names );
				}
				$title = '' !== $p->post_title ? $p->post_title : __( '(no title)', 'sharabindu-size-chart-for-woocommerce' );
				$can   = current_user_can( 'edit_post', $p->ID );
				$dup   = wp_nonce_url( admin_url( 'admin-post.php?action=apsc_duplicate&post=' . $p->ID ), 'apsc_duplicate_' . $p->ID );
				echo '<tr><td class="t"><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( $title ) . '</a></td>';
				echo '<td><span class="sscw-badge is-popup">' . esc_html__( 'Popup', 'sharabindu-size-chart-for-woocommerce' ) . '</span></td>';
				echo '<td>' . ( $n ? '<span class="sscw-chip"><b>' . (int) $n . '</b>' . esc_html__( 'items', 'sharabindu-size-chart-for-woocommerce' ) . '</span>' : '<span class="sscw-none">' . esc_html__( 'None', 'sharabindu-size-chart-for-woocommerce' ) . '</span>' ) . '</td>';
				echo '<td><label class="sscw-switch"><input type="checkbox" data-id="' . (int) $p->ID . '"' . checked( 'publish', $p->post_status, false ) . disabled( $can, false, false ) . '><span></span></label></td>';
				echo '<td class="act"><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html__( 'Edit', 'sharabindu-size-chart-for-woocommerce' ) . '</a><a href="' . esc_url( $dup ) . '">' . esc_html__( 'Duplicate', 'sharabindu-size-chart-for-woocommerce' ) . '</a></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody></table><p class="sscw-center"><a class="button button-primary" href="' . esc_url( $all_url ) . '">' . esc_html__( 'View all size charts', 'sharabindu-size-chart-for-woocommerce' ) . '</a></p>';
		} else {
			echo '<div class="sscw-empty-big"><p>' . esc_html__( 'No size charts yet. Start from a ready-made template or build your own.', 'sharabindu-size-chart-for-woocommerce' ) . '</p><a class="button button-primary" href="' . esc_url( $tpl_url ) . '">' . esc_html__( 'Browse Templates', 'sharabindu-size-chart-for-woocommerce' ) . '</a> <a class="button button-secondary" href="' . esc_url( $new_url ) . '">' . esc_html__( 'Create from scratch', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div>';
		}
		echo '</div>';

		echo '<div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'Quick start', 'sharabindu-size-chart-for-woocommerce' ) . '</h3></div><ol class="sscw-quick">';
		foreach ( $steps as $st ) {
			echo '<li class="' . ( $st[0] ? 'is-done' : '' ) . '"><i>' . ( $st[0] ? '✓' : '' ) . '</i><a href="' . esc_url( $st[2] ) . '">' . esc_html( $st[1] ) . '</a></li>';
		}
		echo '</ol></div></div>';

		/* Templates */
		echo '<div class="sscw-g2">';
		echo '<div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'Template library', 'sharabindu-size-chart-for-woocommerce' ) . '</h3><a class="sscw-link" href="' . esc_url( $tpl_url ) . '">' . esc_html__( 'See all →', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div><p class="sscw-sub">' . esc_html( sprintf( /* translators: %d: number of templates */ __( '%d templates. Import in one click and edit.', 'sharabindu-size-chart-for-woocommerce' ), count( SSCW_Templates::all() ) ) ) . '</p><div class="sscw-tplmini">';
		foreach ( array_slice( SSCW_Templates::all(), 0, 6, true ) as $tpl ) {
			echo '<a href="' . esc_url( $tpl_url ) . '"><span>' . esc_html( $tpl['emoji'] ) . '</span>' . esc_html( $tpl['name'] ) . '</a>';
		}
		echo '</div></div></div>';

		/* Feature highlights */
		$feat = array(
			array( '◧', __( 'Popup and shortcode', 'sharabindu-size-chart-for-woocommerce' ), __( 'Show the chart exactly where it fits your theme.', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '▦', __( 'Template library', 'sharabindu-size-chart-for-woocommerce' ), __( 'Ready-made charts you can import and edit.', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '🎨', __( 'Table colors', 'sharabindu-size-chart-for-woocommerce' ), __( 'Match the table and button to your brand.', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '⚑', __( 'Smart assignment', 'sharabindu-size-chart-for-woocommerce' ), __( 'Assign charts to products or whole categories.', 'sharabindu-size-chart-for-woocommerce' ) ),
		);
		echo '<div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'Everything in your toolbox', 'sharabindu-size-chart-for-woocommerce' ) . '</h3></div><div class="sscw-feat">';
		foreach ( $feat as $f ) {
			echo '<div><i>' . esc_html( $f[0] ) . '</i><h4>' . esc_html( $f[1] ) . '</h4><p>' . esc_html( $f[2] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		echo '</div></div>';

		/* Blog + resources */
		echo '<div class="sscw-g2"><div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'From our blog', 'sharabindu-size-chart-for-woocommerce' ) . '</h3></div>';
		echo '<p class="sscw-sub">' . esc_html__( 'Tips on size charts, fewer returns and higher conversions.', 'sharabindu-size-chart-for-woocommerce' ) . '</p><a class="button button-secondary" href="' . esc_url( $L['blog'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Visit the blog', 'sharabindu-size-chart-for-woocommerce' ) . '</a>';
		echo '</div>';
		echo '<div class="sscw-panel"><div class="sscw-panel-h"><h3>' . esc_html__( 'Helpful resources', 'sharabindu-size-chart-for-woocommerce' ) . '</h3></div><ul class="sscw-res">';
		foreach ( array(
			array( __( 'Getting started with size charts', 'sharabindu-size-chart-for-woocommerce' ), $L['quick'] ),
			array( __( 'Assign a chart to products and categories', 'sharabindu-size-chart-for-woocommerce' ), $L['assign'] ),
			array( __( 'Customize the popup button and style', 'sharabindu-size-chart-for-woocommerce' ), $L['popup'] ),
			array( __( 'Our other WooCommerce plugins', 'sharabindu-size-chart-for-woocommerce' ), $L['plugins'] ),
		) as $r ) {
			echo '<li><a href="' . esc_url( $r[1] ) . '" target="_blank" rel="noopener">' . esc_html( $r[0] ) . '</a></li>';
		}
		echo '</ul></div></div>';

		/* Help cards */
		$help = array(
			array( '♥', __( 'Love the plugin?', 'sharabindu-size-chart-for-woocommerce' ), __( 'A quick review helps us keep building features for you.', 'sharabindu-size-chart-for-woocommerce' ), __( 'Leave a review', 'sharabindu-size-chart-for-woocommerce' ), $L['review'] ),
			array( '📖', __( 'Knowledge base', 'sharabindu-size-chart-for-woocommerce' ), __( 'Step-by-step guides for every feature.', 'sharabindu-size-chart-for-woocommerce' ), __( 'Documentation', 'sharabindu-size-chart-for-woocommerce' ), $L['docs'] ),
			array( '✉', __( 'Need help?', 'sharabindu-size-chart-for-woocommerce' ), __( 'Our support team is happy to help you out.', 'sharabindu-size-chart-for-woocommerce' ), __( 'Contact support', 'sharabindu-size-chart-for-woocommerce' ), $L['support'] ),
			array( '💡', __( 'Request a feature', 'sharabindu-size-chart-for-woocommerce' ), __( 'Tell us what would make your size charts better.', 'sharabindu-size-chart-for-woocommerce' ), __( 'Share your idea', 'sharabindu-size-chart-for-woocommerce' ), $L['support'] ),
		);
		echo '<div class="sscw-help">';
		foreach ( $help as $h ) {
			echo '<div class="sscw-hc"><i>' . esc_html( $h[0] ) . '</i><h4>' . esc_html( $h[1] ) . '</h4><p>' . esc_html( $h[2] ) . '</p><a href="' . esc_url( $h[4] ) . '" target="_blank" rel="noopener">' . esc_html( $h[3] ) . ' ↗</a></div>';
		}
		echo '</div></div>';
	}
}
