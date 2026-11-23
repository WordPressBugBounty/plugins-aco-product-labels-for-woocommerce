<?php
/*
 * Plugin Name: Acowebs Product Labels For Woocommerce
 * Version: 1.5.18
 * Description: Product Labels For Woocommerce
 * Author: Acowebs
 * Author URI: http://acowebs.com
 * Requires at least: 4.9
 * Tested up to: 7.1
 * Text Domain: aco-product-labels-for-woocommerce
 * WC requires at least: 4.9
 * WC tested up to: 11.3
 * Requires Plugins: woocommerce
 */

define('ACOPLW_POST_TYPE', 'acoplw_badges');
define('ACOPLW_PRODUCT_LIST', 'acoplw_prod_list');
define('ACOPLW_DP_PRODUCT_LIST', 'awdp_pt_products'); // Dynamic Pricing Product List
define('ACOPLW_PRODUCTS', 'product'); // WC Products
define('ACOPLW_TOKEN', 'acoplw');
define('ACOPLW_VERSION', '1.5.18');
define('ACOPLW_FILE', __FILE__);
define('ACOPLW_URL', plugin_dir_url(__FILE__));
define('ACOPLW_PLUGIN_NAME', 'Product Labels For Woocommerce');
define('ACOPLW_PRODUCTS_TRANSIENT_KEY', 'acoplw_list_key');
define('ACOPLW_PRODUCTS_LANG_TRANSIENT_KEY', 'acoplw_list_lang_key');
define('ACOPLW_PRODUCTS_SCHEDULE_TRANSIENT_KEY', 'acoplw_onsale_key');
define('ACOPLW_STORE_URL', 'https://api.acowebs.com');

define('ACOPLW_Wordpress_Version', get_bloginfo('version'));

// ===== Paste into the MAIN plugin file, right after the plugin's own define() lines. =====
// Acowebs Feedback API (deactivation feedback + newsletter opt-in).
define('ACOPLW_FEEDBACK_PLUGIN', 'Product Labels For Woocommerce'); // Canonical name, same in Free and PRO.
define('ACOPLW_EDITION', 'free');
define('ACOPLW_SLUG', 'aco-product-labels-for-woocommerce'); // WordPress.org slug (the plugin's row data-slug on plugins.php).

// The shared Acowebs classes need PHP 7.1+; on older PHP nothing is sent or shown.
if (version_compare(PHP_VERSION, '7.1', '>=')) {
    require_once plugin_dir_path(__FILE__) . 'includes/class-acowebs-feedback-client.php';
    require_once plugin_dir_path(__FILE__) . 'includes/class-acowebs-feedback-optin.php';

    // Newsletter notice: WP Dashboard only (no plugin pages listed).
    Acowebs_Feedback_Optin::register(array(
        'plugin'     => ACOPLW_FEEDBACK_PLUGIN,
        'edition'    => ACOPLW_EDITION,
        'list'       => 'product labels for woocommerce', // Acowebs panel list for this plugin's subscribers.
        'slug'       => ACOPLW_SLUG,
        'page_slugs' => array(),
        'prefix'     => 'acoplw',
        'kit_dir'    => plugin_dir_path(__FILE__) . 'assets/acowebs-ui-kit/',
        'kit_url'    => plugin_dir_url(__FILE__) . 'assets/acowebs-ui-kit/',
    ));

    // Tag this plugin's newsletter signups as "free" (sent as a meta field with the subscription).
    add_filter('acowebs_feedback_optin_meta', function ($meta, $plugin) {
        if (is_array($plugin) && isset($plugin['slug']) && ACOPLW_SLUG === $plugin['slug']) {
            $meta['tag'] = ACOPLW_EDITION;
        }
        return $meta;
    }, 10, 2);

    // Align the newsletter card with the other admin notices (same width and spacing). Outer box only:
    // the wrapper and the kit card each add a 20px right margin, so the card ended short of the others.
    add_action('admin_enqueue_scripts', function () {
        if (wp_style_is('acowebs-feedback-ui', 'enqueued')) {
            wp_add_inline_style(
                'acowebs-feedback-ui',
                '.notice.acowebs-optin-notice{margin:5px 0 15px !important}' .
                '.acowebs-optin-notice > .acofb.acofb-notice{margin:0}'
            );
        }
    }, 20);
}


if ( !function_exists('acoplw_init') ) {

    function acoplw_init()
    {
        $plugin_rel_path = basename(dirname(__FILE__)) . '/languages'; /* Relative to WP_PLUGIN_DIR */
        load_plugin_textdomain('aco-product-labels-for-woocommerce', false, $plugin_rel_path);
    }

}

if ( !function_exists('acoplw_autoloader') ) {

    function acoplw_autoloader($class_name)
    {
        if ( 0 === strpos($class_name, 'ACOPLW') ) {
            $classes_dir = realpath(plugin_dir_path(__FILE__)) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR;
            $class_file = 'class-' . str_replace('_', '-', strtolower($class_name)) . '.php';
            require_once $classes_dir . $class_file;
        }
    }

}

if ( !function_exists('ACOPLW') ) {

    function ACOPLW()
    {
        $instance = ACOPLW_Backend::instance(__FILE__, ACOPLW_VERSION);
        return $instance;
    }
 
}
add_action('plugins_loaded', 'acoplw_init');
spl_autoload_register('acoplw_autoloader');
if ( is_admin() ) {
    ACOPLW();
}
new ACOPLW_Api();

$badge = new ACOPLW_Badge();

new ACOPLW_Front_End($badge, __FILE__, ACOPLW_VERSION);

add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

