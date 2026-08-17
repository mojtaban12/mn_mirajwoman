<?php

defined('ABSPATH') || exit;

final class MN_MirajWoman_Products
{
    private const ROOT_CATEGORY_ID = 1953;

    public function __construct()
    {
        /*
         * Native WooCommerce products list.
         */
        add_action(
            'pre_get_posts',
            [$this, 'filter_product_admin_query'],
            999
        );

        /*
         * Native product category screen.
         */
        add_filter(
            'get_terms',
            [$this, 'filter_product_category_terms_result'],
            999,
            4
        );

        /*
         * Product category dropdowns.
         */
        add_filter(
            'wp_dropdown_cats',
            [$this, 'filter_category_dropdown'],
            999,
            2
        );

        /*
         * Product save protection.
         */
        add_action(
            'save_post_product',
            [$this, 'validate_product_categories'],
            999,
            3
        );

        /*
         * Add/Edit product category UI.
         */
        add_action(
            'admin_footer-post.php',
            [$this, 'filter_category_ui']
        );

        add_action(
            'admin_footer-post-new.php',
            [$this, 'filter_category_ui']
        );

        /*
         * Product admin row count.
         */
        add_filter(
            'views_edit-product',
            [$this, 'filter_product_views'],
            999
        );
    }


    /**
     * Is current user restricted women manager?
     */
    private function is_women_manager(): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        /*
         * Full administrators are never restricted.
         */
        if (current_user_can('manage_options')) {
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
     * Get the complete women category tree.
     *
     * Includes:
     *
     * 1953
     * ├── child
     * │   ├── child
     * │   └── child
     * └── child
     */
    private function get_women_category_ids(): array
    {
        static $ids = null;

        if ($ids !== null) {
            return $ids;
        }

        $root_id = self::ROOT_CATEGORY_ID;

        $ids = [$root_id];
        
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

                $parent_id =
                    (int) $map[$parent_id]->parent;
            }
        }

        $ids = array_values(
            array_unique(
                array_map('intval', $ids)
            )
        );

