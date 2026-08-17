<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Orders {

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
         * Order list.
         */
        add_action(
            'pre_get_posts',
            [$this, 'legacy_order_query'],
            50
        );

        /*
         * HPOS order list.
         */
        add_filter(
            'woocommerce_order_list_table_prepare_items_query_args',
            [$this, 'hpos_order_query'],
            50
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
         * Pending workflow:
         * pending + processing.
         */
        $query->set(
            'post_status',
            [
                'wc-pending',
                'wc-processing',
            ]
        );

        /*
         * We cannot simply filter with taxonomy here.
         * Build eligible order IDs.
         */
        $ids = $this->get_current_women_order_ids();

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
         * We only use this custom menu for
         * women manager.
         */
        if (
            !isset($_GET['page']) ||
            $_GET['page'] !== 'mn-mirajwoman-orders'
        ) {
            return $args;
        }

        return $args;
    }


    /**
     * Current pending women orders.
     */
    private function get_current_women_order_ids(): array {

        $orders = wc_get_orders([
            'status' => [
                'pending',
                'processing',
            ],
            'limit' => -1,
            'return' => 'objects',
        ]);

        $ids = [];

        foreach ($orders as $order) {

            if (
                MN_MirajWoman_Helper::order_has_women_items(
                    $order
                )
            ) {

                $ids[] = $order->get_id();
            }
        }

        return $ids;
    }


    /**
     * Completed women orders.
     */
    private function get_completed_women_order_ids(): array {

        $orders = wc_get_orders([
            'status' => [
                'completed',
            ],
            'limit' => -1,
            'return' => 'objects',
        ]);

        $ids = [];

        foreach ($orders as $order) {

            if (
                !empty(
                    MN_MirajWoman_Helper::get_saved_women_items(
                        $order
                    )
                )
            ) {

                $ids[] = $order->get_id();
            }
        }

        return $ids;
    }


    /**
     * Legacy completed orders.
     */
    private function filter_completed_orders_legacy(
        WP_Query $query
    ): void {

        $ids = $this->get_completed_women_order_ids();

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

                $attributes =
                    wc_get_formatted_cart_item_data(
                        [
                            'variation' => $product->get_variation_attributes(),
                        ],
                        true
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
}