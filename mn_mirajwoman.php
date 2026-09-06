<?php
/**
 * Plugin Name: MN Miraj Woman
 * Description: مدیریت مستقل محصولات، دسته‌بندی‌ها و سفارشات بانوان معراج در WooCommerce
 * Version: 1.0.2
 * Author: Mojtaba Nazarzade
 * Text Domain: mn-mirajwoman
 */

defined('ABSPATH') || exit;

define('MN_MIRAJWOMAN_VERSION', '1.0.2');
define('MN_MIRAJWOMAN_FILE', __FILE__);
define('MN_MIRAJWOMAN_PATH', plugin_dir_path(__FILE__));
define('MN_MIRAJWOMAN_URL', plugin_dir_url(__FILE__));

/**
 * Women root category.
 */
define('MN_MIRAJWOMAN_CATEGORY_ID', 1953);

/**
 * Women manager role.
 */
define('MN_MIRAJWOMAN_ROLE', 'women_manager');

/**
 * Women order status.
 */
define('MN_MIRAJWOMAN_ORDER_STATUS', 'wc-women-completed');

/**
 * Order meta containing women order items snapshot.
 */
define('MN_MIRAJWOMAN_ITEMS_META', 'womenitems');

/**
 * Order meta flag marking an order as a women order.
 */
define('MN_MIRAJWOMAN_IS_WOMAN_META', 'iswoman');

/**
 * Maximum number of orders to scan for the women lists.
 */
define('MN_MIRAJWOMAN_ORDERS_LIMIT', 100);


require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-role.php';
require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-helper.php';
require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-orders.php';
require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-products.php';
require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-categories.php';
require_once MN_MIRAJWOMAN_PATH . 'includes/class-mn-mirajwoman-admin.php';


final class MN_MirajWoman {

    private static ?self $instance = null;

    public static function instance(): self {

        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {

        new MN_MirajWoman_Role();
        new MN_MirajWoman_Helper();
        new MN_MirajWoman_Orders();
        new MN_MirajWoman_Products();
        new MN_MirajWoman_Categories();
        new MN_MirajWoman_Admin();
    }
}


/**
 * WooCommerce is required.
 */
add_action('plugins_loaded', function () {

    if (!class_exists('WooCommerce')) {
        return;
    }

    MN_MirajWoman::instance();
});


/**
 * Register custom order status.
 */
add_action('init', function () {

    register_post_status(
        MN_MIRAJWOMAN_ORDER_STATUS,
        [
            'label'                     => 'تکمیل بانوان',
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop(
                'تکمیل بانوان <span class="count">(%s)</span>',
                'تکمیل بانوان <span class="count">(%s)</span>',
                'mn-mirajwoman'
            ),
        ]
    );
});


/**
 * Add status to WooCommerce statuses.
 */
add_filter('wc_order_statuses', function ($statuses) {

    $new_statuses = [];

    foreach ($statuses as $key => $label) {

        $new_statuses[$key] = $label;

        if ($key === 'wc-processing') {

            $new_statuses[MN_MIRAJWOMAN_ORDER_STATUS] =
                'تکمیل بانوان';
        }
    }

    return $new_statuses;
});


/**
 * HPOS compatibility.
 */
add_action('before_woocommerce_init', function () {

    if (
        class_exists(
            '\Automattic\WooCommerce\Utilities\FeaturesUtil'
        )
    ) {

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            MN_MIRAJWOMAN_FILE,
            true
        );
    }
});