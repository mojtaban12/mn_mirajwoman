<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Admin {

    public function __construct() {

        add_action(
            'admin_menu',
            [$this, 'register_menu'],
            99
        );

        add_action(
            'admin_menu',
            [$this, 'remove_woocommerce_menus'],
            100
        );

        add_action(
            'admin_enqueue_scripts',
            [$this, 'enqueue_assets']
        );

        /*
         * Quick "mark as women completed" action.
         */
        add_action(
            'admin_post_miraj_woman_complete',
            [$this, 'handle_complete']
        );

        /*
         * Quick "add women category" action.
         */
        add_action(
            'admin_post_miraj_woman_add_cat',
            [$this, 'handle_add_cat']
        );

        /*
         * Backfill the isWoman flag on recent orders.
         */
        add_action(
            'admin_post_miraj_woman_backfill',
            [$this, 'handle_backfill']
        );
    }


    public function register_menu(): void {

        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return;
        }

        /*
         * Top-level: معراج بانوان.
         */
        add_menu_page(
            'معراج بانوان',
            'معراج بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman',
            [$this, 'dashboard'],
            'dashicons-welcome-learn-more',
            26
        );

        /*
         * Top-level: سفارشات.
         */
        add_menu_page(
            'سفارشات بانوان',
            'سفارشات',
            'manage_miraj_woman',
            'mn-mirajwoman-orders',
            [$this, 'orders'],
            'dashicons-cart',
            27
        );

        /*
         * Top-level: محصولات بانوان.
         */
        add_menu_page(
            'محصولات بانوان',
            'محصولات بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman-products',
            [$this, 'products'],
            'dashicons-products',
            28
        );

        /*
         * Top-level: دسته‌بندی‌های بانوان.
         */
        add_menu_page(
            'دسته‌بندی‌های بانوان',
            'دسته‌بندی‌های بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman-women-categories',
            [$this, 'categories'],
            'dashicons-category',
            29
        );
    }


    /**
     * Hide the native WooCommerce menus so the women manager
     * only sees the custom top-level items.
     */
    public function remove_woocommerce_menus(): void {

        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return;
        }

        remove_menu_page('woocommerce');
        remove_menu_page('edit.php?post_type=shop_order');
        remove_menu_page('edit.php?post_type=product');
        remove_menu_page('wc-orders');
    }


    public function dashboard(): void {

        $pending = MN_MirajWoman_Orders::count_women_orders(
            'pending'
        );

        $completed = MN_MirajWoman_Orders::count_women_orders(
            'completed'
        );

        $products = wc_get_products([
            'category' => MN_MirajWoman_Helper::women_category_ids(),
            'limit'    => 2000,
            'return'   => 'ids',
        ]);

        echo '<div class="wrap">';

        echo '<h1>معراج بانوان</h1>';

        echo '<p>';
        echo 'مدیریت سفارشات و محصولات بخش بانوان';
        echo '</p>';

        if (isset($_GET['added'])) {

            echo '<div class="notice notice-success"><p>';
            echo 'دسته‌بندی جدید افزوده شد.';
            echo '</p></div>';
        }

        $cards = [
            'سفارشات در انتظار' => $pending,
            'سفارشات تکمیل‌شده' => $completed,
            'محصولات بانوان'    => count($products),
        ];

        echo '<div style="display:flex;gap:16px;flex-wrap:wrap;">';

        foreach ($cards as $label => $count) {

            echo '<div style="background:#fff;border:1px solid #ccd0d4;' .
                'border-radius:6px;padding:18px 24px;min-width:160px;">';

            echo '<div style="font-size:28px;font-weight:700;color:#2271b1;">';
            echo esc_html($count);
            echo '</div>';

            echo '<div style="color:#50575e;">';
            echo esc_html($label);
            echo '</div>';

            echo '</div>';
        }

        echo '</div>';

        echo '<hr>';

        echo '<h2>دسترسی سریع</h2>';

        $links = [
            'mn-mirajwoman-orders'          => 'سفارشات',
            'mn-mirajwoman-products'        => 'محصولات بانوان',
            'mn-mirajwoman-women-categories'=> 'دسته‌بندی‌های بانوان',
        ];

        foreach ($links as $page => $label) {

            echo '<a class="button" href="' . esc_url(
                admin_url('admin.php?page=' . $page)
            ) . '" style="margin:0 6px 6px 0;">';
            echo esc_html($label);
            echo '</a>';
        }

        echo '</div>';
    }


    public function orders(): void {

        $this->render_orders_table('all');
    }


    /**
     * Render the women orders on the custom submenu page.
     */
    private function render_orders_table(
        string $view
    ): void {

        $orders = MN_MirajWoman_Orders::get_women_orders(
            $view
        );

        echo '<div class="wrap">';

        echo '<h1>سفارشات بانوان</h1>';

        echo '<p class="description">نسخه افزونه: ';
        echo esc_html(MN_MIRAJWOMAN_VERSION);
        echo '</p>';

        if (isset($_GET['done'])) {

            echo '<div class="notice notice-success"><p>';
            echo 'وضعیت سفارش به «تکمیل بانوان» تغییر کرد.';
            echo '</p></div>';
        }

        if (isset($_GET['backfilled'])) {

            echo '<div class="notice notice-success"><p>';
            echo 'فلگ isWoman برای سفارش‌های جدید به‌روزرسانی شد.';
            echo '</p></div>';
        }

        $backfill_url = wp_nonce_url(
            admin_url(
                'admin-post.php?action=miraj_woman_backfill'
            ),
            'miraj_woman_backfill'
        );

        echo '<a class="button" href="' . esc_url($backfill_url) . '">';
        echo 'به‌روزرسانی فلگ سفارش‌ها (۱۰۰ سفارش آخر)';
        echo '</a>';

        echo ' <span class="description">';
        echo 'اگر سفارش ثبت شده ولی فلگ ندارد، این دکمه را بزنید.';
        echo '</span>';

        echo '<hr>';

        if (empty($orders)) {

            echo '<p>';
            echo 'هیچ سفارشی از بخش بانوان پیدا نشد.';
            echo '</p>';

            if (isset($_GET['miraj_debug'])) {

                $this->render_debug();
            }

            echo '</div>';

            return;
        }

        if (isset($_GET['miraj_debug'])) {

            $this->render_debug();
        }

        echo '<table class="widefat fixed striped">';

        echo '<thead>';
        echo '<tr>';
        echo '<th>شماره سفارش</th>';
        echo '<th>تاریخ</th>';
        echo '<th>مشتری</th>';
        echo '<th>مبلغ کل</th>';
        echo '<th>وضعیت</th>';
        echo '<th>آیتم‌های بانوان</th>';
        echo '<th>عملیات</th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';

        foreach ($orders as $order) {

            $status = $order->get_status();

            $is_in_progress = in_array($status, ['processing', 'pending', 'on-hold'], true);

            echo '<tr>';

            echo '<td>';
            echo esc_html('#' . $order->get_order_number());
            echo '</td>';

            echo '<td>';
            echo esc_html(
                wc_format_datetime(
                    $order->get_date_created()
                )
            );
            echo '</td>';

            echo '<td>';
            echo esc_html(
                trim(
                    $order->get_billing_first_name() .
                    ' ' .
                    $order->get_billing_last_name()
                )
            );
            echo '<br>';
            echo esc_html($order->get_billing_email());
            echo '</td>';

            echo '<td>';
            echo wp_kses_post(
                wc_price($order->get_total())
            );
            echo '</td>';

            echo '<td>';

            if ($status === 'women-completed') {
                echo '<span class="mn-status mn-status-done">تکمیل بانوان</span>';
            } else {
                echo '<span class="mn-status mn-status-progress">در حال انجام</span>';
            }

            echo '</td>';

            echo '<td>';
            MN_MirajWoman_Orders::render_women_items(
                $order
            );
            echo '</td>';

            echo '<td>';

            if ($is_in_progress) {

                $complete_url = wp_nonce_url(
                    admin_url(
                        'admin-post.php?action=miraj_woman_complete&order_id=' .
                        (int) $order->get_id()
                    ),
                    'miraj_woman_complete_' .
                    (int) $order->get_id()
                );

                echo '<a class="button button-primary button-small" ';
                echo 'href="' . esc_url($complete_url) . '">';
                echo 'تکمیل بانوان';
                echo '</a>';

                echo ' ';
            }

            echo '<button type="button" class="button button-small ';
            echo 'mn-quickview-open" data-order-id="' .
                (int) $order->get_id() . '">';
            echo 'مشاهده سریع';
            echo '</button>';

            echo '</td>';

            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';

        $this->render_quickview_assets();

        echo '</div>';
    }


    /**
     * Handle the quick complete action.
     */
    public function handle_complete(): void {

        if (!is_user_logged_in()) {
            wp_safe_redirect(
                wp_login_url()
            );

            exit;
        }

        if (
            !current_user_can(
                'edit_shop_orders'
            )
        ) {

            wp_die(
                'شما اجازهٔ تغییر وضعیت سفارش را ندارید.'
            );
        }

        $order_id = absint(
            $_GET['order_id'] ?? 0
        );

        check_admin_referer(
            'miraj_woman_complete_' . $order_id
        );

        $order = wc_get_order($order_id);

        if ($order) {

            $order->update_status(
                MN_MIRAJWOMAN_ORDER_STATUS
            );
        }

        wp_safe_redirect(
            admin_url(
                'admin.php?page=mn-mirajwoman-orders&done=1'
            )
        );

        exit;
    }


    /**
     * Handle adding a women category.
     */
    public function handle_add_cat(): void {

        if (!is_user_logged_in()) {

            wp_safe_redirect(
                wp_login_url()
            );

            exit;
        }

        if (
            !current_user_can(
                'manage_miraj_woman'
            )
        ) {

            wp_die(
                'شما اجازهٔ افزودن دسته‌بندی را ندارید.'
            );
        }

        check_admin_referer(
            'miraj_woman_add_cat',
            '_mn_cat_nonce'
        );

        $name = sanitize_text_field(
            wp_unslash($_POST['name'] ?? '')
        );

        $parent = absint(
            $_POST['parent'] ?? MN_MIRAJWOMAN_CATEGORY_ID
        );

        if ($name === '') {

            wp_safe_redirect(
                admin_url(
                    'admin.php?page=mn-mirajwoman-women-categories&added_error=1'
                )
            );

            exit;
        }

        $parent_term = get_term($parent, 'product_cat');

        if (
            !$parent_term
            ||
            is_wp_error($parent_term)
        ) {
            $parent = MN_MIRAJWOMAN_CATEGORY_ID;
        }

        wp_insert_term(
            $name,
            'product_cat',
            [
                'parent' => $parent,
            ]
        );

        wp_safe_redirect(
            admin_url(
                'admin.php?page=mn-mirajwoman-women-categories&added=1'
            )
        );

        exit;
    }


    /**
     * Backfill the isWoman flag on the most recent orders.
     */
    public function handle_backfill(): void {

        if (!is_user_logged_in()) {

            wp_safe_redirect(wp_login_url());
            exit;
        }

        if (
            !current_user_can('manage_miraj_woman')
        ) {

            wp_die('شما اجازهٔ این عملیات را ندارید.');
        }

        check_admin_referer('miraj_woman_backfill');

        $ids = wc_get_orders([
            'limit'   => MN_MIRAJWOMAN_ORDERS_LIMIT,
            'orderby' => 'date',
            'order'   => 'DESC',
            'return'  => 'ids',
        ]);

        foreach ($ids as $order_id) {

            $order = wc_get_order($order_id);

            if (!$order) {
                continue;
            }

            MN_MirajWoman_Orders::refresh_women_flag($order);
        }

        wp_safe_redirect(
            admin_url(
                'admin.php?page=mn-mirajwoman-orders&backfilled=1'
            )
        );

        exit;
    }


    /**
     * Diagnostic: show every recent order and why it does/doesn't
     * count as a women order.
     */
    private function render_debug(): void {

        $orders = wc_get_orders([
            'orderby' => 'date',
            'order'   => 'DESC',
            'limit'   => 20,
            'return'  => 'objects',
        ]);

        echo '<hr>';

        echo '<h2>تشخیص (Debug)</h2>';

        echo '<p>ریشه دسته‌بندی بانوان: ';
        echo esc_html(
            MN_MIRAJWOMAN_CATEGORY_ID
        );
        echo ' — ';
        $root = get_term(
            MN_MIRAJWOMAN_CATEGORY_ID,
            'product_cat'
        );

        echo $root && !is_wp_error($root)
            ? esc_html($root->name)
            : 'پیدا نشد';
        echo '</p>';

        $women_ids = MN_MirajWoman_Helper::women_category_ids();

        echo '<p>شناسه‌های دسته‌بانوان: ';
        echo esc_html(
            implode(', ', $women_ids)
        );
        echo '</p>';

        if (empty($orders)) {

            echo '<p>هیچ سفارشی وجود ندارد.</p>';

            return;
        }

        echo '<table class="widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>#</th>';
        echo '<th>وضعیت</th>';
        echo '<th>آیتم</th>';
        echo '<th>دسته‌های محصول</th>';
        echo '<th>فلگ isWoman</th>';
        echo '<th>طبقه بانوان؟</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($orders as $order) {

            $flag = $order->get_meta(
                MN_MIRAJWOMAN_IS_WOMAN_META,
                true
            );

            $flag_label = $flag === 'yes'
                ? '✅ بله'
                : ($flag === 'no' ? '❌ خیر' : '(خالی)');

            $items = $order->get_items('line_item');

            if (empty($items)) {

                echo '<tr>';
                echo '<td>' . esc_html('#' . $order->get_order_number()) . '</td>';
                echo '<td>' . esc_html($order->get_status()) . '</td>';
                echo '<td colspan="2">(بدون آیتم)</td>';
                echo '<td>' . esc_html($flag_label) . '</td>';
                echo '<td>-</td>';
                echo '</tr>';

                continue;
            }

            foreach ($items as $item) {

                $product_id = (int) $item->get_product_id();
                $variation_id = (int) $item->get_variation_id();

                $lookup = $variation_id ?: $product_id;

                $product = wc_get_product($lookup);

                $check_id = $product && $product->is_type('variation')
                    ? (int) $product->get_parent_id()
                    : $lookup;

                $cats = wp_get_post_terms(
                    $check_id,
                    'product_cat',
                    ['fields' => 'ids']
                );

                $categories = is_wp_error($cats) ? [] : $cats;

                $is_women = (bool) array_intersect(
                    array_map('intval', $categories),
                    $women_ids
                );

                echo '<tr>';
                echo '<td>' . esc_html('#' . $order->get_order_number()) . '</td>';
                echo '<td>' . esc_html($order->get_status()) . '</td>';
                echo '<td>' . esc_html($item->get_name()) . '</td>';
                echo '<td>' . esc_html(
                    $categories
                        ? implode(', ', $categories)
                        : '(هیچ)'
                ) . '</td>';
                echo '<td>' . esc_html($flag_label) . '</td>';
                echo '<td>' . ($is_women ? '✅ بله' : '❌ خیر') . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';

        echo '<p>نکته: اگر همه «❌ خیر» باشند، محصولات سفارش‌ها در دسته‌بندی ';
        echo esc_html(
            MN_MIRAJWOMAN_CATEGORY_ID
        );
        echo ' قرار ندارند.</p>';
    }


    public function products(): void {

        echo '<div class="wrap">';

        echo '<h1>محصولات بانوان</h1>';

        echo '<a class="page-title-action" href="' . esc_url(
            admin_url('post-new.php?post_type=product')
        ) . '">';
        echo 'افزودن محصول';
        echo '</a>';

        echo '<hr>';

        $query = new WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'tax_query'      => [
                [
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => MN_MirajWoman_Helper::women_category_ids(),
                    'operator'         => 'IN',
                    'include_children' => false,
                ],
            ],
        ]);

        $products = $query->posts;

        if (empty($products)) {

            echo '<p>';
            echo 'محصولی از بخش بانوان پیدا نشد.';
            echo '</p>';

            echo '</div>';

            return;
        }

        echo '<table class="widefat fixed striped">';

        echo '<thead>';
        echo '<tr>';
        echo '<th>تصویر</th>';
        echo '<th>شناسه</th>';
        echo '<th>نام محصول</th>';
        echo '<th>دسته‌بندی</th>';
        echo '<th>قیمت</th>';
        echo '<th>وضعیت</th>';
        echo '<th>عملیات</th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';

        foreach ($products as $product) {

            $id = (int) $product->ID;

            $product = wc_get_product($id);

            if (!$product) {
                continue;
            }

            $edit_url = admin_url(
                'post.php?post=' . $id . '&action=edit'
            );

            echo '<tr>';

            echo '<td>';
            echo $product->get_image('thumbnail');
            echo '</td>';

            echo '<td>' . esc_html('#' . $id) . '</td>';

            echo '<td>';
            echo '<strong>' . esc_html($product->get_name()) . '</strong>';
            echo '</td>';

            echo '<td>' . esc_html(
                $this->product_category_names($id)
            ) . '</td>';

            echo '<td>' . wp_kses_post(
                wc_price($product->get_price())
            ) . '</td>';

            echo '<td>' . esc_html(
                $product->get_status()
            ) . '</td>';

            echo '<td>';
            echo '<a class="button button-small" href="' .
                esc_url($edit_url) . '">ویرایش</a>';
            echo '</td>';

            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';

        echo '</div>';
    }


    /**
     * Quick view: uses WooCommerce's native order-preview AJAX.
     *
     * The response is built by WC_AJAX::get_order_details() which
     * requires the nonce action "woocommerce-preview-order".
     */
    private function render_quickview_assets(): void {

        $ajax_url = admin_url('admin-ajax.php');
        $nonce    = wp_create_nonce('woocommerce-preview-order');

        echo '<div class="mn-qv-overlay" id="mn-qv-overlay"></div>';
        echo '<div class="mn-qv-modal" id="mn-qv-modal" role="dialog"></div>';

        ?>
        <script>
        (function () {
            window.mnQV = {
                ajax: <?php echo wp_json_encode($ajax_url); ?>,
                action: 'woocommerce_get_order_details',
                nonce: <?php echo wp_json_encode($nonce); ?>
            };

            function esc(v) {
                var d = document.createElement('div');
                d.textContent = String(v == null ? '' : v);
                return d.innerHTML;
            }

            function close() {
                var m = document.getElementById('mn-qv-modal');
                var o = document.getElementById('mn-qv-overlay');
                if (m) { m.classList.remove('open'); }
                if (o) { o.classList.remove('open'); }
            }

            function open() {
                var m = document.getElementById('mn-qv-modal');
                var o = document.getElementById('mn-qv-overlay');
                if (m) { m.classList.add('open'); }
                if (o) { o.classList.add('open'); }
            }

            function render(d) {
                var box = document.getElementById('mn-qv-modal');
                if (!box) { return; }

                var items = (d.item_html && d.item_html !== '')
                    ? d.item_html
                    : '<p>آیتمی پیدا نشد.</p>';

                var html = '' +
                    '<div class="mn-qv-head">' +
                        '<h2>سفارش #' + esc(d.order_number) +
                            ' <span class="mn-qv-status">' + esc(d.status_name) + '</span></h2>' +
                        '<button type="button" class="mn-qv-close">&times;</button>' +
                    '</div>' +
                    '<div class="mn-qv-body">' +
                        '<div class="mn-qv-meta">' +
                            '<div><strong>پرداخت:</strong> ' + (d.payment_via || '-') + '</div>' +
                            '<div><strong>ارسال:</strong> ' + esc(d.shipping_via || '-') + '</div>' +
                        '</div>' +
                        '<div class="mn-qv-address"><strong>آدرس:</strong><br>' +
                            (d.formatted_billing_address || '-') + '</div>' +
                        '<div class="mn-qv-address"><strong>آدرس ارسال:</strong><br>' +
                            (d.formatted_shipping_address || '-') + '</div>' +
                        '<div class="mn-qv-items"><h3>اقلام سفارش</h3>' + items + '</div>' +
                    '</div>';

                box.innerHTML = html;

                var cb = box.querySelector('.mn-qv-close');
                if (cb) { cb.addEventListener('click', close); }

                open();
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.mn-quickview-open');
                if (!btn) { return; }

                var id = btn.getAttribute('data-order-id');
                var cfg = window.mnQV || {};

                var url = cfg.ajax +
                    '?action=' + encodeURIComponent(cfg.action) +
                    '&order_id=' + encodeURIComponent(id) +
                    '&security=' + encodeURIComponent(cfg.nonce);

                fetch(url)
                    .then(function (r) { return r.text(); })
                    .then(function (text) {
                        var res = null;
                        try { res = JSON.parse(text); } catch (err) { res = null; }

                        if (res && res.success) {
                            render(res.data);
                            return;
                        }

                        alert((res && res.data && res.data.message) ||
                            'خطا در دریافت سفارش' +
                            (res ? '' : ' (پاسخ نامعتبر: "' + text.slice(0, 200) + '")'));
                    })
                    .catch(function (err) {
                        alert('خطا در ارتباط با سرور: ' + (err && err.message ? err.message : 'نامشخص'));
                    });
            });

            document.addEventListener('click', function (e) {
                if (e.target.id === 'mn-qv-overlay') { close(); }
            });
        })();
        </script>
        <?php
    }


    private function product_category_names(
        int $product_id
    ): string {

        $terms = wp_get_post_terms(
            $product_id,
            'product_cat',
            ['fields' => 'names']
        );

        return is_wp_error($terms)
            ? ''
            : implode('، ', $terms);
    }


    public function categories(): void
    {
        
        if (
                !current_user_can('manage_miraj_woman')
            ) {
                wp_die(
                    'با عرض پوزش، شما اجازهٔ دسترسی به این برگه را ندارید.'
                );
            }
                
        $root_id = 1953;
    
        $root = get_term($root_id, 'product_cat');
    
        if (!$root || is_wp_error($root)) {
            echo '<div class="wrap">';
            echo '<h1>دسته‌بندی‌های بانوان</h1>';
            echo '<div class="notice notice-error"><p>';
            echo 'دسته‌بندی 1953 پیدا نشد.';
            echo '</p></div>';
            echo '</div>';
    
            return;
        }
    
        /*
         * همه category ها را می‌گیریم،
         * ولی بعداً فقط descendants واقعی 1953
         * را با parent chain انتخاب می‌کنیم.
         */
        $all_categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'number'     => 0,
        ]);
    
        if (is_wp_error($all_categories)) {
            $all_categories = [];
        }
    
        /*
         * همه ID ها را تبدیل به map می‌کنیم.
         */
        $categories_by_id = [];
    
        foreach ($all_categories as $category) {
            $categories_by_id[(int) $category->term_id] = $category;
        }
    
        /*
         * فقط دسته‌هایی که واقعاً زیر 1953 هستند.
         */
        $women_categories = [];
    
        foreach ($all_categories as $category) {
    
            $category_id = (int) $category->term_id;
    
            /*
             * خود 1953
             */
            if ($category_id === $root_id) {
                continue;
            }
    
            /*
             * Parent chain را دستی بررسی می‌کنیم.
             */
            $parent_id = (int) $category->parent;
    
            $is_women = false;
    
            $visited = [];
    
            while ($parent_id > 0) {
    
                /*
                 * جلوگیری از loop احتمالی taxonomy.
                 */
                if (isset($visited[$parent_id])) {
                    break;
                }
    
                $visited[$parent_id] = true;
    
                /*
                 * مستقیم یا غیرمستقیم زیر 1953 است.
                 */
                if ($parent_id === $root_id) {
                    $is_women = true;
                    break;
                }
    
                /*
                 * parent بعدی.
                 */
                if (
                    !isset(
                        $categories_by_id[$parent_id]
                    )
                ) {
                    break;
                }
    
                $parent_id = (int) (
                    $categories_by_id[$parent_id]->parent
                );
            }
    
            if ($is_women) {
                $women_categories[] = $category;
            }
        }
    
        /*
         * ساخت Tree.
         */
        $tree = [];
    
        foreach ($women_categories as $category) {
    
            $parent_id = (int) $category->parent;
    
            if (!isset($tree[$parent_id])) {
                $tree[$parent_id] = [];
            }
    
            $tree[$parent_id][] = $category;
        }
    
        echo '<div class="wrap">';
    
        echo '<h1>دسته‌بندی‌های بانوان</h1>';

        if (isset($_GET['added'])) {

            echo '<div class="notice notice-success"><p>';
            echo 'دسته‌بندی جدید با موفقیت افزوده شد.';
            echo '</p></div>';
        }

        if (isset($_GET['added_error'])) {

            echo '<div class="notice notice-error"><p>';
            echo 'افزودن دسته‌بندی ناموفق بود.';
            echo '</p></div>';
        }

        /*
         * افزودن دسته‌بندی.
         */
        echo '<form method="post" action="' . esc_url(
            admin_url('admin-post.php')
        ) . '" style="margin-bottom:18px;">';

        echo '<input type="hidden" name="action" ' .
            'value="miraj_woman_add_cat">';

        wp_nonce_field(
            'miraj_woman_add_cat',
            '_mn_cat_nonce'
        );

        echo '<h2>افزودن دسته‌بندی جدید</h2>';

        echo '<input type="text" name="name" placeholder="نام دسته‌بندی" ' .
            'required style="min-width:260px;">';

        echo ' ';

        echo '<select name="parent">';

        echo '<option value="' . esc_attr($root_id) . '" selected>';
        echo esc_html($root->name);
        echo ' (اصلی)';
        echo '</option>';

        foreach ($women_categories as $category) {

            echo '<option value="' . esc_attr($category->term_id) . '">';
            echo esc_html($category->name);
            echo '</option>';
        }

        echo '</select>';

        echo ' ';

        echo '<button type="submit" class="button button-primary">';
        echo 'افزودن';
        echo '</button>';

        echo '</form>';

        echo '<table class="widefat fixed striped">';
    
        echo '<thead>';
        echo '<tr>';
        echo '<th>دسته‌بندی</th>';
        echo '<th>تعداد محصولات</th>';
        echo '<th>عملیات</th>';
        echo '</tr>';
        echo '</thead>';
    
        echo '<tbody>';
    
        /*
         * Root
         */
        echo '<tr>';
    
        echo '<td>';
        echo '<strong>';
        echo esc_html($root->name);
        echo '</strong>';
        echo '</td>';
    
        echo '<td>';
        echo esc_html($root->count);
        echo '</td>';
    
        echo '<td>';
    
        echo '<a class="button button-small" href="' .
            esc_url(
                admin_url(
                    'term.php?taxonomy=product_cat&tag_ID=' . $root_id
                )
            ) .
            '">';
    
        echo 'ویرایش';
    
        echo '</a>';
    
        echo '</td>';
    
        echo '</tr>';
    
        /*
         * Children of 1953
         */
        if (isset($tree[$root_id])) {
    
            foreach ($tree[$root_id] as $category) {
    
                $this->render_category_row(
                    $category,
                    $tree,
                    1
                );
            }
        }
    
        echo '</tbody>';
    
        echo '</table>';
    
        echo '</div>';
    }
    
    private function render_category_row(
        WP_Term $category,
        array $tree,
        int $level = 1
    ): void {
    
        echo '<tr>';
    
        echo '<td>';
    
        echo '<span style="display:inline-block;padding-right:' .
            esc_attr($level * 25) .
            'px;">';
    
        if ($level > 0) {
            echo '↳ ';
        }
    
        echo esc_html($category->name);
    
        echo '</span>';
    
        echo '</td>';
    
        echo '<td>';
        echo esc_html($category->count);
        echo '</td>';
    
        echo '<td>';
    
        echo '<a class="button button-small" href="' .
            esc_url(
                admin_url(
                    'term.php?taxonomy=product_cat&tag_ID=' .
                    $category->term_id
                )
            ) .
            '">';
    
        echo 'ویرایش';
    
        echo '</a>';
    
        echo '</td>';
    
        echo '</tr>';
    
        /*
         * Recursive children.
         */
        if (isset($tree[$category->term_id])) {
    
            foreach (
                $tree[$category->term_id]
                as $child
            ) {
    
                $this->render_category_row(
                    $child,
                    $tree,
                    $level + 1
                );
            }
        }
    }
    
    /**
     * Load admin CSS.
     */
    public function enqueue_assets(): void
    {
        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return;
        }
    
        wp_enqueue_style(
            'mn-mirajwoman-admin',
            MN_MIRAJWOMAN_URL . 'assets/admin.css',
            [],
            MN_MIRAJWOMAN_VERSION
        );
    }
    
}
