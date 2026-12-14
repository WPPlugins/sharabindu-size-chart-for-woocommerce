<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCW_Admin {
	private static $tab = '';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . SSCW_Helpers::CPT, array( __CLASS__, 'save' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_filter( 'manage_' . SSCW_Helpers::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . SSCW_Helpers::CPT . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_apsc_duplicate', array( __CLASS__, 'duplicate' ) );
		add_action( 'admin_notices', array( __CLASS__, 'list_hero' ) );
		add_action( 'wp_ajax_apsc_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'edit_form_top', array( __CLASS__, 'edit_hero' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter(
			'enter_title_here',
			function ( $t, $post ) {
				return SSCW_Helpers::CPT === $post->post_type ? __( 'Chart name, e.g. Men\'s T-Shirt Size Chart', 'sharabindu-size-chart-for-woocommerce' ) : $t;
			},
			10,
			2
		);
	}

	/* ------------------------------------------------------------- screens */

	public static function is_chart_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && SSCW_Helpers::CPT === $screen->post_type;
	}

	public static function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( SSCW_Helpers::CPT === $screen->post_type || false !== strpos( (string) $screen->id, 'apsc' ) ) ) {
			$classes .= ' sscw-screen';
		}
		if ( $screen && 'post' === $screen->base && SSCW_Helpers::CPT === $screen->post_type ) {
			$classes .= ' sscw-edit-screen';
		}
		return $classes;
	}

	public static function hero_icon() {
		return '<img src="' . esc_url( SSCW_URL . 'assets/img/lognewo.png' ) . '" alt="">';
	}

	public static function assets() {
		if ( ! self::is_chart_screen() ) {
			return;
		}
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'sscw-admin', SSCW_URL . 'assets/admin.css', array(), SSCW_VERSION );
		wp_enqueue_style( 'sscw-admin-ui', SSCW_URL . 'assets/admin-ui.css', array( 'sscw-admin' ), SSCW_VERSION );
		wp_enqueue_script( 'sscw-admin', SSCW_URL . 'assets/admin.js', array( 'jquery' ), SSCW_VERSION, true );
		global $post;
		wp_localize_script(
			'sscw-admin',
			'SSCW_ADMIN',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'apsc_preview' ),
				'post'  => $post ? (int) $post->ID : 0,
				'busy'  => __( 'Loading preview…', 'sharabindu-size-chart-for-woocommerce' ),
				'fail'  => __( 'Preview could not be loaded.', 'sharabindu-size-chart-for-woocommerce' ),
			)
		);
		// The preview uses the exact storefront markup, so it needs the storefront assets.
		wp_enqueue_style( 'sscw-front-admin', SSCW_URL . 'assets/front.css', array(), SSCW_VERSION );
		wp_enqueue_script( 'sscw-front-admin', SSCW_URL . 'assets/front.js', array(), SSCW_VERSION, true );
	}

	/* ----------------------------------------------------------- meta boxes */

	public static function meta_boxes() {
		add_meta_box( 'apsc_shortcode', __( 'Shortcode', 'sharabindu-size-chart-for-woocommerce' ), array( __CLASS__, 'box_shortcode' ), SSCW_Helpers::CPT, 'side', 'high' );
		add_meta_box( 'apsc_assign', __( 'Assign Size Chart', 'sharabindu-size-chart-for-woocommerce' ), array( __CLASS__, 'box_assign' ), SSCW_Helpers::CPT, 'side', 'default' );
		add_meta_box( 'apsc_settings', __( 'Size Chart Settings', 'sharabindu-size-chart-for-woocommerce' ), array( __CLASS__, 'box_settings' ), SSCW_Helpers::CPT, 'normal', 'high' );
	}

	public static function box_shortcode( $post ) {
		echo '<p>' . esc_html__( 'Use this shortcode to place the size chart anywhere.', 'sharabindu-size-chart-for-woocommerce' ) . '</p>';
		printf( '<input type="text" class="widefat" readonly onclick="this.select()" value="%s">', esc_attr( '[apsc_size_chart id="' . $post->ID . '"]' ) );
		if ( 'auto-draft' !== $post->post_status ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=apsc_duplicate&post=' . $post->ID ), 'apsc_duplicate_' . $post->ID );
			printf( '<p><a class="button" href="%s">%s</a></p>', esc_url( $url ), esc_html__( 'Duplicate Chart', 'sharabindu-size-chart-for-woocommerce' ) );
		}
	}

	public static function box_assign( $post ) {
		$id    = $post->ID;
		$cats  = SSCW_Helpers::meta_ids( $id, '_apsc_cats' );
		$prods = SSCW_Helpers::meta_ids( $id, '_apsc_products' );

		echo '<p><strong>' . esc_html__( 'Categories', 'sharabindu-size-chart-for-woocommerce' ) . '</strong><br>';
		echo '<select class="wc-enhanced-select" multiple name="apsc_cats[]" style="width:100%" data-placeholder="' . esc_attr__( 'Select a category', 'sharabindu-size-chart-for-woocommerce' ) . '">';
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				printf( '<option value="%d"%s>%s</option>', (int) $t->term_id, selected( in_array( (int) $t->term_id, $cats, true ), true, false ), esc_html( $t->name ) );
			}
		}
		echo '</select></p>';

		echo '<p><strong>' . esc_html__( 'Products', 'sharabindu-size-chart-for-woocommerce' ) . '</strong><br>';
		echo '<select class="wc-product-search" multiple name="apsc_products[]" style="width:100%" data-placeholder="' . esc_attr__( 'Search for a product…', 'sharabindu-size-chart-for-woocommerce' ) . '" data-action="woocommerce_json_search_products">';
		foreach ( $prods as $pid ) {
			$p = wc_get_product( $pid );
			if ( $p ) {
				printf( '<option value="%d" selected>%s</option>', (int) $pid, esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) );
			}
		}
		echo '</select></p>';

		do_action( 'apsc_assign_box_after', $post );
	}

	private static function select( $name, $options, $current ) {
		$h = '<select name="apsc_settings[' . esc_attr( $name ) . ']">';
		foreach ( $options as $v => $l ) {
			$h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $current, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	private static function sec( $title, $emoji, $key ) {
		self::$tab = $key;
		echo '<tr class="sscw-sec" data-sscw-tab="' . esc_attr( $key ) . '"><td colspan="2"><span class="sscw-sec-i">' . esc_html( $emoji ) . '</span><span class="sscw-sec-t">' . esc_html( $title ) . '</span></td></tr>';
	}

	/** Settings row. $html must already be escaped by the caller. */
	private static function row( $label, $desc, $html, $cls = '' ) {
		echo '<tr' . ( $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . ( self::$tab ? ' data-sscw-tab="' . esc_attr( self::$tab ) . '"' : '' ) . '><th><label>' . esc_html( $label ) . '</label>';
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	public static function box_settings( $post ) {
		wp_nonce_field( 'apsc_save', 'apsc_nonce' );
		$s    = SSCW_Helpers::chart_settings( $post->ID );
		$rows = SSCW_Helpers::chart_rows( $post->ID );

		echo '<table class="form-table sscw-form"><tbody>';

		self::sec( __( 'Chart Table', 'sharabindu-size-chart-for-woocommerce' ), '▦', 'table' );
		ob_start();
		?>
		<div class="sscw-editor">
			<p class="description"><?php esc_html_e( 'The first row is the table header. Use + and − to add or remove a row or column at that position.', 'sharabindu-size-chart-for-woocommerce' ); ?></p>
			<div class="sscw-batch">
				<span><?php esc_html_e( 'Rows', 'sharabindu-size-chart-for-woocommerce' ); ?></span>
				<input type="number" min="1" value="1" id="sscw-row-count" class="small-text">
				<button type="button" class="button sscw-batch-btn" data-t="row" data-op="add"><?php esc_html_e( 'Add', 'sharabindu-size-chart-for-woocommerce' ); ?></button>
				<button type="button" class="button sscw-batch-btn" data-t="row" data-op="del"><?php esc_html_e( 'Delete', 'sharabindu-size-chart-for-woocommerce' ); ?></button>
				<span><?php esc_html_e( 'Columns', 'sharabindu-size-chart-for-woocommerce' ); ?></span>
				<input type="number" min="1" value="1" id="sscw-col-count" class="small-text">
				<button type="button" class="button sscw-batch-btn" data-t="col" data-op="add"><?php esc_html_e( 'Add', 'sharabindu-size-chart-for-woocommerce' ); ?></button>
				<button type="button" class="button sscw-batch-btn" data-t="col" data-op="del"><?php esc_html_e( 'Delete', 'sharabindu-size-chart-for-woocommerce' ); ?></button>
			</div>
			<div class="sscw-grid-wrap" id="sscw-grid"></div>
			<input type="hidden" name="apsc_table" id="apsc_table_json" value="<?php echo esc_attr( wp_json_encode( $rows ) ); ?>">
			<p class="sscw-actions">
				<button type="button" class="button" id="sscw-preview-btn"><?php esc_html_e( 'Preview', 'sharabindu-size-chart-for-woocommerce' ); ?></button>
			</p>
		</div>
		<?php
		self::row( __( 'Chart Table', 'sharabindu-size-chart-for-woocommerce' ), __( 'Tip: first column = size name, then one column per measurement, e.g. "Chest (in)", "Chest (cm)".', 'sharabindu-size-chart-for-woocommerce' ), ob_get_clean(), 'sscw-full' );

		self::row(
			__( 'Popup Note', 'sharabindu-size-chart-for-woocommerce' ),
			__( 'One line shown under the table, e.g. "All sizes are in inches".', 'sharabindu-size-chart-for-woocommerce' ),
			'<input type="text" class="widefat" name="apsc_settings[note]" value="' . esc_attr( $s['note'] ) . '">'
		);

		self::sec( __( 'Display & Popup', 'sharabindu-size-chart-for-woocommerce' ), '◧', 'display' );
		self::row(
			__( 'Size Chart Popup Title', 'sharabindu-size-chart-for-woocommerce' ),
			__( 'If empty, the chart name is used.', 'sharabindu-size-chart-for-woocommerce' ),
			'<input type="text" class="widefat" name="apsc_settings[popup_title]" value="' . esc_attr( $s['popup_title'] ) . '">'
		);
		self::row(
			__( 'Size Chart Link Title', 'sharabindu-size-chart-for-woocommerce' ),
			__( 'Empty = global setting.', 'sharabindu-size-chart-for-woocommerce' ),
			'<input type="text" class="widefat" name="apsc_settings[link_title]" value="' . esc_attr( $s['link_title'] ) . '">'
		);
		self::row(
			__( 'Size Chart Link Type', 'sharabindu-size-chart-for-woocommerce' ),
			'',
			self::select(
				'link_type',
				array(
					'global' => __( 'Global Setting', 'sharabindu-size-chart-for-woocommerce' ),
					'button' => __( 'Button', 'sharabindu-size-chart-for-woocommerce' ),
					'link'   => __( 'Link', 'sharabindu-size-chart-for-woocommerce' ),
				),
				$s['link_type']
			)
		);

		self::sec( __( 'Table Appearance', 'sharabindu-size-chart-for-woocommerce' ), '🎨', 'style' );
		$fs = '<div class="sscw-fontsize">';
		foreach ( array( 'S', 'M', 'L', 'XL', 'XXL' ) as $f ) {
			$fs .= '<label><input type="radio" name="apsc_settings[font_size]" value="' . esc_attr( $f ) . '"' . checked( $s['font_size'], $f, false ) . '><span>' . esc_html( $f ) . '</span></label>';
		}
		$fs .= '</div>';
		self::row( __( 'Chart Table Font Size', 'sharabindu-size-chart-for-woocommerce' ), '', $fs );
		do_action( 'apsc_settings_box_after', $post, $s );

		echo '</tbody></table>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['apsc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apsc_nonce'] ) ), 'apsc_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		SSCW_Helpers::save_chart_meta(
			$post_id,
			array(
				'settings' => SSCW_Helpers::posted_settings(),
				'table'    => SSCW_Helpers::posted_table(),
				'cats'     => SSCW_Helpers::posted_ids( 'apsc_cats' ),
				'products' => SSCW_Helpers::posted_ids( 'apsc_products' ),
			)
		);
		do_action( 'apsc_chart_saved', $post_id );
	}

	public static function ajax_preview() {
		check_ajax_referer( 'apsc_preview' );
		if ( ! current_user_can( 'edit_apsc_charts' ) ) {
			wp_send_json_error();
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$id    = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		wp_send_json_success(
			SSCW_Frontend::render_preview(
				$id,
				SSCW_Helpers::sanitize_settings( SSCW_Helpers::posted_settings() ),
				SSCW_Helpers::sanitize_rows( SSCW_Helpers::posted_table() ),
				'' !== $title ? $title : __( 'Size Chart', 'sharabindu-size-chart-for-woocommerce' )
			)
		);
	}

	/* ------------------------------------------------------- hero and notices */

	public static function list_hero() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . SSCW_Helpers::CPT !== $screen->id ) {
			return;
		}
		$counts   = wp_count_posts( SSCW_Helpers::CPT );
		$total    = (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) $counts->private + (int) $counts->future;
		$ids      = get_posts(
			array(
				'post_type'      => SSCW_Helpers::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
			)
		);
		$assigned = 0;
		foreach ( $ids as $id ) {
			if ( SSCW_Helpers::meta_ids( $id, '_apsc_products' ) || SSCW_Helpers::meta_ids( $id, '_apsc_cats' ) ) {
				$assigned++;
			}
		}

		echo '<div class="sscw-hero"><div class="sscw-hero-l"><span class="sscw-hero-ico">' . wp_kses_post( self::hero_icon() ) . '</span><div><span class="sscw-ver">v' . esc_html( SSCW_VERSION ) . '</span></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
		echo '<div class="sscw-hero-btns"><a class="sscw-btn-ghost" href="' . esc_url( admin_url( 'edit.php?post_type=' . SSCW_Helpers::CPT . '&page=apsc-templates' ) ) . '">' . esc_html__( 'Template Library', 'sharabindu-size-chart-for-woocommerce' ) . '</a>';
		echo '<a class="sscw-btn-hero" href="' . esc_url( admin_url( 'post-new.php?post_type=' . SSCW_Helpers::CPT ) ) . '"><b>+</b> ' . esc_html__( 'Add New Size Chart', 'sharabindu-size-chart-for-woocommerce' ) . '</a>';
		echo '</div><p>' . esc_html__( 'Create, assign and manage the size guides shown on your product pages.', 'sharabindu-size-chart-for-woocommerce' ) . '</p></div>';

		$stats = array(
			array( '▦', $total, __( 'Total charts', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '✓', (int) $counts->publish, __( 'Published', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '⚑', $assigned, __( 'Assigned charts', 'sharabindu-size-chart-for-woocommerce' ) ),
			array( '◧', (int) $counts->draft, __( 'Drafts', 'sharabindu-size-chart-for-woocommerce' ) ),
		);
		echo '<div class="sscw-stats">';
		foreach ( $stats as $st ) {
			echo '<div class="sscw-stat"><i>' . esc_html( $st[0] ) . '</i><div><strong>' . esc_html( $st[1] ) . '</strong><span>' . esc_html( $st[2] ) . '</span></div></div>';
		}
		echo '</div>';
	}

	public static function edit_hero( $post ) {
		if ( SSCW_Helpers::CPT !== $post->post_type ) {
			return;
		}
		$new    = 'auto-draft' === $post->post_status;
		$obj    = get_post_status_object( $post->post_status );
		$status = $new ? __( 'New', 'sharabindu-size-chart-for-woocommerce' ) : ( $obj ? $obj->label : $post->post_status );
		$cls    = ( 'publish' === $post->post_status ) ? 'is-live' : 'is-draft';
		echo '<div class="sscw-hero sscw-hero-edit"><div class="sscw-hero-l"><span class="sscw-hero-ico">' . wp_kses_post( self::hero_icon() ) . '</span><div><h2>' . ( $new ? esc_html__( 'New Size Chart', 'sharabindu-size-chart-for-woocommerce' ) : esc_html__( 'Edit Size Chart', 'sharabindu-size-chart-for-woocommerce' ) ) . '<span class="sscw-state ' . esc_attr( $cls ) . '">' . esc_html( $status ) . '</span></h2><p>' . esc_html__( 'Build the table, set the popup text and assign it to products.', 'sharabindu-size-chart-for-woocommerce' ) . '</p></div></div><div class="sscw-hero-btns">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<a class="sscw-btn-ghost" href="' . esc_url( admin_url( 'edit.php?post_type=' . SSCW_Helpers::CPT . '&page=apsc-templates' ) ) . '">' . esc_html__( 'Templates', 'sharabindu-size-chart-for-woocommerce' ) . '</a>';
		echo '<a class="sscw-btn-hero" href="' . esc_url( SSCW_Helpers::list_url() ) . '">' . esc_html__( '← All Size Charts', 'sharabindu-size-chart-for-woocommerce' ) . '</a></div></div>';
	}

	/* ------------------------------------------------------------ list table */

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['apsc_shortcode'] = __( 'Shortcode', 'sharabindu-size-chart-for-woocommerce' );
				$new['apsc_assigned']  = __( 'Assigned To', 'sharabindu-size-chart-for-woocommerce' );
			}
		}
		return $new;
	}

	public static function column_content( $col, $id ) {
		if ( 'apsc_shortcode' === $col ) {
			$sc = '[apsc_size_chart id="' . (int) $id . '"]';
			echo '<button type="button" class="sscw-code" data-sscw-copy="' . esc_attr( $sc ) . '" title="' . esc_attr__( 'Click to copy', 'sharabindu-size-chart-for-woocommerce' ) . '">' . esc_html( $sc ) . '</button>';
		} elseif ( 'apsc_assigned' === $col ) {
			echo self::assigned_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		}
	}

	/** Names of everything a chart is assigned to, grouped by type. */
	public static function assigned_names( $id ) {
		$out = array(
			'product' => array(),
			'cat'     => array(),
		);
		foreach ( SSCW_Helpers::meta_ids( $id, '_apsc_products' ) as $pid ) {
			$t                = get_the_title( $pid );
			$out['product'][] = '' !== $t ? $t : '#' . $pid;
		}
		foreach ( SSCW_Helpers::meta_ids( $id, '_apsc_cats' ) as $tid ) {
			$t = get_term( $tid, 'product_cat' );
			if ( $t && ! is_wp_error( $t ) ) {
				$out['cat'][] = $t->name;
			}
		}
		return $out;
	}

	private static function assigned_html( $id ) {
		$labels = array(
			'product' => __( 'Product', 'sharabindu-size-chart-for-woocommerce' ),
			'cat'     => __( 'Category', 'sharabindu-size-chart-for-woocommerce' ),
		);
		$html   = '';
		foreach ( self::assigned_names( $id ) as $type => $names ) {
			if ( ! $names ) {
				continue;
			}
			$html .= '<div class="sscw-asg sscw-asg-' . esc_attr( $type ) . '"><em>' . esc_html( $labels[ $type ] ) . '</em><div class="sscw-chips">';
			foreach ( array_slice( $names, 0, 3 ) as $n ) {
				$html .= '<span class="sscw-chip">' . esc_html( $n ) . '</span>';
			}
			if ( count( $names ) > 3 ) {
				$html .= '<span class="sscw-chip sscw-more" title="' . esc_attr( implode( ', ', array_slice( $names, 3 ) ) ) . '">+' . ( count( $names ) - 3 ) . '</span>';
			}
			$html .= '</div></div>';
		}
		return $html ? $html : '<span class="sscw-none">' . esc_html__( 'Not assigned', 'sharabindu-size-chart-for-woocommerce' ) . '</span>';
	}

	public static function row_actions( $actions, $post ) {
		if ( SSCW_Helpers::CPT === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			$url                 = wp_nonce_url( admin_url( 'admin-post.php?action=apsc_duplicate&post=' . $post->ID ), 'apsc_duplicate_' . $post->ID );
			$actions['apsc_dup'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'sharabindu-size-chart-for-woocommerce' ) . '</a>';
		}
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'apsc_duplicate_' . $id );
		$src = get_post( $id );
		if ( ! $src || SSCW_Helpers::CPT !== $src->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'sharabindu-size-chart-for-woocommerce' ) );
		}
		$new = wp_insert_post(
			array(
				'post_type'   => SSCW_Helpers::CPT,
				'post_status' => 'draft',
				/* translators: %s: chart name */
				'post_title'  => sprintf( __( '%s (Copy)', 'sharabindu-size-chart-for-woocommerce' ), $src->post_title ),
			)
		);
		if ( $new && ! is_wp_error( $new ) ) {
			foreach ( array( '_apsc_settings', '_apsc_table', '_apsc_cats', '_apsc_tags', '_apsc_attrs', '_apsc_products' ) as $key ) {
				$v = get_post_meta( $id, $key, true );
				if ( '' !== $v ) {
					update_post_meta( $new, $key, wp_slash( $v ) );
				}
			}
			wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new ) );
			exit;
		}
		wp_safe_redirect( SSCW_Helpers::list_url() );
		exit;
	}
}
