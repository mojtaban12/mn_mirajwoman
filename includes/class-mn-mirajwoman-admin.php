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
            'admin_enqueue_scripts',
            [$this, 'enqueue_assets']
        );
    }


    public function register_menu(): void {

        if (
            !MN_MirajWoman_Helper::is_women_manager()
        ) {
            return;
        }

        /*
         * Main WooCommerce submenu.
         */
        add_submenu_page(
            'woocommerce',
            'معراج بانوان',
            'معراج بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman',
            [$this, 'dashboard']
        );

        /*
         * Pending orders.
         */
        add_submenu_page(
            'woocommerce',
            'سفارشات در انتظار بانوان',
            'سفارشات در انتظار',
            'manage_miraj_woman',
            'mn-mirajwoman-orders',
            [$this, 'pending_orders']
        );

        /*
         * Completed orders.
         */
        add_submenu_page(
            'woocommerce',
            'سفارشات تکمیل‌شده بانوان',
            'سفارشات تکمیل‌شده',
            'manage_miraj_woman',
            'mn-mirajwoman-completed',
            [$this, 'completed_orders']
        );

        /*
         * Women products.
         */
        add_submenu_page(
            'woocommerce',
            'محصولات بانوان',
            'محصولات بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman-products',
            [$this, 'products']
        );

        /*
         * Women categories.
         */
        add_submenu_page(
            'woocommerce',
            'دسته‌بندی‌های بانوان',
            'دسته‌بندی‌های بانوان',
            'manage_miraj_woman',
            'mn-mirajwoman-women-categories',
            [$this, 'categories']
        );
    }


    public function dashboard(): void {

        echo '<div class="wrap">';

        echo '<h1>معراج بانوان</h1>';

        echo '<p>';
        echo 'مدیریت سفارشات و محصولات بخش بانوان';
        echo '</p>';

        echo '</div>';
    }


    public function pending_orders(): void {

        echo '<div class="wrap">';

        echo '<h1>سفارشات در انتظار بانوان</h1>';

        echo '</div>';
    }


    public function completed_orders(): void {

        echo '<div class="wrap">';

        echo '<h1>سفارشات تکمیل‌شده بانوان</h1>';

        echo '</div>';
    }


    public function products(): void {

        echo '<div class="wrap">';

        echo '<h1>محصولات بانوان</h1>';

        echo '</div>';
    }


    public function categories(): void
    {
        echo '<div class="notice notice-success">';
        echo '<p>MN MIRAJ WOMAN CATEGORIES CALLBACK</p>';
        echo '</div>';
        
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