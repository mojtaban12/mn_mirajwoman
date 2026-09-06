<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Orders {

    /**
     * Statuses that still belong to the "awaiting women"
     * workflow.
     */
    private const PENDING_STATUSES_QUERY = [
        'pending',
        'on-hold',
        'processing',
    ];

    /**
     * Same statuses, but as WordPress post_status values.
     */
    private const PENDING_STATUSES_POST = [
        'wc-pending',
        'wc-on-hold',
        'wc-processing',
    ];

    public function __construct() {

        /*
         * Save snapshot when order becomes
         * "Women Completed".
         */
        add_action(
            'woocommerce_order_status_women-completed',
            [$this, 'save_women_snapshot'],
            10,
            2
        );

        /*
         * Protect status changes.
         */
        add_filter(
            'woocommerce_order_is_editable',
            [$this, 'order_editable'],
            20,
            2
        );

        /*
         * Order list (legacy order storage).
         */
        add_action(
            'pre_get_posts',
            [$this, 'legacy_order_query'],
            50
        );

        /*
         * Order list (HPOS).
         */
        add_filter(
            'woocommerce_order_list_table_prepare_items_query_args',
            [$this, 'hpos_order_query'],
            50
        );

        /*
         * Show only women items inside the single
         * order screen for the women manager.
         */
        add_action(
            'woocommerce_admin_order_data_after_order_details',
            [$this, 'render_women_items_box']
        );

        /*
         * Mark an order as a women order at checkout
         * (classic checkout, before save).
         */
        add_action(
            'woocommerce_checkout_create_order',
            [$this, 'mark_women_order'],
            10,
            2
        );

        /*
         * Mark an order as a women order after checkout
         * (fires for classic + block/Store-API checkout).
         */
        add_action(
            'woocommerce_checkout_order_created',
            [$this, 'mark_women_order_created'],
            10,
            1
        );

        /*
         * Mark an order as a women order when saved in admin.
         */
        add_action(
            'woocommerce_process_shop_order_meta',
            [$this, 'mark_women_order_admin'],
            10,
            2
        );

        /*
         * Guaranteed hook: fires whenever a new order is first
         * saved — no matter if it was created via classic
         * checkout, block/Store-API checkout, admin, API, CLI
         * or any other path.
         */
        add_action(
            'woocommerce_new_order',
            [$this, 'mark_women_order_new'],
            20,
            2
        );
    }


    /**
     * Save exact women line items.
     */
    public function save_women_snapshot(
        int $order_id,
        WC_Order $order
    ): void {

        if (!MN_MirajWoman_Helper::should_restrict()) {

            /*
             * Even if admin performs the status change,
             * we still want womenitems to exist.
             */
        }

        MN_MirajWoman_Helper::save_women_items(
            $order
        );
    }


    /**
     * Only women manager restrictions.
     */
    public function order_editable(
        bool $editable,
        WC_Order $order
    ): bool {

        if (
            !MN_MirajWoman_Helper::should_restrict()
        ) {
            return $editable;
        }

        /*
         * Women manager can edit the order only
         * for the purpose of women workflow.
         */
        return true;
    }


    /**
     * Mark the order as a women order at checkout.
     */
    public function mark_women_order(
        $order,
        $data
    ): void {

        if (!$order instanceof WC_Order) {
            return;
        }

        /*
         * WooCommerce saves the order right after this hook,
         * so we only set the meta data here (no save()).
         */
        self::update_women_flag($order, false);
    }


    /**
     * Mark the order as a women order after checkout.
     */
    public function mark_women_order_created(
        $order
    ): void {

        if (!$order instanceof WC_Order) {
            return;
        }

        self::update_women_flag($order, true);
    }


    /**
     * Mark the order as a women order on admin save.
     */
    public function mark_women_order_admin(
        $post_id,
        $post
    ): void {

        $order = wc_get_order($post_id);

        if (!$order) {
            return;
        }

        self::update_women_flag($order, true);
    }


    /**
     * Mark the order as a women order on first save.
     *
     * Runs for every creation path. By the time this fires the
     * order already has an ID, so save() here is safe (no
     * re-triggers woocommerce_new_order).
     */
    public function mark_women_order_new(
        $order_id,
        $order
    ): void {

        if (!$order instanceof WC_Order) {
            $order = wc_get_order($order_id);
        }

        if (!$order) {
            return;
        }

        self::update_women_flag($order, true);
    }


    /**
     * Compute + store the isWoman flag.
     */
    private static function update_women_flag(
        WC_Order $order,
        bool $persist = true
    ): void {

        $has_women = MN_MirajWoman_Helper::order_has_women_items(
            $order
        );

        $order->update_meta_data(
            MN_MIRAJWOMAN_IS_WOMAN_META,
            $has_women ? 'yes' : 'no'
        );

        if ($persist) {
            $order->save();
        }
    }


    /**
     * Public helper to refresh + persist the flag on a single order.
     */
    public static function refresh_women_flag(
        WC_Order $order
    ): void {

        self::update_women_flag($order, true);
    }


    /**
     * Whether an order counts as a women order.
     *
     * The stored flag is the source of truth:
     *  - `yes` = women order (shown).
     *  - `no`  = not a women order (hidden).
     *  - missing = order was placed before the flag feature,
     *              so fall back to a live check.
     */
    private static function order_is_woman(
        WC_Order $order
    ): bool {

        $flag = $order->get_meta(
            MN_MIRAJWOMAN_IS_WOMAN_META,
            true
        );

        if ($flag === 'yes') {
            return true;
        }

        if ($flag === 'no') {
            return false;
        }

        return !empty(
            MN_MirajWoman_Helper::get_saved_women_items(
                $order
            )
        )
        || MN_MirajWoman_Helper::order_has_women_items(
            $order
        );
    }


    /**
     * Legacy order query.
     */
    public function legacy_order_query(
        WP_Query $query
    ): void {

        if (
            !MN_MirajWoman_Helper::should_restrict()
        ) {
            return;
        }

        if (
            !is_admin() ||
            !$query->is_main_query()
        ) {
            return;
        }

        if (
            $query->get('post_type') !== 'shop_order'
        ) {
            return;
        }

        /*
         * Determine which section is being viewed.
         */
        $status = $query->get('post_status');

        if (
            $status === MN_MIRAJWOMAN_ORDER_STATUS
        ) {
            $this->filter_completed_orders_legacy($query);
            return;
        }

        /*
         * Awaiting workflow:
         * pending + on-hold + processing.
         */
        $query->set(
            'post_status',
            self::PENDING_STATUSES_POST
        );

        /*
         * We cannot simply filter with taxonomy here.
         * Build eligible order IDs.
         */
        $ids = self::get_current_women_order_ids();

        $query->set(
            'post__in',
            empty($ids) ? [0] : $ids
        );
    }


    /**
     * HPOS.
     */
    public function hpos_order_query(
        array $args
    ): array {

        if (
            !MN_MirajWoman_Helper::should_restrict()
        ) {
            return $args;
        }

        /*
         * Only the default orders screen gets filtered.
         */
        if (
            !isset($_GET['page'])
            ||
            $_GET['page'] !== 'wc-orders'
        ) {
            return $args;
        }

        $status = $args['status'] ?? '';

        $statuses = is_array($status)
            ? $status
            : [$status];

        $is_women_completed = in_array(
            MN_MIRAJWOMAN_ORDER_STATUS,
            $statuses,
            true
        )
        || in_array(
            substr(
                MN_MIRAJWOMAN_ORDER_STATUS,
                3
            ),
            $statuses,
            true
        );

        if ($is_women_completed) {
            $ids = self::get_completed_women_order_ids();

            $args['status'] = MN_MIRAJWOMAN_ORDER_STATUS;
        } else {
            $ids = self::get_current_women_order_ids();

            $args['status'] = self::PENDING_STATUSES_POST;
        }

        $args['include'] = empty($ids)
            ? [0]
            : $ids;

        return $args;
    }


    /**
     * Current pending women orders.
     *
     * Only scans the newest MN_MIRAJWOMAN_ORDERS_LIMIT orders
     * that are in progress, then keeps the flagged ones.
     */
    private static function get_current_women_order_ids(): array {

        $ids = wc_get_orders([
            'status'  => self::PENDING_STATUSES_QUERY,
            'limit'   => MN_MIRAJWOMAN_ORDERS_LIMIT,
            'orderby' => 'date',
            'order'   => 'DESC',
            'return'  => 'ids',
        ]);

        return self::filter_women_ids($ids);
    }


    /**
     * Completed women orders.
     *
     * Only scans the newest MN_MIRAJWOMAN_ORDERS_LIMIT orders
     * with the "women completed" status, then keeps the
     * flagged ones.
     */
    private static function get_completed_women_order_ids(): array {

        $ids = wc_get_orders([
            'status'  => 'women-completed',
            'limit'   => MN_MIRAJWOMAN_ORDERS_LIMIT,
            'orderby' => 'date',
            'order'   => 'DESC',
            'return'  => 'ids',
        ]);

        return self::filter_women_ids($ids);
    }


    /**
     * Keep only the order IDs that are women orders.
     */
    private static function filter_women_ids(
        array $ids
    ): array {

        if (empty($ids)) {
            return [];
        }

        $orders = wc_get_orders([
            'include' => $ids,
            'orderby' => 'date',
            'order'   => 'DESC',
            'limit'   => MN_MIRAJWOMAN_ORDERS_LIMIT,
            'return'  => 'objects',
        ]);

        $result = [];

        foreach ($orders as $order) {

            if (self::order_is_woman($order)) {
                $result[] = (int) $order->get_id();
            }
        }

        return $result;
    }


    /**
     * Get the women orders for a given view.
     *
     * @param string $view 'pending' or 'completed'.
     * @return WC_Order[]
     */
    public static function get_women_orders(
        string $view = 'pending'
    ): array {

        $ids = $view === 'completed'
            ? self::get_completed_women_order_ids()
            : self::get_current_women_order_ids();

        if (empty($ids)) {
            return [];
        }

        $orders = wc_get_orders([
            'include' => $ids,
            'orderby' => 'date',
            'order'   => 'DESC',
            'limit'   => MN_MIRAJWOMAN_ORDERS_LIMIT,
            'return'  => 'objects',
        ]);

        return $orders;
    }


    /**
     * Count women orders for a given view.
     *
     * @param string $view 'pending' or 'completed'.
     */
    public static function count_women_orders(
        string $view = 'pending'
    ): int {

        $ids = $view === 'completed'
            ? self::get_completed_women_order_ids()
            : self::get_current_women_order_ids();

        return count($ids);
    }


    /**
     * Legacy completed orders.
     */
    private function filter_completed_orders_legacy(
        WP_Query $query
    ): void {

        $ids = self::get_completed_women_order_ids();

        $query->set(
            'post__in',
            empty($ids) ? [0] : $ids
        );
    }


    /**
     * Render women-only items.
     *
     * Used by admin order page.
     */
    public static function render_women_items(
        WC_Order $order
    ): void {

        $saved = MN_MirajWoman_Helper::get_saved_women_items(
            $order
        );

        /*
         * If snapshot doesn't exist yet,
         * use live category information.
         */
        if (empty($saved)) {

            $saved = MN_MirajWoman_Helper::get_women_items(
                $order
            );
        }

        if (empty($saved)) {

            echo '<p>محصولی از بخش بانوان در این سفارش وجود ندارد.</p>';

            return;
        }

        echo '<div class="mn-women-order-items">';

        foreach ($saved as $saved_item) {

            $item_id = (int) ($saved_item['item_id'] ?? 0);

            if (!$item_id) {
                continue;
            }

            $item = $order->get_item($item_id);

            if (!$item) {
                continue;
            }

            $product_id = (int) (
                $saved_item['product_id'] ?? 0
            );

            $variation_id = (int) (
                $saved_item['variation_id'] ?? 0
            );

            $display_product_id =
                $variation_id ?: $product_id;

            $product = wc_get_product(
                $display_product_id
            );

            echo '<div class="mn-women-order-item">';

            echo '<strong>';
            echo esc_html(
                $item->get_name()
            );
            echo '</strong>';

            echo '<br>';

            echo 'تعداد: ';
            echo esc_html(
                $item->get_quantity()
            );

            if (
                $variation_id &&
                $product
            ) {

                /*
                 * Safe variation formatter: works with a
                 * WC_Product_Variation and never assumes a
                 * cart-item structure (unlike
                 * wc_get_formatted_cart_item_data).
                 */
                $attributes = wc_get_formatted_variation(
                    $product,
                    true,
                    false
                );

                if ($attributes) {

                    echo '<div>';
                    echo wp_kses_post($attributes);
                    echo '</div>';
                }
            }

            echo '</div>';
        }

        echo '</div>';
    }


    /**
     * Render the women items box on the single order screen.
     */
    public function render_women_items_box(
        WC_Order $order
    ): void {

        if (
            !MN_MirajWoman_Helper::should_restrict()
        ) {
            return;
        }

        echo '<div class="mn-women-items-box">';

        echo '<h3>آیتم‌های بانوان</h3>';

        self::render_women_items($order);

        echo '</div>';
    }
}