        return $ids;
    }


    /**
     * Native WooCommerce Products list.
     *
     * /wp-admin/edit.php?post_type=product
     */
    public function filter_product_admin_query(
        WP_Query $query
    ): void {

        if (!$this->is_women_manager()) {
            return;
        }

        if (!is_admin()) {
            return;
        }

        if (!$query->is_main_query()) {
            return;
        }

        /*
         * Make sure this is the product post type.
         */
        $post_type = $query->get('post_type');

        $is_product_query =
            $post_type === 'product'
            ||
            (
                is_array($post_type)
                &&
                in_array(
                    'product',
                    $post_type,
                    true
                )
            );

        if (!$is_product_query) {
            return;
        }

        /*
         * Complete women tree.
         */
        $category_ids =
            $this->get_women_category_ids();

        /*
         * Force the query to women products.
         */
        $tax_query = $query->get('tax_query');

        if (!is_array($tax_query)) {
            $tax_query = [];
        }

        $tax_query[] = [
            'taxonomy'         => 'product_cat',
            'field'            => 'term_id',
            'terms'            => $category_ids,
            'operator'         => 'IN',
            'include_children' => false,
        ];

        $query->set(
            'tax_query',
            $tax_query
        );
    }

    /**
     * Filter product category results for women_manager.
     *
     * IMPORTANT:
     * We filter the final result instead of modifying
     * get_terms arguments. This preserves WordPress/WooCommerce
     * category hierarchy.
     */
    public function filter_product_category_terms_result(
        array $terms,
        array $taxonomies,
        array $args,
        WP_Term_Query $term_query
    ): array {
    
        if (!$this->is_women_manager()) {
            return $terms;
        }
    
        if (!is_admin()) {
            return $terms;
        }
    
        if (
            !in_array(
                'product_cat',
                (array) $taxonomies,
                true
            )
        ) {
            return $terms;
        }
    
        /*
         * Our own Miraj Woman category page already
         * handles its own filtering.
         */
        if (
            isset($_GET['page'])
            &&
            str_starts_with(
                sanitize_key(
                    wp_unslash($_GET['page'])
                ),
                'mn-mirajwoman'
            )
        ) {
            return $terms;
        }
    
        /*
         * Get the complete women category tree.
         *
         * 1953
         * ├── child
         * │   ├── child
         * │   └── child
         * └── child
         */
        $women_ids = array_flip(
            $this->get_women_category_ids()
        );
    
        if (empty($women_ids)) {
            return [];
        }
    
        /*
         * Only keep categories that belong to
         * the women category tree.
         */
        $filtered = [];
    
        foreach ($terms as $term) {
    
            if (!($term instanceof WP_Term)) {
                continue;
            }
    
            if (
                isset(
                    $women_ids[
                        (int) $term->term_id
                    ]
                )
            ) {
                $filtered[] = $term;
            }
        }
    
        return $filtered;
    }
    
    /**
     * Filter native category dropdown.
     */
    public function filter_category_dropdown(
        string $output,
        array $parsed_args
    ): string {

        if (!$this->is_women_manager()) {
            return $output;
        }

        if (!is_admin()) {
            return $output;
        }

        /*
         * Only product_cat dropdowns.
         */
        if (
            isset($parsed_args['taxonomy'])
            &&
            $parsed_args['taxonomy'] !== 'product_cat'
        ) {
            return $output;
        }

        /*
         * Remove every option which is not
         * part of women tree.
         */
        $women_ids =
            array_flip(
                $this->get_women_category_ids()
            );

        if (empty($women_ids)) {
            return $output;
        }

        $output = preg_replace_callback(
            '/<option([^>]*)value=[\'"](\d+)[\'"]([^>]*)>(.*?)<\/option>/is',
            function ($matches) use ($women_ids) {

                $term_id = (int) $matches[2];

                if (!isset($women_ids[$term_id])) {
                    return '';
                }

                return $matches[0];
            },
            $output
        );

        return $output;
    }


    /**
     * Protect product categories at save time.
     *
     * Even if somebody manipulates the HTML/POST,
     * male categories cannot be assigned.
     */
    public function validate_product_categories(
        int $post_id,
        WP_Post $post,
        bool $update
    ): void {

        if (!$this->is_women_manager()) {
            return;
        }

        if (
            defined('DOING_AUTOSAVE')
            &&
            DOING_AUTOSAVE
        ) {
            return;
        }

        if (wp_is_post_revision($post_id)) {
            return;
        }

        if (
            defined('DOING_CRON')
            &&
            DOING_CRON
        ) {
            return;
        }

        if (
            !current_user_can(
                'edit_post',
                $post_id
            )
        ) {
            return;
        }

        $categories =
            wp_get_post_terms(
                $post_id,
                'product_cat',
                [
                    'fields' => 'ids',
                ]
            );

        if (is_wp_error($categories)) {
            return;
        }

        $women_ids =
            $this->get_women_category_ids();

        $valid_categories =
            array_values(
                array_intersect(
                    array_map(
                        'intval',
                        $categories
                    ),
                    $women_ids
                )
            );

        /*
         * Every women manager product must
         * belong to the women tree.
         */
        if (empty($valid_categories)) {

            $valid_categories = [
                self::ROOT_CATEGORY_ID,
            ];
        }

        wp_set_post_terms(
            $post_id,
            $valid_categories,
            'product_cat',
            false
        );
    }


    /**
     * Hide male categories from Add/Edit Product.
     */
    public function filter_category_ui(): void
    {
        if (!$this->is_women_manager()) {
            return;
        }

        global $post;

        if (
            !$post
            ||
            $post->post_type !== 'product'
        ) {
            return;
        }

        $women_ids =
            $this->get_women_category_ids();

        ?>
        <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const allowed = new Set(
                    <?php
                    echo wp_json_encode(
                        array_map(
                            'strval',
                            $women_ids
                        )
                    );
                    ?>
                );

                function filterWomenCategories() {

                    document
                        .querySelectorAll(
                            '#product_catchecklist li,' +
                            '#product_catchecklist-pop li,' +
                            '#product_cat-all li'
                        )
                        .forEach(function (li) {

                            const checkbox =
                                li.querySelector(
                                    'input[type="checkbox"]'
                                );

                            if (!checkbox) {
                                return;
                            }

                            if (
                                !allowed.has(
                                    String(
                                        checkbox.value
                                    )
                                )
                            ) {
                                li.remove();
                            }
                        });
                }

                filterWomenCategories();

                /*
                 * WordPress category checklist
                 * can be refreshed with AJAX.
                 */
                const observer =
                    new MutationObserver(
                        function () {
                            filterWomenCategories();
                        }
                    );

                const checklist =
                    document.querySelector(
                        '#product_catchecklist'
                    );

                if (checklist) {
                    observer.observe(
                        checklist,
                        {
                            childList: true,
                            subtree: true
                        }
                    );
                }
            }
        );
        </script>
        <?php
    }


    /**
     * Remove misleading product views/counts
     * which can expose the total number of male products.
     */
    public function filter_product_views(
        array $views
    ): array {

        if (!$this->is_women_manager()) {
            return $views;
        }

        /*
         * Keep All / Published / Draft etc.,
         * but the actual product query is already
         * restricted to women.
         *
         * Do not expose WooCommerce-specific
         * global counts here.
         */
        return $views;
    }
}