<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCW_Post_Type {
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		$args = array(
			'labels'          => array(
				'name'          => __( 'Size Charts', 'sharabindu-size-chart-for-woocommerce' ),
				'singular_name' => __( 'Size Chart', 'sharabindu-size-chart-for-woocommerce' ),
				'menu_name'     => __( 'Size Charts', 'sharabindu-size-chart-for-woocommerce' ),
				'add_new'       => __( 'Add New', 'sharabindu-size-chart-for-woocommerce' ),
				'add_new_item'  => __( 'Add New Size Chart', 'sharabindu-size-chart-for-woocommerce' ),
				'edit_item'     => __( 'Edit Size Chart', 'sharabindu-size-chart-for-woocommerce' ),
				'all_items'     => __( 'All Size Charts', 'sharabindu-size-chart-for-woocommerce' ),
				'not_found'     => __( 'No size charts found.', 'sharabindu-size-chart-for-woocommerce' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-editor-table',
			'menu_position'   => 56,
			'supports'        => array( 'title' ),
			'capability_type' => array( 'apsc_chart', 'apsc_charts' ),
			'capabilities'    => array( 'create_posts' => 'create_apsc_charts' ),
			'map_meta_cap'    => true,
			'rewrite'         => false,
		);
		register_post_type( SSCW_Helpers::CPT, apply_filters( 'apsc_post_type_args', $args ) );
	}
}
