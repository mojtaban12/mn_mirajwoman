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
     * Get women category tree (root + every descendant).
     *
     * Uses a manual parent-chain walk so it works for any
     * depth and never relies on get_ancestors().
     */
    public static function women_category_ids(): array {

        static $ids = null;

        if ($ids !== null) {
            return $ids;
        }

        $root_id = MN_MIRAJWOMAN_CATEGORY_ID;

        $ids = [
            $root_id
        ];

        $terms = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'fields'     => 'all',
            'number'     => 0,
        ]);

        if (is_wp_error($terms)) {
            return $ids;
        }

        $map = [];

        foreach ($terms as $term) {
            $map[(int) $term->term_id] = $term;
        }

        foreach ($terms as $term) {

            $term_id = (int) $term->term_id;

            if ($term_id === $root_id) {
                continue;
            }

            $parent_id = (int) $term->parent;

            $visited = [];

            while ($parent_id > 0) {

                if (isset($visited[$parent_id])) {
                    break;
                }

                $visited[$parent_id] = true;

                if ($parent_id === $root_id) {

                    $ids[] = $term_id;

                    break;
                }

                if (!isset($map[$parent_id])) {
                    break;
                }

                $parent_id = (int) $map[$parent_id]->parent;
            }
        }

        return array_values(
            array_unique(
                array_map('intval', $ids)
            )
        );
    }


    /**
     * Check whether category belongs to women tree.
     */
    public static function is_women_category(
        int $term_id
    ): bool {

        return in_array(
            $term_id,
            array_map('intval', self::women_category_ids()),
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
     *
     * Falls back to the saved snapshot so that an order
     * is still recognised as a "women order" even if the
     * live product categories changed after checkout.
     */
    public static function order_has_women_items(
        WC_Order $order
    ): bool {

        return !empty(
            self::get_women_items($order)
        )
        || !empty(
            self::get_saved_women_items($order)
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