<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Orders
{
    /**
     * Statuses used for querying orders.
     */
    private const PENDING_STATUSES_QUERY = [
        'processing',
    ];

    private const PENDING_STATUSES_POST = [
        'wc-processing',
    ];


    /**
     * Register the hooks that set the isWoman flag when an
     * order is created or edited.
     */
    public function __construct() {

        /*
         * Fires after a checkout order is fully saved (works for
         * both classic and block/Store-API checkout).
         */
        add_action(
            'woocommerce_checkout_order_created',
            [$this, 'mark_women_order_checkout'],
            10,
            1
        );

        /*
         * Fires when an order is saved in the admin.
         */
        add_action(
            'woocommerce_process_shop_order_meta',
            [$this, 'mark_women_order_admin'],
            10,
            2
        );
    }


    /**
     * Set the isWoman flag right after checkout order creation.
     */
    public function mark_women_order_checkout(
        $order
    ): void {

        if (!$order instanceof WC_Order) {
            return;
        }

        self::refresh_women_flag($order);
    }


    /**
     * Set the isWoman flag when an order is saved in admin.
     */
    public function mark_women_order_admin(
        $post_id,
        $post
    ): void {

        $order = wc_get_order($post_id);

        if (!$order) {
            return;
        }

        self::refresh_women_flag($order);
    }


    /**
     * Refresh isWoman flag for an order.
     */
    public static function refresh_women_flag(
        WC_Order $order
    ): string {

        $is_woman = self::order_has_women_items($order);

        $flag = $is_woman ? 'yes' : 'no';

        $order->update_meta_data(
            'isWoman',
            $flag
        );

        $order->save();

        return $flag;
    }


    /**
     * Update the women flag.
     */
    public static function update_women_flag(
        WC_Order $order
    ): string {

        return self::refresh_women_flag($order);
    }


    /**
     * Determine whether an order contains at least one
     * women-category product.
     */
    private static function order_has_women_items(
        WC_Order $order
    ): bool {

        foreach (
            $order->get_items('line_item')
            as $item
        ) {

            $product_id = (int) $item->get_product_id();
            $variation_id = (int) $item->get_variation_id();

            $lookup_id = $variation_id ?: $product_id;

            if (!$lookup_id) {
                continue;
            }

            $product = wc_get_product($lookup_id);

            if (
                $product instanceof WC_Product_Variation
            ) {
                $check_id = (int) $product->get_parent_id();
            } else {
                $check_id = $lookup_id;
            }

            if (
                MN_MirajWoman_Helper::is_women_product(
                    $check_id
                )
            ) {
                return true;
            }
        }

        return false;
    }


    /**
     * Get saved women item snapshots.
     */
    public static function get_women_items(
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
     * Save women item snapshots.
     */
    public static function save_women_items(
        WC_Order $order
    ): array {

        $items = [];

        foreach (
            $order->get_items('line_item')
            as $item_id => $item
        ) {

            $product_id = (int) $item->get_product_id();
            $variation_id = (int) $item->get_variation_id();

            $lookup_id = $variation_id ?: $product_id;

            if (!$lookup_id) {
                continue;
            }

            $product = wc_get_product($lookup_id);

            $check_id = $lookup_id;

            if (
                $product instanceof WC_Product_Variation
            ) {
                $check_id = (int) $product->get_parent_id();
            }

            if (
                !MN_MirajWoman_Helper::is_women_product(
                    $check_id
                )
            ) {
                continue;
            }

            $snapshot = [
                'item_id'      => (int) $item_id,
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'name'         => $item->get_name(),
                'quantity'     => (int) $item->get_quantity(),
                'subtotal'     => (string) $item->get_subtotal(),
                'total'        => (string) $item->get_total(),
                'meta'         => [],
            ];

            foreach (
                $item->get_meta_data()
                as $meta
            ) {

                $key = $meta->key;

                if (
                    is_string($key)
                    &&
                    str_starts_with($key, '_')
                ) {
                    continue;
                }

                $snapshot['meta'][] = [
                    'key'   => $key,
                    'value' => $meta->value,
                ];
            }

            $items[] = $snapshot;
        }

        $order->update_meta_data(
            MN_MIRAJWOMAN_ITEMS_META,
            $items
        );

        $order->save();

        return $items;
    }


    /**
     * Get current women order IDs.
     *
     * STRICT:
     * isWoman must be exactly "yes".
     */
    public static function get_current_women_order_ids(): array
    {
        $orders = wc_get_orders([
            'status'    => 'processing',
            'limit'     => -1,
            'orderby'   => 'date',
            'order'     => 'DESC',
            'meta_query' => [
                [
                    'key'     => 'isWoman',
                    'value'   => 'yes',
                    'compare' => '=',
                ],
            ],
            'return' => 'ids',
        ]);

        if (!is_array($orders)) {
            return [];
        }

        /*
         * Absolute safety check.
         *
         * Do NOT trust wc_get_orders() meta_query alone.
         */
        $result = [];

        foreach ($orders as $order_id) {

            $order = wc_get_order($order_id);

            if (!$order) {
                continue;
            }

            if (
                $order->get_status() !== 'processing'
            ) {
                continue;
            }

            if (
                $order->get_meta('isWoman', true) !== 'yes'
            ) {
                continue;
            }

            $result[] = (int) $order_id;
        }

        return $result;
    }


    /**
     * Get completed women order IDs.
     *
     * STRICT:
     * isWoman must be exactly "yes".
     */
    public static function get_completed_women_order_ids(): array
    {
        $orders = wc_get_orders([
            'status'    => 'women-completed',
            'limit'     => -1,
            'orderby'   => 'date',
            'order'     => 'DESC',
            'meta_query' => [
                [
                    'key'     => 'isWoman',
                    'value'   => 'yes',
                    'compare' => '=',
                ],
            ],
            'return' => 'ids',
        ]);

        if (!is_array($orders)) {
            return [];
        }

        /*
         * Absolute safety check.
         */
        $result = [];

        foreach ($orders as $order_id) {

            $order = wc_get_order($order_id);

            if (!$order) {
                continue;
            }

            if (
                $order->get_status() !== 'women-completed'
            ) {
                continue;
            }

            if (
                $order->get_meta('isWoman', true) !== 'yes'
            ) {
                continue;
            }

            $result[] = (int) $order_id;
        }

        return $result;
    }


    /**
     * Get women orders.
     *
     * THIS IS THE MAIN LISTING FUNCTION.
     *
     * There is NO:
     * - "last women order"
     * - date range
     * - offset based on women orders
     * - post__in based on last order
     *
     * Every returned order is individually checked:
     *
     * isWoman === yes
     */
public static function get_women_orders(
    string $view = 'pending'
): array {

    $statuses = $view === 'completed'
        ? ['women-completed']
        : (
            $view === 'all'
            ? ['processing', 'women-completed']
            : ['processing']
        );

    /*
     * فقط سفارش‌هایی که:
     *
     * status = مشخص‌شده
     * AND
     * isWoman = yes
     *
     * هستند.
     */
    $orders = wc_get_orders([
        'status'     => $statuses,
        'limit'      => -1,
        'orderby'    => 'date',
        'order'      => 'DESC',
        'meta_key'   => 'isWoman',
        'meta_value' => 'yes',
        'return'     => 'objects',
    ]);

    if (empty($orders)) {
        return [];
    }

    $result = [];

    foreach ($orders as $order) {

        if (!$order instanceof WC_Order) {
            continue;
        }

        /*
         * وضعیت باید دقیقاً همان چیزی باشد
         * که این صفحه می‌خواهد.
         */
        if (!in_array($order->get_status(), $statuses, true)) {
            continue;
        }

        /*
         * تمام metaهای سفارش را بررسی می‌کنیم.
         *
         * این قسمت برای جلوگیری از مشکل duplicate meta
         * است.
         */
        $found_is_woman_yes = false;

        foreach ($order->get_meta_data() as $meta) {

            if ($meta->key !== 'isWoman') {
                continue;
            }

            if ((string) $meta->value === 'yes') {
                $found_is_woman_yes = true;
                break;
            }
        }

        /*
         * اگر حتی یک isWoman=yes وجود ندارد،
         * سفارش اصلاً نباید نمایش داده شود.
         */
        if (!$found_is_woman_yes) {
            continue;
        }

        $result[] = $order;
    }

    return $result;
}


    /**
     * Count women orders.
     */
    public static function count_women_orders(
        string $view = 'pending'
    ): int {

        return count(
            self::get_women_orders($view)
        );
    }


    /**
     * Legacy WooCommerce admin order query.
     *
     * This is kept for compatibility with the classic
     * WooCommerce order list.
     */
    public static function legacy_order_query(
        WP_Query $query
    ): void {

        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return;
        }

        if (
            !is_admin()
            ||
            !$query->is_main_query()
        ) {
            return;
        }

        global $pagenow;

        if ($pagenow !== 'edit.php') {
            return;
        }

        if (
            $query->get('post_type') !== 'shop_order'
        ) {
            return;
        }

        $meta_query = $query->get('meta_query');

        if (!is_array($meta_query)) {
            $meta_query = [];
        }

        $meta_query[] = [
            'key'     => 'isWoman',
            'value'   => 'yes',
            'compare' => '=',
        ];

        $query->set(
            'meta_query',
            $meta_query
        );
    }


    /**
     * HPOS WooCommerce admin order query.
     *
     * Kept for compatibility.
     */
    public static function hpos_order_query(
        array $query_args
    ): array {

        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return $query_args;
        }

        $meta_query = $query_args['meta_query'] ?? [];

        if (!is_array($meta_query)) {
            $meta_query = [];
        }

        $meta_query[] = [
            'key'     => 'isWoman',
            'value'   => 'yes',
            'compare' => '=',
        ];

        $query_args['meta_query'] = $meta_query;

        return $query_args;
    }


    /**
     * Render saved women items.
     */
    public static function render_women_items(
        WC_Order $order
    ): void {

        $items = self::get_women_items($order);

        /*
         * If snapshot doesn't exist, create it now.
         */
        if (empty($items)) {

            $items = self::build_women_items_from_order(
                $order
            );
        }

        if (empty($items)) {

            echo '<em>آیتم بانوان پیدا نشد.</em>';

            return;
        }

        echo '<ul style="margin:0;padding-right:18px;">';

        foreach ($items as $item) {

            $name = isset($item['name'])
                ? (string) $item['name']
                : '';

            $quantity = isset($item['quantity'])
                ? (int) $item['quantity']
                : 1;

            echo '<li>';

            echo '<strong>';
            echo esc_html($name);
            echo '</strong>';

            if ($quantity > 1) {

                echo ' × ';
                echo esc_html($quantity);
            }

            /*
             * Variation attributes.
             */
            $variation_id = isset($item['variation_id'])
                ? (int) $item['variation_id']
                : 0;

            if ($variation_id > 0) {

                $product = wc_get_product(
                    $variation_id
                );

                if (
                    $product instanceof WC_Product_Variation
                ) {

                    $attributes = wc_get_formatted_variation(
                        $product,
                        true,
                        false
                    );

                    if ($attributes !== '') {

                        echo '<div style="font-size:12px;color:#666;">';
                        echo wp_kses_post($attributes);
                        echo '</div>';
                    }
                }
            }

            /*
             * Saved custom item meta.
             */
            if (
                !empty($item['meta'])
                &&
                is_array($item['meta'])
            ) {

                echo '<div style="font-size:12px;color:#666;">';

                foreach ($item['meta'] as $meta) {

                    if (
                        !is_array($meta)
                        ||
                        !isset($meta['key'])
                    ) {
                        continue;
                    }

                    $key = (string) $meta['key'];

                    $value = isset($meta['value'])
                        ? $meta['value']
                        : '';

                    if (is_array($value)) {
                        $value = implode(
                            ', ',
                            array_map(
                                'strval',
                                $value
                            )
                        );
                    }

                    echo '<div>';
                    echo '<strong>';
                    echo esc_html($key);
                    echo ':</strong> ';
                    echo esc_html((string) $value);
                    echo '</div>';
                }

                echo '</div>';
            }

            echo '</li>';
        }

        echo '</ul>';
    }


    /**
     * Build women item snapshots directly from the order.
     */
    private static function build_women_items_from_order(
        WC_Order $order
    ): array {

        $items = [];

        foreach (
            $order->get_items('line_item')
            as $item_id => $item
        ) {

            $product_id = (int) $item->get_product_id();
            $variation_id = (int) $item->get_variation_id();

            $lookup_id = $variation_id ?: $product_id;

            if (!$lookup_id) {
                continue;
            }

            $product = wc_get_product($lookup_id);

            $check_id = $lookup_id;

            if (
                $product instanceof WC_Product_Variation
            ) {
                $check_id = (int) $product->get_parent_id();
            }

            if (
                !MN_MirajWoman_Helper::is_women_product(
                    $check_id
                )
            ) {
                continue;
            }

            $meta = [];

            foreach (
                $item->get_meta_data()
                as $meta_data
            ) {

                $key = $meta_data->key;

                if (
                    is_string($key)
                    &&
                    str_starts_with($key, '_')
                ) {
                    continue;
                }

                $meta[] = [
                    'key'   => $key,
                    'value' => $meta_data->value,
                ];
            }

            $items[] = [
                'item_id'      => (int) $item_id,
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'name'         => $item->get_name(),
                'quantity'     => (int) $item->get_quantity(),
                'subtotal'     => (string) $item->get_subtotal(),
                'total'        => (string) $item->get_total(),
                'meta'         => $meta,
            ];
        }

        return $items;
    }
}