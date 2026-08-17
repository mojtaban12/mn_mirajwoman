<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Role
{
    public function __construct()
    {
        add_action('init', [$this, 'register_role'], 5);

        /*
         * WooCommerce normally blocks non-admin users
         * from wp-admin and redirects them to My Account.
         */
        add_filter(
            'woocommerce_prevent_admin_access',
            [$this, 'allow_admin_access'],
            10,
            1
        );
    }

    public function register_role(): void
    {
        $role_name = MN_MIRAJWOMAN_ROLE;

        $role = get_role($role_name);

        if (!$role) {
            $role = add_role(
                $role_name,
                'مدیر معراج بانوان',
                []
            );
        }

        if (!$role) {
            return;
        }

        /*
         * Basic WordPress admin access.
         */
        $role->add_cap('read');

        /*
         * Our private capability.
         */
        $role->add_cap('manage_miraj_woman');

        /*
         * Products.
         */
        $role->add_cap('edit_products');
        $role->add_cap('edit_product');
        $role->add_cap('read_product');
        $role->add_cap('publish_products');
        $role->add_cap('edit_published_products');

        /*
         * Product categories.
         */
        $role->add_cap('manage_product_terms');
        $role->add_cap('edit_product_terms');
        $role->add_cap('delete_product_terms');
        $role->add_cap('assign_product_terms');

        /*
         * Orders.
         */
        $role->add_cap('read_shop_order');
        $role->add_cap('read_private_shop_orders');
        $role->add_cap('edit_shop_orders');

        /*
         * Media.
         */
        $role->add_cap('upload_files');
    }

    public function allow_admin_access($prevent_access)
    {
        if (!is_user_logged_in()) {
            return $prevent_access;
        }

        $user = wp_get_current_user();

        if (
            in_array(
                MN_MIRAJWOMAN_ROLE,
                (array) $user->roles,
                true
            )
        ) {
            return false;
        }

        return $prevent_access;
    }
}