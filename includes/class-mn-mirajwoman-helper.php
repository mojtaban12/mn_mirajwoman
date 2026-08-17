<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Helper {

    public function __construct() {
    }


    public static function is_women_manager(): bool {

        if (!is_user_logged_in()) {
            return false;
        }

        $user = wp_get_current_user();

        return in_array(
            MN_MIRAJWOMAN_ROLE,
            (array) $user->roles,
            true
        );
    }


    /**
     * Admin can also have women role.
     * Admin is NEVER restricted.
     */
    public static function is_full_admin(): bool {

        return current_user_can('manage_options');
    }


    public static function should_restrict(): bool {

        return self::is_women_manager()
            && !self::is_full_admin();
    }


    /**
     * Get women category tree.
     */
    public static function women_category_ids(): array {

        static $ids = null;

        if ($ids !== null) {
            return $ids;
        }

        $ids = [
            MN_MIRAJWOMAN_CATEGORY_ID
        ];

        $children = get_terms([
            'taxonomy'   => 'product_cat',
            'child_of'   => MN_MIRAJWOMAN_CATEGORY_ID,
            'hide_empty' => false,
            'fields'     => 'ids',
        ]);

        if (!is_wp_error($children)) {

            $ids = array_merge(
                $ids,
                array_map('intval', $children)
            );
        }

        $ids = array_values(
            array_unique($ids)
        );

        return $ids;
    }


    /**
     * Check whether category belongs to women tree.
     */
    public static function is_women_category(
        int $term_id
    ): bool {

        if (
            $term_id === MN_MIRAJWOMAN_CATEGORY_ID
        ) {
            return true;
        }

        $ancestors = get_ancestors(
            $term_id,
            'product_cat'
        );

        return in_array(
            MN_MIRAJWOMAN_CATEGORY_ID,
            array_map('intval', $ancestors),
            true
        );
    }


    /**
     * Check product category.
     *
     * For variations, always inspect parent product.
     */
    public static function is_women_product(
        int $product_id
    ): bool {

        if (!$product_id) {
            return false;
        }

        $product = wc_get_product($product_id);

        if (!$product) {
            return false;
        }

        if ($product->is_type('variation')) {

            $product_id = $product->get_parent_id();
        }

        $category_ids = wp_get_post_terms(
            $product_id,
            'product_cat',
            [
                'fields' => 'ids'
            ]
        );

        if (is_wp_error($category_ids)) {
            return false;
        }

        return (bool) array_intersect(
            array_map('intval', $category_ids),
            self::women_category_ids()
        );
    }


    /**
     * Get women items from an order.
     *
     * IMPORTANT:
     * We return the actual WooCommerce line item.
     * This supports simple + variable products.
     */
    public static function get_women_items(
        WC_Order $order
    ): array {

        $result = [];

        foreach ($order->get_items('line_item') as $item_id => $item) {

            $product_id = $item->get_product_id();
            $variation_id = $item->get_variation_id();

            if (!$product_id) {
                continue;
            }

            if (!self::is_women_product($product_id)) {
                continue;
            }

            $result[] = [
                'item_id'      => (int) $item_id,
                'product_id'   => (int) $product_id,
                'variation_id' => (int) $variation_id,
            ];
        }

        return $result;
    }


    /**
     * Save women item snapshot.
     */
    public static function save_women_items(
        WC_Order $order
    ): array {

        $items = self::get_women_items($order);

        /*
         * Save exact line-item information.
         */
        $order->update_meta_data(
            MN_MIRAJWOMAN_ITEMS_META,
            $items
        );

        $order->save();

        return $items;
    }


    /**
     * Read women item snapshot.
     */
    public static function get_saved_women_items(
        WC_Order $order
    ): array {

        $items = $order->get_meta(
            MN_MIRAJWOMAN_ITEMS_META,
            true
        );

        if (!is_array($items)) {
            return [];
        }

        return $items;
    }


    /**
     * Check if order has women products.
     */
    public static function order_has_women_items(
        WC_Order $order
    ): bool {

        return !empty(
            self::get_women_items($order)
        );
    }


    /**
     * Check whether saved snapshot contains an item.
     */
    public static function saved_item_ids(
        WC_Order $order
    ): array {

        $items = self::get_saved_women_items($order);

        return array_values(
            array_filter(
                array_map(
                    static function ($item) {

                        return isset($item['item_id'])
                            ? (int) $item['item_id']
                            : 0;
                    },
                    $items
                )
            )
        );
    }
}