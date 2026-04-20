<?php
include_once "logic/functions-utils.php";
include_once "logic/functions-dresses.php";
include_once "logic/functions-cli.php";

include_once "logic/scraper.php";
include_once "logic/functions-api.php";

/**
 * Check if a collection term has "Is Draft" field enabled
 * 
 * @param int|object $term Term ID or term object
 * @return bool True if collection is a draft, false otherwise
 */
function is_collection_draft($term)
{
    // Check if ACF is available
    if (!function_exists('get_field')) {
        return false;
    }

    if (is_object($term)) {
        $term_id = $term->term_id;
        $term_obj = $term;
    } else {
        $term_id = $term;
        $term_obj = get_term($term_id, 'dress_collections');
        if (is_wp_error($term_obj) || !$term_obj) {
            return false;
        }
    }

    // Try raw term meta first (ACF often saves as '1' or 1)
    $is_draft = get_term_meta($term_id, 'is_draft', true);
    if ($is_draft === '' || $is_draft === false) {
        $is_draft = get_term_meta($term_id, 'Is Draft', true);
    }
    
    if ($is_draft === true || $is_draft === 1 || $is_draft === '1') {
        return true;
    }

    // ACF get_field (different contexts)
    if (function_exists('get_field')) {
        $is_draft = get_field('is_draft', $term_obj);
        if (empty($is_draft)) {
            $is_draft = get_field('Is Draft', $term_obj);
        }
        if (empty($is_draft)) {
            $is_draft = get_field('is_draft', 'dress_collections_' . $term_id);
        }
        if (empty($is_draft)) {
            $is_draft = get_field('Is Draft', 'dress_collections_' . $term_id);
        }
        if (empty($is_draft)) {
            $is_draft = get_field('is_draft', $term_id);
        }
        if (empty($is_draft)) {
            $is_draft = get_field('Is Draft', $term_id);
        }
        if ($is_draft === true || $is_draft === 1 || $is_draft === '1' || $is_draft === array(1)) {
            return true;
        }
    }

    return false;
}

/**
 * Get all draft collection term IDs (dresses in these collections are hidden on homepage, search, archives).
 * Detection: term meta is_draft/Is Draft (1 or '1'), ACF field is_draft/Is Draft, then theme mod/constant override.
 * To force-exclude a collection by slug (e.g. when ACF is not set): in wp-config.php add:
 *   define('RICCA_DRAFT_COLLECTION_SLUGS', 'sincerely-yours');
 * Or comma-separated: define('RICCA_DRAFT_COLLECTION_SLUGS', 'sincerely-yours,other-slug');
 *
 * @return array Array of term IDs for draft collections
 */
function get_draft_collection_term_ids()
{
    static $draft_term_ids = null;

    if ($draft_term_ids !== null) {
        return $draft_term_ids;
    }

    $draft_term_ids = array();

    if (!taxonomy_exists('dress_collections')) {
        return $draft_term_ids;
    }

    try {
        // Try get_terms with meta_query (term meta can be stored as 1, '1', or true)
        foreach (array('is_draft', 'Is Draft') as $meta_key) {
            $draft_collections = get_terms([
                'taxonomy'   => 'dress_collections',
                'hide_empty' => false,
                'meta_query' => [
                    [
                        'key'     => $meta_key,
                        'value'   => array(1, '1'),
                        'compare' => 'IN',
                    ]
                ],
                'fields' => 'ids'
            ]);
            if (!is_wp_error($draft_collections) && !empty($draft_collections)) {
                $draft_term_ids = array_unique(array_merge($draft_term_ids, $draft_collections));
                break;
            }
        }

        // Fallback: check every term via is_collection_draft (term meta + ACF)
        if (empty($draft_term_ids)) {
            $all_terms = get_terms(array(
                'taxonomy'   => 'dress_collections',
                'hide_empty' => false,
            ));
            if (!is_wp_error($all_terms) && !empty($all_terms) && is_array($all_terms)) {
                foreach ($all_terms as $term) {
                    if (isset($term->term_id) && is_collection_draft($term)) {
                        $draft_term_ids[] = $term->term_id;
                    }
                }
            }
        }

        // Allow theme/plugin to force-add draft collection slugs (e.g. when ACF not set)
        $force_slugs = get_theme_mod('ricca_draft_collection_slugs', array());
        if (defined('RICCA_DRAFT_COLLECTION_SLUGS') && RICCA_DRAFT_COLLECTION_SLUGS !== '') {
            $from_constant = is_array(RICCA_DRAFT_COLLECTION_SLUGS)
                ? RICCA_DRAFT_COLLECTION_SLUGS
                : array_filter(array_map('trim', explode(',', (string) RICCA_DRAFT_COLLECTION_SLUGS)));
            $force_slugs = array_merge((array) $force_slugs, $from_constant);
        }
        if (is_string($force_slugs)) {
            $force_slugs = array_filter(array_map('trim', explode(',', $force_slugs)));
        }
        if (!empty($force_slugs)) {
            foreach ($force_slugs as $slug) {
                $t = get_term_by('slug', $slug, 'dress_collections');
                if ($t && !in_array($t->term_id, $draft_term_ids, true)) {
                    $draft_term_ids[] = $t->term_id;
                }
            }
        }
        $draft_term_ids = array_values(array_unique($draft_term_ids));
        $draft_term_ids = apply_filters('ricca_draft_collection_term_ids', $draft_term_ids);
    } catch (Exception $e) {
        // If there's any error, return empty array to prevent breaking the site
        error_log('Error in get_draft_collection_term_ids: ' . $e->getMessage());
        return array();
    }

    return $draft_term_ids;
}

// Add styles and scripts

add_action('wp_enqueue_scripts', 'ricca_enqueue_scripts', 20);
function ricca_enqueue_scripts()
{
//    wp_enqueue_style('style', get_stylesheet_directory_uri() . '/css/main.css', '1.2', true);
    // wp_enqueue_style( 'slick-lightbox-css', get_stylesheet_directory_uri() . '/css/slick-lightbox.css', '1.0', false );
    wp_enqueue_style('theme_style', get_stylesheet_directory_uri() . '/style.css', '1.1', false);
    wp_enqueue_style('swipercss', get_stylesheet_directory_uri() . '/css/swiper-bundle.min.css', '1.1', false);
    if (is_search()) {
        wp_enqueue_style('ricca-search-results', get_stylesheet_directory_uri() . '/css/search-results.css', array('theme_style'), '1.0', false);
    }
    wp_enqueue_script('modernizr', get_stylesheet_directory_uri() . '/js/modernizr-2.8.3.min.js', false);
    wp_enqueue_script('external', get_stylesheet_directory_uri() . '/js/external.js', false);
    wp_enqueue_script('script', get_stylesheet_directory_uri() . '/js/main.js', array('jquery'), '1.1', false);
    wp_enqueue_script('flatpickr', get_stylesheet_directory_uri() . '/js/flatpickr.min.js', array('jquery'), '1.1', false);
    // wp_enqueue_script('popup', get_stylesheet_directory_uri() . '/js/jquery.magnific-popup.min.js', array( 'jquery'), '1.0', true );
    // wp_enqueue_script('viewportchecker', get_stylesheet_directory_uri() . '/js/jquery.viewportchecker.min.js', array( 'jquery'), '1.0', true );
    wp_enqueue_script('jquery', get_stylesheet_directory_uri() . '/js/jquery.min.js', [], '1.0', true);
    wp_enqueue_script('jquery-migrate', get_stylesheet_directory_uri() . '/js/jquery-migrate.min.js', array('jquery'), '1.0', true);
//    wp_enqueue_script('slick', get_stylesheet_directory_uri() . '/js/slick.min.js', array('jquery'), '1.0', true);
    wp_enqueue_script('swiperjs', get_stylesheet_directory_uri() . '/js/swiper-bundle.min.js', array('jquery'), '1.0', true);
    // wp_enqueue_script('slick-lightbox', get_stylesheet_directory_uri() . '/js/slick-lightbox.js', array( 'jquery'), '1.0', true );
    // wp_enqueue_script('inputmask', get_stylesheet_directory_uri() . '/js/jquery.inputmask.bundle.min.js', array( 'jquery'), '1.0', true );
    // wp_enqueue_script('theme', get_stylesheet_directory_uri() . '/js/theme-script.js', array( 'jquery'), '1.0', true );
}

function get_image_field($key, $size = "xxl")
{
    if (empty($size)) {
        return get_field($key);
    }
    $value = get_field($key);
    $attachment_id = attachment_url_to_postid($value);
    $thumb_value = wp_get_attachment_image($attachment_id, $size);
    return $thumb_value;
}

// Add custom fields to menu items
function custom_menu_item_custom_fields($id, $item, $depth, $args)
{
    ?>
    <p class="field-custom description description-wide">
        <label for="edit-menu-item-custom-before-<?php echo $item->ID; ?>">
            Content Before<br>
            <input type="text" id="edit-menu-item-custom-before-<?php echo $item->ID; ?>"
                   class="widefat code edit-menu-item-custom" name="menu-item-custom-before[<?php echo $item->ID; ?>]"
                   value="<?php echo esc_attr($item->custom_before); ?>"/>
        </label>
    </p>
    <p class="field-custom description description-wide">
        <label for="edit-menu-item-custom-after-<?php echo $item->ID; ?>">
            Content After<br>
            <input type="text" id="edit-menu-item-custom-after-<?php echo $item->ID; ?>"
                   class="widefat code edit-menu-item-custom" name="menu-item-custom-after[<?php echo $item->ID; ?>]"
                   value="<?php echo esc_attr($item->custom_after); ?>"/>
        </label>
    </p>
    <?php
}

add_action('wp_nav_menu_item_custom_fields', 'custom_menu_item_custom_fields', 10, 4);

// Save custom field values
function nav_update($menu_id, $menu_item_db_id, $args)
{
    if (isset($_REQUEST['menu-item-custom-before'])) {
        $custom_before = $_REQUEST['menu-item-custom-before'][$menu_item_db_id];
        update_post_meta($menu_item_db_id, '_menu_item_custom_before', $custom_before);
    }
    if (isset($_REQUEST['menu-item-custom-after'])) {
        $custom_after = $_REQUEST['menu-item-custom-after'][$menu_item_db_id];
        update_post_meta($menu_item_db_id, '_menu_item_custom_after', $custom_after);
    }
}

add_action('wp_update_nav_menu_item', 'nav_update', 10, 3);

// Load custom field values
function nav_setup($menu_item)
{
    $menu_item->custom_before = get_post_meta($menu_item->ID, '_menu_item_custom_before', true);
    $menu_item->custom_after = get_post_meta($menu_item->ID, '_menu_item_custom_after', true);
    return $menu_item;
}

add_filter('wp_setup_nav_menu_item', 'nav_setup');

function add_custom_content_to_menu_items($items, $args)
{
    foreach ($items as &$item) {
        $custom_before = get_post_meta($item->ID, '_menu_item_custom_before', true);
        $custom_after = get_post_meta($item->ID, '_menu_item_custom_after', true);

        if (!empty($custom_before) || !empty($custom_after)) {
            $item->title = '<span class="menu-item-custom-content menu-item-custom-content--before">' . $custom_before . '</span><span class="menu-item-title-text">' . $item->title . '</span><span class=menu-item-custom-content menu-item-custom-content--after>' . $custom_after . '</span>';
        }
    }
    return $items;
}

function twenty_twenty_one_get_icon_svg($group, $icon, $size = 24)
{
    return "";
}

if (!function_exists('archive_posts_navigation')) {
    /**
     * Print the next and previous posts navigation.
     *
     * @return void
     * @since 1.0.0
     *
     */
    function archive_posts_navigation()
    {
        $post_type = get_post_type_object(get_post_type());
        $post_type_name = '';
        if (
            is_object($post_type) &&
            property_exists($post_type, 'labels') &&
            is_object($post_type->labels) &&
            property_exists($post_type->labels, 'name')
        ) {
            $post_type_name = $post_type->labels->name;
        }

        the_posts_pagination(
            array(
                /* translators: There is a space after page. */
                'before_page_number' => "",
                'mid_size' => 2,
                'prev_text' => sprintf(
                    '%s <span class="nav-prev-text">%s</span>',
                    is_rtl() ? twenty_twenty_one_get_icon_svg('ui', 'arrow_right') : twenty_twenty_one_get_icon_svg('ui', 'arrow_left'),
                    sprintf(
                        esc_html__('Newer %s', 'twentytwentyone'),
                        '<span class="nav-short">' . esc_html($post_type_name) . '</span>'
                    )
                ),
                'next_text' => sprintf(
                    '<span class="nav-next-text">%s</span> %s',
                    sprintf(
                    /* translators: %s: The post-type name. */
                        esc_html__('Older %s', 'twentytwentyone'),
                        '<span class="nav-short">' . esc_html($post_type_name) . '</span>'
                    ),
                    is_rtl() ? twenty_twenty_one_get_icon_svg('ui', 'arrow_left') : twenty_twenty_one_get_icon_svg('ui', 'arrow_right')
                ),
            )
        );
    }
}
add_filter('wp_nav_menu_objects', 'add_custom_content_to_menu_items', 10, 2);

// Register Menu
add_action('after_setup_theme', function () {
    register_nav_menus([
        'main_menu' => 'Main menu',
        'footer_menu' => 'Footer general menu',
        'social_menu' => 'Social Menu',
        'footer_collections' => 'Footer Collections',
        'footer_info' => 'Footer Info',
        'footer_menu_cats' => 'Footer categories menu'
    ]);
    add_custom_image_sizes();
});
function get_dresses_grouped_by_collection_type_sku()
{
    $taxonomy = 'dress_collections'; // this is the name of the taxonomy
// Custom sorting function to sort dresses by the number parsed from the post name
    function sort_dresses_by_number($a, $b)
    {
        $a_sku = get_field("sku", $a->ID);
        $b_sku = get_field("sku", $b->ID);
        $number_a = get_number_from_post_name($a_sku);
//        var_dump($a->post_title . " -> " . $number_a);
        $a->post_new_order = $number_a;
        $number_b = get_number_from_post_name($b_sku);
//        var_dump($b->post_title . " -> " . $number_b);
        $b->post_new_order = $number_b;
        return $number_a - $number_b;
    }

// Helper function to parse the number from the post name
    function get_number_from_post_name($post_name)
    {
        // Using a range to match 19-26
        $pattern = "/(?:1[89]|2[0-6])-(\d+)(?=[\D]*|$)/";

        preg_match($pattern, $post_name, $matches);

        return isset($matches[1]) ? (int)$matches[1] : 0;
    }

    $terms = get_terms($taxonomy);
    // Exclude draft collections so they never appear in grouped results
    $draft_term_ids = get_draft_collection_term_ids();
    if (!empty($draft_term_ids) && !empty($terms) && is_array($terms)) {
        $terms = array_filter($terms, function ($t) use ($draft_term_ids) {
            return !in_array($t->term_id, $draft_term_ids, true);
        });
    }
    if (empty($terms)) {
        return array();
    }
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1, // Retrieves all posts
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'slug',
                'terms' => wp_list_pluck($terms, 'slug')
            ),
        ),
    );

    $dresses = get_posts($args);
    $grouped_dresses = array();

    foreach ($dresses as $dress) {
        $collection_type = wp_get_post_terms($dress->ID, 'dress_collections', array('fields' => 'ids'));
        if (!empty($collection_type)) {
            $collection_type = $collection_type[0];
            if (!empty($draft_term_ids) && in_array($collection_type, $draft_term_ids, true)) {
                continue;
            }
            if (!isset($grouped_dresses[$collection_type])) {
                $grouped_dresses[$collection_type] = array();
            }

            $grouped_dresses[$collection_type][] = $dress;
        }
    }
    // Sort each group based on the number parsed from the post name
    foreach ($grouped_dresses as &$group) {
        usort($group, 'sort_dresses_by_number');
    }

    return $grouped_dresses;
}

function get_dresses_grouped_by_collection_type()
{
    $taxonomy = 'dress_collections'; // this is the name of the taxonomy
// Custom sorting function to sort dresses by the number parsed from the post name
    function sort_dresses_by_number($a, $b)
    {
        $number_a = get_number_from_post_name($a->post_title);

//        var_dump($a->post_title . " -> " . $number_a);
        $a->post_new_order = $number_a;
        $number_b = get_number_from_post_name($b->post_title);
//        var_dump($b->post_title . " -> " . $number_b);
        $b->post_new_order = $number_b;
        return $number_a - $number_b;
    }

// Helper function to parse the number from the post name
    function get_number_from_post_name($post_name)
    {
        /**
         * Enhanced pattern to handle various dress identifier formats, including:
         * - "YL 26-011"
         * - "25-V-018"
         * - "Evening dress 23-V-014"
         * - "Summer Collection 30-X-123"
         *
         * This regex does the following:
         * - Matches a two-digit year starting from 19 upwards.
         * - Optionally matches a hyphen followed by a single uppercase letter.
         * - Captures the numerical part following the pattern.
         * - Ensures that the pattern can appear anywhere within the string.
         */
        $pattern = "/\b(?:1[9]|[2-9]\d)(?:-[A-Z])?-(\d+)\b/i";

        preg_match($pattern, $post_name, $matches);

        return isset($matches[1]) ? (int)$matches[1] : 0;
    }

    $terms = get_terms($taxonomy);
    // Exclude draft collections so they never appear in grouped results
    $draft_term_ids = get_draft_collection_term_ids();
    if (!empty($draft_term_ids) && !empty($terms) && is_array($terms)) {
        $terms = array_filter($terms, function ($t) use ($draft_term_ids) {
            return !in_array($t->term_id, $draft_term_ids, true);
        });
    }
    if (empty($terms)) {
        return array();
    }
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1, // Retrieves all posts
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'slug',
                'terms' => wp_list_pluck($terms, 'slug')
            ),
        ),
    );

    $dresses = get_posts($args);
    $grouped_dresses = array();

    foreach ($dresses as $dress) {
        $collection_type = wp_get_post_terms($dress->ID, 'dress_collections', array('fields' => 'ids'));
        if (!empty($collection_type)) {
            $collection_type = $collection_type[0];
            if (!empty($draft_term_ids) && in_array($collection_type, $draft_term_ids, true)) {
                continue;
            }
            if (!isset($grouped_dresses[$collection_type])) {
                $grouped_dresses[$collection_type] = array();
            }

            $grouped_dresses[$collection_type][] = $dress;
        }
    }
    // Sort each group based on the number parsed from the post name
    foreach ($grouped_dresses as &$group) {
        usort($group, 'sort_dresses_by_number');
    }

    return $grouped_dresses;
}

/**
 * Rebuilds meta "order" for all dresses, grouped by collection, sorted by number parsed from SKU (see get_dresses_grouped_by_collection_type_sku).
 *
 * @return int Number of dress posts updated
 */
function update_dresses_order_sku()
{
    $grouped_dresses = get_dresses_grouped_by_collection_type_sku();
    if (empty($grouped_dresses)) {
        return 0;
    }
    $updated = 0;
    foreach ($grouped_dresses as $term_id => $dresses) {
        foreach ($dresses as $dress) {
            if (!isset($dress->post_new_order)) {
                continue;
            }
            update_post_meta($dress->ID, 'order', (int) $dress->post_new_order);
            $updated++;
        }
    }
    return $updated;
}

/**
 * Rebuilds meta "order" for all dresses, grouped by collection, sorted by number parsed from post title (see get_dresses_grouped_by_collection_type).
 *
 * @return int Number of dress posts updated
 */
function update_dresses_order()
{
    $grouped_dresses = get_dresses_grouped_by_collection_type();
    if (empty($grouped_dresses)) {
        return 0;
    }
    $updated = 0;
    foreach ($grouped_dresses as $term_id => $dresses) {
        foreach ($dresses as $dress) {
            if (!isset($dress->post_new_order)) {
                continue;
            }
            update_post_meta($dress->ID, 'order', (int) $dress->post_new_order);
            $updated++;
        }
    }
    return $updated;
}


// The callback function to handle the request

add_filter('wpcf7_form_elements', function ($content) {
    $content = preg_replace('/<(span).*?class="\s*(?:.*\s)?wpcf7-form-control-wrap(?:\s[^"]+)?\s*"[^\>]*>(.*)<\/\1>/i', '\2', $content);

    if (str_contains($content, 'aria-required="true"')) {
        $content = str_replace('aria-required="true"', 'aria-required="true" required', $content);
    }
    return $content;
});
// Register the custom endpoint for creating a ter
// Register the custom endpoint for creating a ter
add_theme_support('post-thumbnails'); // Enable featured images for all post types

function set_copy_options()
{
    update_option('dbem_credits', false);
}

add_action('init', 'set_copy_options');

function add_page_slug_body_class($classes)
{
    global $post;

    if (isset($post)) {
        // $classes[] =  $post->post_name;
        array_unshift($classes, $post->post_name); // using array_unshift will insert the data at index 0
    }
    return $classes;
}

add_filter('body_class', 'add_page_slug_body_class');
function get_adjacent_post_by_meta($direction = 'next', $taxonomy = 'category', $meta_key = '', $post_type = 'dresses', $current_post_id = 0)
{
    global $wpdb;

    $operator = ($direction === 'next') ? ' > ' : '<';
    $order = ($direction === 'next') ? 'ASC' : 'DESC';

    if (!$current_post_id) {
        $current_post_id = get_the_ID();
    }

    // Get the current post's term ids for the given taxonomy
    $term_ids = wp_get_object_terms($current_post_id, $taxonomy, array('fields' => 'ids'));

    if (!empty($term_ids) && !is_wp_error($term_ids)) {
        $query = "
            SELECT p.ID FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id)
            INNER JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id)
            WHERE tr.term_taxonomy_id IN (" . implode(',', $term_ids) . ")
            AND p.post_type = '{$post_type}'
            AND p.post_status = 'publish'
            AND pm.meta_key = '{$meta_key}'
            AND CAST(pm.meta_value AS SIGNED) {$operator} (SELECT CAST(meta_value AS SIGNED) FROM {$wpdb->postmeta} WHERE post_id = {$current_post_id} AND meta_key = '{$meta_key}')
            GROUP BY p.ID
            ORDER BY CAST(pm.meta_value AS SIGNED) {$order}, p.post_date {$order}
            LIMIT 1;
        ";
        // var_dump($query);
        $result = $wpdb->get_var($query);

        if ($result) {
            return get_post($result);
        }
    }

    return null;
}

function add_custom_image_sizes()
{
    // Add your custom image sizes here
    add_image_size('thumbnail', 600); // Example: 300x300px, aspect ratio preserved
    add_image_size('medium', 1500);
    add_image_size('large', 2000);
    add_image_size('xlarge', 3000);
    add_image_size('xxl', 4000, 4000, false);
}


function modifyImageSrcsetAttribute($sources, $size_array, $image_src, $image_meta, $attachment_id)
{
    if (is_singular('dresses')) {
        if (isset($sources['2000']['url'])) {
            $sources['1024']['url'] = $sources['2000']['url'];
            $sources['1366']['url'] = $sources['2000']['url'];
        }
    }
    return $sources;
    /*  $imageSizes = array(
          'thumbnail',
          'medium',
          'large',
          'xlarge',
          'xxl'
      );

      // get the date based directory structure of the image file
      $imagePath = explode('/', $image_meta['file']);
      array_pop($imagePath);

      // build the full URL of the image without calling wp_get_attachment_image_src again and again...
      $imagePath = sprintf(
          '%s/%s',
          wp_get_upload_dir()['baseurl'],
          implode('/', $imagePath)
      );

      $sources = array();
      foreach ($imageSizes as $imageSize) {
          if (!$image_meta['sizes'][$imageSize]) {
              continue;
          }

          if ($sources[$image_meta['sizes'][$imageSize]['width']]) {
              continue;
          }

          $sources[$image_meta['sizes'][$imageSize]['width']] = array(
              'url' => sprintf(
                  '%s/%s',
                  $imagePath,
                  $image_meta['sizes'][$imageSize]['file']
              ),
              'descriptor' => 'w',
              'value' => $image_meta['sizes'][$imageSize]['width']
          );
      }

      return $sources;*/
}

add_filter('wp_calculate_image_srcset', 'modifyImageSrcsetAttribute', 1000, 5);

function add_additional_class_on_li($classes, $item, $args)
{
    if (@$args->add_li_class) {
        $classes[] = $args->add_li_class;
    }
    return $classes;
}

add_filter('nav_menu_css_class', 'add_additional_class_on_li', 1, 3);

// Add custom post types
// add_action( 'init', 'register_post_types' );
// function register_post_types() {
// 	// Country
// 	$country_labels = array(
// 		'name'               => _x('Страны', 'post type general name'),
// 		'singular_name'      => _x('Страна', 'post type singular name'),
// 		'add_new'            => _x('Добавить', ''),
// 		'add_new_item'       => __('Добавить'),
// 		'edit_item'          => __('Редактировать'),
// 		'new_item'           => __('Новая страна'),
// 		'view_item'          => __('Смотреть'),
// 		'search_items'       => __('Найти'),
// 		'not_found'          => __('Не найдено'),
// 		'not_found_in_trash' => __('Пусто'),
// 		'parent_item_colon'  => ''
// 	);

// 	$country_args = array(
// 		'labels'             => $country_labels,
// 		'public'             => true,
// 		'has_archive'        => true,
// 		'publicly_queryable' => true,
// 		'show_ui'            => true,
// 		'rewrite'            => true,
// 		'query_var'          => true,
// 		'capability_type'    => 'post',
// 		'hierarchical'       => false,
// 		'_builtin'           => false,
// 		'rewrite'            => array('slug' => 'countries', 'with_front' => true),
// 		'show_in_nav_menus'  => false,
// 		'menu_position'      => 20,
// 		'menu_icon'          => 'dashicons-admin-page',
// 		'supports'           => array(
// 			'title',
// 			'editor',
// 			'thumbnail'
// 		)
// 	);
// 	register_post_type('countries', $country_args);

// 	// Country
//
//$dress_labels = array(
//    'name' => _x('Dresses', 'post type general name'),
//    'singular_name' => _x('Dress', 'post type singular name'),
//    'add_new' => _x('Add', ''),
//    'add_new_item' => __('Добавить'),
//    'edit_item' => __('Редактировать'),
//    'new_item' => __('Новое'),
//    'view_item' => __('Смотреть'),
//    'search_items' => __('Найти'),
//    'not_found' => __('Не найдено'),
//    'not_found_in_trash' => __('Пусто'),
//    'parent_item_colon' => ''
//);
//
//$dress_args = array(
//    'labels' => $dress_labels,
//    'public' => true,
//    'has_archive' => false,
//    'publicly_queryable' => true,
//    'show_ui' => true,
//    'query_var' => true,
//    'capability_type' => 'post',
//    'hierarchical' => false,
//    '_builtin' => false,
//    'rewrite' => array('slug' => 'dresses', 'with_front' => true),
//    'show_in_nav_menus' => false,
//    'menu_position' => 20,
//    'menu_icon' => 'dashicons-admin-page',
//    'supports' => array(
//        'title',
//        'editor',
//        'thumbnail'
//    )
//);
//register_post_type('dresses', $dress_args);

// 	// Exchange Rates
// 	$exchange_labels = array(
// 		'name'               => _x('Курс валют', 'post type general name'),
// 		'singular_name'      => _x('Курс валют', 'post type singular name'),
// 		'add_new'            => _x('Добавить', ''),
// 		'add_new_item'       => __('Добавить'),
// 		'edit_item'          => __('Редактировать'),
// 		'new_item'           => __('Новое'),
// 		'view_item'          => __('Смотреть'),
// 		'search_items'       => __('Найти'),
// 		'not_found'          => __('Не найдено'),
// 		'not_found_in_trash' => __('Пусто'),
// 		'parent_item_colon'  => ''
// 	);

// 	$exchange_args = array(
// 		'labels'             => $exchange_labels,
// 		'public'             => true,
// 		'has_archive'        => false,
// 		'publicly_queryable' => true,
// 		'show_ui'            => true,
// 		'rewrite'            => true,
// 		'query_var'          => true,
// 		'capability_type'    => 'post',
// 		'hierarchical'       => false,
// 		'_builtin'           => false,
// 		'rewrite'            => array('slug' => 'exchange', 'with_front' => true),
// 		'show_in_nav_menus'  => false,
// 		'menu_position'      => 20,
// 		'menu_icon'          => 'dashicons-admin-page',
// 		'supports'           => array(
// 			'title'
// 		)
// 	);
// 	register_post_type('exchange', $exchange_args);

// 	flush_rewrite_rules();
// }

add_action('init', 'register_taxonomies', 0);
function register_taxonomies()
{

// 	$collections = array(
// 		'name'              => _x('Коллекции', 'taxonomy general name'),
// 		'singular_name'     => _x('Коллекция', 'taxonomy singular name'),
// 		'search_items'      => __('Поиск'),
// 		'all_items'         => __('Всё'),
// 		'parent_item'       => __('Parent'),
// 		'parent_item_colon' => __('Parent:'),
// 		'edit_item'         => __('Редакттировать'),
// 		'update_item'       => __('Обновить'),
// 		'add_new_item'      => __('Add new'),
// 		'new_item_name'     => __('New category name'),
// 	);

// 	register_taxonomy('collections', array('dresses'), array(
// 		'hierarchical' => true,
// 		'labels'       => $collections,
// 		'show_ui'      => true,
// 		'query_var'    => true,
// 		'rewrite'      => array('slug' => 'collections'),
// 	));

// 	$types = array(
//         'name'              => _x('Тип платья', 'taxonomy general name'),
//         'singular_name'     => _x('Тип платья', 'taxonomy singular name'),
//         'search_items'      => __('Поиск'),
//         'all_items'         => __('Всё'),
//         'parent_item'       => __('Parent'),
//         'parent_item_colon' => __('Parent:'),
//         'edit_item'         => __('Редакттировать'),
//         'update_item'       => __('Обновить'),
//         'add_new_item'      => __('Add new'),
//         'new_item_name'     => __('New category name'),
//     );

//     register_taxonomy('type', array('dresses'), array(
//         'hierarchical' => true,
//         'labels'       => $types,
//         'show_ui'      => true,
//         'query_var'    => true,
//         'rewrite'      => array('slug' => 'type'),
//     ));

//     $sale = array(
//         'name'              => _x('Sale', 'taxonomy general name'),
//         'singular_name'     => _x('Sale', 'taxonomy singular name'),
//         'search_items'      => __('Поиск'),
//         'all_items'         => __('Всё'),
//         'parent_item'       => __('Parent'),
//         'parent_item_colon' => __('Parent:'),
//         'edit_item'         => __('Редакттировать'),
//         'update_item'       => __('Обновить'),
//         'add_new_item'      => __('Add new'),
//         'new_item_name'     => __('New category name'),
//     );

//     register_taxonomy('sale', array('dresses'), array(
//         'hierarchical' => true,
//         'labels'       => $sale,
//         'show_ui'      => true,
//         'query_var'    => true,
//         'rewrite'      => array('slug' => 'sale'),
//     ));

//     $silhouette = array(
//        'name'              => _x('Силуэт', 'taxonomy general name'),
//        'singular_name'     => _x('Силуэт', 'taxonomy singular name'),
//        'search_items'      => __('Поиск'),
//        'all_items'         => __('Всё'),
//        'parent_item'       => __('Parent'),
//        'parent_item_colon' => __('Parent:'),
//        'edit_item'         => __('Редакттировать'),
//        'update_item'       => __('Обновить'),
//        'add_new_item'      => __('Add new'),
//        'new_item_name'     => __('New category name'),
//    );

//    register_taxonomy('silhouette', array('dresses'), array(
//        'hierarchical' => true,
//        'labels'       => $silhouette,
//        'show_ui'      => true,
//        'query_var'    => true,
//        'rewrite'      => array('slug' => 'silhouette'),
//    ));

}

if (function_exists('register_sidebar')) {
    register_sidebar(array(
        'name' => __('Dresses filter', ''),
        'id' => 'filter_taxonomy',
        'description' => '',
        'class' => '',
        'before_widget' => '',
        'after_widget' => '',
        'before_title' => '<h2 class="widgettitle">',
        'after_title' => '</h2>'
    ));
}

// remove radio buttons validation
remove_filter('wpcf7_validate_radio', 'wpcf7_checkbox_validation_filter', 10);

add_filter('wpcf7_validate_radio', function ($result, $tag) {
    if (in_array('class:required', $tag->options)) {
        $result = wpcf7_checkbox_validation_filter($result, $tag);
    }
    return $result;
}, 10, 2);


add_filter('post_type_link', 'projectcategory_permalink_structure', 10, 4);
function projectcategory_permalink_structure($post_link, $post, $leavename, $sample)
{

    $taxonomyName = 'type'; // имя (slug) вашей таксономии
    if (false !== strpos($post_link, "%$taxonomyName%")) {
        $projectscategory_type_term = get_the_terms($post->ID, $taxonomyName);
        if (!empty($projectscategory_type_term))
            $post_link = str_replace("%$taxonomyName%", array_pop($projectscategory_type_term)->
            slug, $post_link);
        else
            $post_link = str_replace("%$taxonomyName%", 'uncategorized', $post_link);
    }
    return $post_link;
}

/*function html5wp_pagination()
{
    global $wp_query;
    $big = 999999999;
    echo paginate_links(array(
        'base' => str_replace($big, '%#%', get_pagenum_link($big)),
        'format' => '?paged=%#%',
        'current' => max(1, get_query_var('paged')),
        'total' => $wp_query->max_num_pages
    ));
}

add_action( 'init', 'html5wp_pagination' );*/


add_action('acf/save_post', 'acf_save_value');
function acf_save_value($post_id)
{
    $priceUSD = get_field('price', $post_id);
    $currencyRate = get_field('exchange_rates', 1442); // here 1442 is ID of currency post
    $priceUAH = ceil($priceUSD * $currencyRate);

    update_field('price_uah', $priceUAH, $post_id);
}

function update_post_titles_from_excel()
{
    include(__DIR__ . "/inc/vendor/autoload.php");


    // Define your custom query arguments
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1, // Get all posts
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'term_id',
                'terms' => 136,
            ),
        ),
    );

    // Fetch posts
    $posts = get_posts($args);

    // Load the spreadsheet
    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__ . "/files/2024_names.xlsx");
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();
    $names = [];
    for ($i = 3; $i < count($rows); $i++) {
        $row = $rows[$i];
        if (isset($row[1]) && isset($row[2])) {
            $names[$row[1]] = $row[2];
        }
    }

    // Update post titles
    foreach ($posts as $post) {
        foreach ($names as $number => $fullName) {
            if (strpos($fullName, $post->post_title) !== false) {

                wp_update_post([
                    'ID' => $post->ID,
                    'post_title' => $fullName,
                ]);
            }
        }
    }
}

function sync_collection_titles()
{

    include(__DIR__ . "/inc/vendor/autoload.php");

// Load the Excel file
    $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__ . "/files/EndlessLovebyRSS.xlsx");

// Get worksheet and its rows
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();

    $titleMap = array();

// Start from 4th row
    for ($i = 3; $i < count($rows); $i++) {
        // Extract the end part of the title
        $parts = explode(' ', trim($rows[$i][2]));
        $endPart = end($parts);

        $titleMap[$endPart] = $rows[$i][2]; // Map end part of title to full title
    }

// Query for posts
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1, // Get all posts
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'term_id',
                'terms' => 132,
            ),
        ),
    );

    $posts = get_posts($args);

    foreach ($posts as $post) {
        $endPart = $post->post_title;

        if ($endPart && array_key_exists($endPart, $titleMap)) {
//            var_dump("EXISTS");
//            var_dump($post);
//            var_dump($titleMap[$endPart]);
//            exit;
            // Update post title
            $post->post_title = $titleMap[$endPart];
            wp_update_post($post);
        }
    }
}

function import_dealers_from_excel($path)
{
    include(__DIR__ . "/inc/vendor/autoload.php");

    // Load the Excel file
    $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load($path);
    $worksheet = $spreadsheet->getSheet(0);

    $rows = [];
    foreach ($worksheet->getRowIterator() as $row) {
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(FALSE); // Loop all cells, even if it is not set

        $row_data = [];
        foreach ($cellIterator as $cell) {
            $row_data[] = $cell->getValue();
        }

        if ($row->getRowIndex() !== 1) { // skip header row
            //   var_dump($row_data);
            $rows[] = [
                'Country' => $row_data[0],
                'CITY/STATE' => $row_data[1],
                'Adress' => $row_data[2],
                'COMPANY NAME' => $row_data[3],
                'PHONE' => $row_data[4]
            ];
        }
    }

// Define your Google Maps API Key
    define('GOOGLE_API_KEY', 'AIzaSyD8vq7kUHUR3CDtIPk0AVvar0c2IxHFWos');

    foreach ($rows as $dealer) {
        //$dealer['Adress'] = wp_strip_all_tags(trim($dealer['Adress']));
        $location = !empty($dealer['Adress']) ? $dealer['Adress'] : $dealer['CITY/STATE'];
        $existing_post = get_page_by_title($dealer['COMPANY NAME'], OBJECT, 'dealer');
        if (!empty($existing_post)) {
            continue;
        }
        $response = Requests::get('https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($location) . '&key=' . GOOGLE_API_KEY);

        $data = json_decode($response->body, true);

        if ($data['status'] !== 'OK') {
            continue; // or handle the error
        }

        $address_components = $data['results'][0]['address_components'];
        $lat = $data['results'][0]['geometry']['location']['lat'];
        $long = $data['results'][0]['geometry']['location']['lng'];
        var_dump($lat . " " . $long);
        $formatted_address = $data['results'][0]['formatted_address'];
        $postcode = '';
        $country_name = '';
        $country_short = '';

        foreach ($address_components as $component) {
            if (in_array('postal_code', $component['types'])) {
                $postcode = $component['long_name'];
            }
            if (in_array('country', $component['types'])) {
                $country_name = $component['long_name'];
                $country_short = $component['short_name'];
            }
        }
        // Check term existence and get term id
        $term = term_exists($country_name, 'country');

        if ($term !== 0 && $term !== null) {
            $term_id = $term['term_id'];
        } else {
            $term_info = wp_insert_term($country_name, 'country');
            $term_id = $term_info['term_id'];
        }
        $term_id = intval($term_id);

        // Check for post existence by name and insert if not exists
        $existing_post = get_page_by_title($dealer['COMPANY NAME'], OBJECT, 'dealer');

        if ($existing_post === null) {

            $post_id = wp_insert_post([
                'post_title' => wp_strip_all_tags($dealer['COMPANY NAME']),
                'post_status' => 'publish',
                'post_type' => 'dealer',
                'tax_input' => [
                    'country' => [$term_id],
                ],
            ]);

            if (!is_wp_error($post_id)) {
                // Update custom fields
                update_field('latitude', $lat, $post_id);
                update_field('longitude', $long, $post_id);
                update_field('address', $formatted_address, $post_id);
                update_field('postcode', $postcode, $post_id);
                update_field('dealer_city', $dealer['CITY/STATE'], $post_id);
                update_field('phone_number', $dealer['PHONE'], $post_id);
                update_field('country', $country_short, $post_id);
                update_field('raw_address', $dealer['COMPANY NAME'], $post_id); // Consider renaming this to 'company_name' or something more appropriate.
            }

        }

    }
    var_dump("DONE");
    exit;
}


function remove_all_whitespaces($string)
{
    return trim(preg_replace('/\s\s+/', ' ', $string));
}
function parse_price_from_string($priceStr, $currency = '$') {
    $price = preg_replace('/[^0-9]/', '', $priceStr);
    return !empty($price) ? $price : null;
}


/**
 * Split "a / b / c" segments from sheet cells (accessory names or parallel price lists).
 */
function ricca_split_accessory_cell_segments($str) {
    if ($str === null || $str === '') {
        return [];
    }
    $s = trim((string) $str);
    if ($s === '') {
        return [];
    }
    $parts = preg_split('#\s*/\s*#u', $s);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out[] = $p;
        }
    }
    return $out;
}

/**
 * Build accessories[] from sheet layout: names column + parallel USD/EUR/GBP price columns,
 * each using " / " for multiple items (same order). Falls back to legacy "name-price" tokens in price cells.
 *
 * @param string $namesStr e.g. "sleeves / veil"
 * @param string $usdStr   e.g. "250 / 430"
 * @param string $eurStr
 * @param string $gbpStr
 */
function parse_accessories($namesStr, $usdStr = '', $eurStr = '', $gbpStr = '') {
    $names = ricca_split_accessory_cell_segments($namesStr);
    $usdParts = ricca_split_accessory_cell_segments($usdStr);
    $eurParts = ricca_split_accessory_cell_segments($eurStr);
    $gbpParts = ricca_split_accessory_cell_segments($gbpStr);

    $n = max(count($names), count($usdParts), count($eurParts), count($gbpParts));
    if ($n === 0) {
        return [];
    }

    $buildZipped = function () use ($n, $names, $usdParts, $eurParts, $gbpParts) {
        $accessoriesArray = [];
        for ($i = 0; $i < $n; $i++) {
            $label = isset($names[$i]) ? $names[$i] : '';
            $u = isset($usdParts[$i]) ? clean_price_field($usdParts[$i]) : null;
            $e = isset($eurParts[$i]) ? clean_price_field($eurParts[$i]) : null;
            $g = isset($gbpParts[$i]) ? clean_price_field($gbpParts[$i]) : null;
            if ($label === '' && $u === null && $e === null && $g === null) {
                continue;
            }
            if ($label === '') {
                $label = 'Accessory ' . ($i + 1);
            }
            $accessoriesArray[] = [
                'accessories_name' => $label,
                'prices' => [
                    'usd' => $u !== null ? (int) $u : null,
                    'eur' => $e !== null ? (int) $e : null,
                    'gbp' => $g !== null ? (int) $g : null,
                ],
            ];
        }
        return $accessoriesArray;
    };

    // Named rows and/or parallel slash lists: zip columns by index.
    if (!empty($names) || $n > 1) {
        return $buildZipped();
    }

    // One segment, no names: either legacy "name-price" in the USD cell, or a single plain price per currency.
    if (!($n === 1 && isset($usdParts[0]) && strpos($usdParts[0], '-') !== false)) {
        return $buildZipped();
    }

    // Legacy: "name-price" / "name-price" inside price columns only (no separate names column).
    $parseAccessoryItem = function ($str) {
        if (empty($str)) {
            return null;
        }
        $parts = array_map('trim', explode('-', $str, 2));
        if (count($parts) >= 2 && $parts[0] !== '' && $parts[1] !== '') {
            return [
                'name' => trim($parts[0]),
                'price' => trim($parts[1]),
            ];
        }
        return null;
    };

    $usdItems = ricca_split_accessory_cell_segments(remove_all_whitespaces($usdStr));
    $eurItems = ricca_split_accessory_cell_segments(remove_all_whitespaces($eurStr));
    $gbpItems = ricca_split_accessory_cell_segments(remove_all_whitespaces($gbpStr));

    $accessoryNames = [];
    foreach ([$usdItems, $eurItems, $gbpItems] as $items) {
        foreach ($items as $item) {
            $parsed = $parseAccessoryItem($item);
            if ($parsed) {
                $accessoryNames[$parsed['name']] = true;
            }
        }
    }

    $accessoriesArray = [];
    foreach (array_keys($accessoryNames) as $accessoryName) {
        $accessoryData = [
            'accessories_name' => $accessoryName,
            'prices' => [
                'usd' => null,
                'eur' => null,
                'gbp' => null,
            ],
        ];
        foreach ($usdItems as $item) {
            $parsed = $parseAccessoryItem($item);
            if ($parsed && $parsed['name'] === $accessoryName) {
                $accessoryData['prices']['usd'] = parse_price_from_string($parsed['price'], '$');
                break;
            }
        }
        foreach ($eurItems as $item) {
            $parsed = $parseAccessoryItem($item);
            if ($parsed && $parsed['name'] === $accessoryName) {
                $accessoryData['prices']['eur'] = parse_price_from_string($parsed['price'], '€');
                break;
            }
        }
        foreach ($gbpItems as $item) {
            $parsed = $parseAccessoryItem($item);
            if ($parsed && $parsed['name'] === $accessoryName) {
                $accessoryData['prices']['gbp'] = parse_price_from_string($parsed['price'], '£');
                break;
            }
        }
        $accessoriesArray[] = $accessoryData;
    }

    return $accessoriesArray;
}
function title_filter($where, &$wp_query)
{
    global $wpdb;
    if ($post_title = $wp_query->get('title')) {
        $where .= ' OR ' . $wpdb->posts . '.post_title LIKE \'%' . esc_sql($post_title) . '\'';
    }
    return $where;
}


function extract_spreadsheet_id_from_url($url)
{
    $pattern = '/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/';
    preg_match($pattern, $url, $matches);
    if (!empty($matches[1])) {
        return $matches[1];
    }
    return null; // Return null if no ID is found
}

function sync_evening_stock_list()
{
    include(__DIR__ . "/inc/vendor/autoload.php");

    // Load the Excel file
    $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__ . "/pricelists/EVENING_Stock_EU.xlsx");

    // Get the active sheet
    $sheet = $spreadsheet->getActiveSheet();

    // Get the highest row index
    $highestRow = $sheet->getHighestRow();
    // Start from row 4 (assuming rows are 1-indexed)
    for ($row = 4; $row <= $highestRow; $row++) {
        // Get the model number from the Excel sheet
        $model = $sheet->getCell('A' . $row)->getValue();
        if (empty($model)) {
            continue;
        }
        // Check if the model matches the required pattern
        if (preg_match('/^(\d+)-v-(\d+)$/i', $model, $matches)) {
            $modelPrefix = $matches[1];
            $modelNumber = $matches[2];

            // Create the expected model number with "V" in the middle
            $newModel = $modelPrefix . '-V-' . $modelNumber;
            $oldName = $modelPrefix . '-' . $modelNumber;
            // Query for the dress post with the expected model number
            $post = get_posts(array(
                'post_type' => 'dresses',
                'title' => 'Evening dress ' . $oldName,
                'exact_title' => false,
                'posts_per_page' => 1,
            ));

            if (!empty($post)) {


                // Get the first matching dress post
                $dressPost = $post[0];

                // Assign the dress post to the desired term (by constant ID)

                $term = get_term_by('slug', 'evening_stock-list', 'dress_collections');
                $termId = $term->term_id; // Replace 123 with the actual term ID
                wp_add_object_terms($dressPost->ID, array($termId), 'dress_collections');
                // Update the post title with "V" in the middle
                $newTitle = str_replace($oldName, $newModel, $dressPost->post_title);
                wp_update_post(array(
                    'ID' => $dressPost->ID,
                    'post_title' => $newTitle,
                ));

            }

        }

    }
    var_dump("aaa");
    exit;
}

function is_effective_admin()
{
    global $current_user;
    wp_get_current_user();
    return @$_GET['testmode'] == "debug" || $current_user->user_login == "riccasposa";
}

function generate_dealers_json()
{
    $args = array(
        'post_type' => 'dealer',
        'post_status' => 'publish',
        'posts_per_page' => -1,
    );

    $posts = get_posts($args);

    $dealers = array();

    foreach ($posts as $post) {
        $country_terms = get_the_terms($post->ID, 'country');

        foreach ($country_terms as $term) {
            $country = $term->name;

            $name = $post->post_title;
            $lat = get_field('latitude', $post->ID);
            $long = get_field('longitude', $post->ID);
            $raw_address = get_field('raw_address', $post->ID);


            if (!isset($dealers[$country])) {
                $dealers[$country] = array();
            }

            $dealers[$country][] = array(
                'name' => $raw_address,
                'lat' => $lat,
                'long' => $long,
            );
        }
    }
    // Sort countries alphabetically
    ksort($dealers);
    $json = json_encode($dealers, JSON_PRETTY_PRINT);
    $js = 'var county = ' . $json . ';';
    return $js;
}

function generate_country_list()
{
    $args = array(
        'taxonomy' => 'country',
        'hide_empty' => true, // Change to false if you want to show countries without dealers
    );

    $terms = get_terms($args);
    $html = '';

    foreach ($terms as $term) {
        $country = $term->name;
        $html .= '<a href="#" class="listCountry-btn mr-37" data-marker="' . $country . '">' . strtoupper($country) . '</a>';
    }

    return $html;
}


function import_dealers_from_json()
{
    $json_file_path = get_stylesheet_directory() . '/js/countries.js';

    if (!file_exists($json_file_path)) {
        error_log('JSON file does not exist: ' . $json_file_path);
        return;
    }

    $json_string = file_get_contents($json_file_path);

    $json_string = str_replace('var county = ', '', $json_string);
    $json_string = trim($json_string);
    $json_string = rtrim($json_string, ';');
    $json_string = str_replace("'", '"', $json_string);
    $json_data = json_decode($json_string, true);
    $all_res = [];
    foreach ($json_data as $country => $dealers) {
        $term = term_exists($country, 'country');
        var_dump($country);
        if ($term !== 0 && $term !== null) {
            $term_id = $term['term_id'];
        } else {
            $term_info = wp_insert_term($country, 'country');
            $term_id = $term_info['term_id'];
        }
        $term_id = intval($term_id);

        foreach ($dealers as $dealer) {
            // Parse the 'name' field
            // $parts = explode(',', $dealer['name']);
            $parts = explode(", ", $dealer['name']);
            /*            $phone = end($parts);
                        $name = $parts[0];
                        $address = implode(", ", array_slice($parts, 1, -2));

                        // Simple pattern to find postal code
                        preg_match('/\b\d{5}\b/', $address, $postcode);
                        $postcode = $postcode[0] ?? '';

                        // Remove the postal code from the address
                        $address = trim(preg_replace('/\b\d{5}\b/', '', $address));

                        // Extract the city by getting the last part after the last comma
                        $city = end(array_slice($parts, -2, 1));*/

            $name = trim($parts[0]);
            $address = trim($parts[1]);
            $postcode = '';
            $city = '';
            $phone = '';

            if (isset($parts[2])) {
                $postcode_city_parts = explode(' ', trim($parts[2]), 2);

                $postcode = trim($postcode_city_parts[0]);
                if (isset($postcode_city_parts[1])) {
                    $city = trim($postcode_city_parts[1]);
                }
            }

            if (isset($parts[4])) {
                $phone = trim($parts[4]);
            } else if (isset($parts[3])) {
                $phone = trim($parts[3]);
            }
//            $all_res[] = ['name' => $dealer['name'], 'city' => $city, 'address' => $address, 'phone' => $phone, 'postcode' => $postcode];
//            continue;
            // Check if post with the same title already exists
            $existing_post = get_page_by_title($name, OBJECT, 'dealer');
            if ($existing_post === null) {
                $post_id = wp_insert_post([
                    'post_title' => wp_strip_all_tags($name),
                    'post_status' => 'publish',
                    'post_type' => 'dealer',
                    'tax_input' => [
                        'country' => [$term_id],
                    ],
                ]);

                if (!is_wp_error($post_id)) {
                    // Update custom fields
                    update_field('latitude', $dealer['lat'], $post_id);
                    update_field('longitude', $dealer['long'], $post_id);
                    update_field('address', $address, $post_id);
                    update_field('postcode', $postcode, $post_id);
                    update_field('dealer_city', $city, $post_id);
                    update_field('phone_number', $phone, $post_id);
                    update_field('raw_address', $dealer['name'], $post_id);
                }
            }

        }

    }
}

function set_countries_for_dealers()
{
    $args = array(
        'post_type' => 'dealer',
        'posts_per_page' => -1,
    );

    $dealers = get_posts($args);

    foreach ($dealers as $dealer) {
        $latitude = get_post_meta($dealer->ID, 'latitude', true);
        $longitude = get_post_meta($dealer->ID, 'longitude', true);

        // Make the API request
        $api_url = 'http://api.geonames.org/countryCodeJSON?lat=' . $latitude . '&lng=' . $longitude . '&username=wildspot';
        $response = wp_remote_get($api_url);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = wp_remote_retrieve_body($response);
            $json_data = json_decode($body);

            if (isset($json_data->countryCode)) {
                // Update the country field with the received country code
                update_post_meta($dealer->ID, 'country', $json_data->countryCode);
            }

        } else {
            var_dump("ERRORORO");
            exit;
        }
    }
}

function get_all_dealer_countries($cached = false)
{
    if ($cached) {
        return get_option('dealer_countries');
    }
    $args = array(
        'post_type' => 'dealer',
        'posts_per_page' => -1,
        'fields' => 'ids', // Fetch only post IDs to improve performance
    );

    $query = get_posts($args);
    $countries = array();

    foreach ($query as $post_id) {
        $country = get_field('country', $post_id); // Assuming 'country' is a custom field holding the country information
        if (!in_array($country, $countries)) {
            $countries[] = $country;
        }
    }

    return $countries;
}

function send_countries_to_another_website($post_id)
{
    // Check if the post is of the custom post type 'dealer'
    if (get_post_type($post_id) !== 'dealer') {
        return;
    }
    // Collect unique countries from all 'dealer' posts
    $countries = get_all_dealer_countries();
    update_option('dealer_countries', $countries);

    // Send the unique countries to another WordPress website via API
    $api_url = 'https://riccasposa.it/wp-json/dealers/v1/save-countries'; // Replace with the actual API endpoint
    $data = array(
        'countries' => $countries,
    );
    $response = wp_remote_post($api_url, array(
        'body' => $data,
    ));

    // Check if the API request was successful
    if (is_wp_error($response)) {
        error_log('Failed to send countries to the API: ' . $response->get_error_message());
    } else {
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code === 200) {
            // Request succeeded
            // Do something if needed
        } else {
            // Request failed
            error_log('Failed to send countries to the API. Response code: ' . $response_code);
        }
    }
}

//add_action('save_post', 'send_countries_to_another_website');

function change_order_of_images_for_dress($dressId, $order_map)
{
    $images = get_field("images", $dressId);
    foreach ($images as $img_key => $img_url) {
        $images[$img_key] = attachment_url_to_postid($img_url);
    }

    foreach ($order_map as $prev_order => $new_order) {
        $prev_attach_id = $images['img_' . $prev_order];
        $new_attach_id = $images['img_' . $new_order];
        $images['img_' . $prev_order] = $new_attach_id;
        $images['img_' . $new_order] = $prev_attach_id;
    }

    update_field('images', $images, $dressId);
    exit;
}

function is_parent_collection($term_id)
{
    $logo = get_field("logo", $term_id);
    return !empty($logo);
}

function is_nav_menu_exists($menu_name)
{
    $menu_obj = wp_get_nav_menu_object($menu_name);
    return (bool)$menu_obj;
}

function render_search_template($template)
{
    global $wp_query;
    $post_type = get_query_var('post_type');
    $dresses_post_type = 'dresses';
    if (!empty($wp_query->is_search) && (is_array($post_type) && count($post_type) > 0 ? $post_type[0] == $dresses_post_type : $post_type == $dresses_post_type)) {
        return locate_template('dresses-search.php');  //  redirect to custom-post-type-search.php
    }

    return $template;
}

add_filter('template_include', 'render_search_template');
function hide_menu_item_based_on_country()
{
    // Get the current country using geoip_detect2_get_info_from_current_ip()
    $country_info = geoip_detect2_get_info_from_current_ip();

    // Get the array of dealer countries
    $dealer_countries = get_all_dealer_countries(true);
    // Check if the current country is in the dealer countries array
    if (in_array($country_info->country->isoCode, $dealer_countries)) {
        // Menu item ID to hide (change it to match your specific menu item)
        $menu_item_id = 3558;

        // Hide the menu item
        echo '<style type="text/css">#menu-item-' . $menu_item_id . '{display:none;}</style>';
    }
}

add_filter('wpcf7_form_tag', 'add_event_id_hidden_field_value_contact7', 10, 2);

function add_event_id_hidden_field_value_contact7($tag, $unused)
{
    if (!is_array($tag) || 'event_id' !== $tag['name']) {
        return $tag;
    }

    // Check if 'event_id' GET parameter is set
    if (isset($_GET['event_id'])) {
        // Sanitize the value to ensure it's an integer
        $event_id = intval($_GET['event_id']);
        // Set the default value of the 'event_id' field
        $tag['values'] = array($event_id);
    }

    return $tag;
}

function display_event_details()
{
    if (isset($_GET['event_id']) && !empty($_GET['event_id'])) {
        $event_id = intval($_GET['event_id']); // Ensure the ID is an integer to prevent security issues
        $event_post = em_get_event($event_id);
        if ($event_post && get_post_type($event_post->post_id) == 'event') {

            $event_start_date = $event_post->event_start_date;
            $event_end_date = $event_post->event_end_date;
            $featured_image = $event_post->get_image_url();
            // Get the attachment ID from the custom field
            $event_video_id = get_post_meta($event_post->post_id, 'event_video', true);
            // Convert the attachment ID to a URL
            $event_video_url = $event_video_id ? wp_get_attachment_url($event_video_id) : '';

            $output = "<div class='event-details container'><div class='row'><div class='col-12 col-md-6'>";

            // Display video if present, otherwise display image
            if (!empty($event_video_url)) {
                $output .= "<video autoplay muted loop style='width:100%;'><source src='{$event_video_url}' type='video/mp4'>Your browser does not support the video tag.</video>";
            } elseif ($featured_image) {
                $output .= "<img src='{$featured_image}' alt='Event Featured Image' style='width:100%;'>";
            }

            $output .= "</div><div class='col-12 col-md-6'><h3 class='event-name'>" . $event_post->post_title . "</h3><p><b>Date: </b>" . date_i18n(get_option('date_format'), strtotime($event_start_date)) . " - " . date_i18n(get_option('date_format'), strtotime($event_end_date)) . "</p>";
            $output .= "<p>{$event_post->post_excerpt}</p>";
            $output .= "</div></div></div>";

            return $output;
        } else {
            return '<p>Event not found.</p>';
        }
    } else {
        return '<p>No event ID provided.</p>';
    }
}

function get_dress_collection_by($collection_id)
{
    $dress = get_category_link($collection_id);
    return $dress;
}

function get_dress_by_id($dress_id)
{
    $dress = get_post($dress_id);
    return $dress;
}

function check_for_custom_token_and_redirect()
{
    $page_id = get_queried_object_id();
    $expected_token = get_post_meta($page_id, 'protection_token', true);
    if (empty($expected_token)) {
        return;
    }
    if (isset($_GET['token']) && $_GET['token'] == $expected_token) {
        // Token is present and matches, do nothing and let the page load
    } else {
        // Token is not present or doesn't match, redirect to the home page
        wp_redirect(home_url());
        exit;
    }
}

function display_download_price_list_buttons()
{
    wp_register_style('serial-tabs-css', get_template_directory_uri() . '/css/jquery.serialtabs.css', array(), null);
    wp_enqueue_script('serialt-tabs-js', get_template_directory_uri() . '/js/jquery.serialtabs.min.js', array('jquery'), null, true);


    if (!function_exists('get_field')) {
        return 'Advanced Custom Fields plugin is not active.';
    }

    $terms = get_terms(array(
        'taxonomy' => 'dress_collections',
        'hide_empty' => false,
    ));

    if (empty($terms) || is_wp_error($terms)) {
        return 'No collections found.';
    }

    $collections_by_year = [];

    foreach ($terms as $term) {
        $price_list_file = get_field('price_list_designed', $term);
        $year = get_field('year', $term);

        if ($price_list_file && $year) {
            $collections_by_year[$year][] = [
                'url' => esc_url($price_list_file['url']),
                'title' => esc_html($term->name),
            ];
        }
    }

    if (empty($collections_by_year)) {
        return 'No collections with price lists found.';
    }
    $output = '
    <script>
    $(document).ready(function(){
      $(".serialtabs-nav").serialtabs({
          mode:"auto"
      });
    });
</script>
<ul class="collections-download-buttons serialtabs-nav">';
    $titles = "";
    $content = "";
    $i =0;
    krsort($collections_by_year);
    foreach ($collections_by_year as $year => $collections) {
        $i += 1;
        $class_current = $i == 1 ? "is-current" : "";
        $titles .= "<h2 class='year-heading sub-link-1 $class_current' data-serialtabs='#$year'>" . __('Collection for Year: ') . "<b>{$year}</b></h2>";
        $content .= "<span class='serialtabs-nav-content' id='$year'>";
        foreach ($collections as $collection) {
            $content .= sprintf(
                    '<a href="%s" class="button button--dark-filled" download>%s</a>',
                    $collection['url'] . "&access=31536000",
                    "<span>{$collection['title']}</span>"
                );
        }
        $content .= "</span>";
    }
    $output .= $titles;
    $output .= '</ul>';
    $output .= $content;


    return $output;
}


add_shortcode('download_price_list_buttons', 'display_download_price_list_buttons');
add_action('template_redirect', 'check_for_custom_token_and_redirect');

add_filter("em_events_output_events", "customize_event_grid_item");
function customize_event_grid_item($events)
{
    foreach ($events as $event) {
        $collections = get_field("collections", $event->post_id);
        if (!empty($collections)) {
            $event->event_attributes['event_collections'] = "";
            $event->event_attributes['event_has_collection'] = "has-collection";
            $collections_html = [];
            foreach ($collections as $collection_id) {
                $collections_html [] = "<a href='" . get_category_link($collection_id) . "'>" . get_the_category_by_ID($collection_id) . "</a>";
            }
            $event->event_attributes['event_collections'] = implode(", ", $collections_html);
        }

    }
    return $events;
}

add_action('wpcf7_before_send_mail', 'create_boooking_on_form_submit', 10, 2);
add_filter('auto_update_plugin', '__return_false');

function migrate_images_to_gallery_and_set_featured_image()
{
    // Get all posts of type 'dresses'
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    );

    $dresses_query = new WP_Query($args);

    if ($dresses_query->have_posts()) {
        while ($dresses_query->have_posts()) {
            $dresses_query->the_post();

            // Get the current post ID
            $post_id = get_the_ID();

            // Get the current images array
            $mainImg = get_field('images', $post_id);

            // Initialize an empty array for the gallery field
            $dress_images = [];

            // Iterate over the mainImg array and collect valid image URLs
            if ($mainImg && is_array($mainImg)) {
                foreach ($mainImg as $key => $image_url) {
                    if ($image_url && filter_var($image_url, FILTER_VALIDATE_URL)) {
                        $attachment_id = attachment_url_to_postid($image_url);
                        if ($attachment_id) {
                            $dress_images[] = $attachment_id;
                        }
                    }
                }


                // Update the 'dress_images' gallery field with the collected images
                if (!empty($dress_images)) {
                    update_field('dress_images', $dress_images, $post_id);

                    // Set img_1 as the featured image
                    if (isset($mainImg['img_1']) && filter_var($mainImg['img_1'], FILTER_VALIDATE_URL)) {
                        $featured_image_id = attachment_url_to_postid($mainImg['img_1']);
                        if ($featured_image_id) {
                            set_post_thumbnail($post_id, $featured_image_id);
                        }
                    }
                }
            }
        }
        wp_reset_postdata();
    }
    dd("ALL DONE");
}

function exclude_draft_collections_from_query($query) {
    // Skip admin and REST API requests
    if (is_admin() || $query->get('rest_route') || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    // Only modify queries for the 'dresses' post type (both main and secondary queries)
    $post_type = $query->get('post_type');
    $is_dresses_query = false;

    if ($post_type === 'dresses') {
        $is_dresses_query = true;
    } elseif (is_array($post_type) && in_array('dresses', $post_type)) {
        $is_dresses_query = true;
    }

    // Also apply to search queries that don't have a specific post type set
    if ($query->is_search() && empty($post_type)) {
        $is_dresses_query = true;
    }

    if ($is_dresses_query) {
        // Get collections marked as draft via ACF
        $draft_term_ids = get_draft_collection_term_ids();

        if (!empty($draft_term_ids)) {
            // Check if we're already on a specific collection taxonomy page
            if (is_tax('dress_collections')) {
                $term = get_queried_object();
                if ($term && isset($term->term_id) && in_array($term->term_id, $draft_term_ids)) {
                    // If the current collection is a draft, exclude all posts
                    $query->set('post__in', array(0));
                    return;
                }
            }

            // Get existing tax_query
            $existing_tax_query = $query->get('tax_query') ?: [];

            // Check if there's already a tax_query for dress_collections
            $has_collections_query = false;
            foreach ($existing_tax_query as $tq) {
                if (is_array($tq) && isset($tq['taxonomy']) && $tq['taxonomy'] === 'dress_collections') {
                    $has_collections_query = true;
                    break;
                }
            }

            // Only add exclusion if we're not already filtering by a specific collection
            if (!$has_collections_query) {
                $tax_query = [
                    [
                        'taxonomy' => 'dress_collections',
                        'field'    => 'term_id',
                        'terms'    => $draft_term_ids,
                        'operator' => 'NOT IN'
                    ]
                ];

                // Merge with existing tax_query
                if (!empty($existing_tax_query)) {
                    // Extract relation if it exists
                    $relation = 'AND';
                    if (isset($existing_tax_query['relation'])) {
                        $relation = $existing_tax_query['relation'];
                        unset($existing_tax_query['relation']);
                    }

                    // Merge tax queries
                    $existing_tax_query = array_merge($existing_tax_query, $tax_query);

                    // Set relation if there are multiple tax queries
                    if (count($existing_tax_query) > 1) {
                        $existing_tax_query['relation'] = $relation;
                    }
                } else {
                    $existing_tax_query = $tax_query;
                }

                $query->set('tax_query', $existing_tax_query);
            }
        }
    }
}

function set_custom_post_type_posts_per_page($query)
{
    if (!is_admin() && $query->is_main_query() && is_post_type_archive('dresses')) {
        $query->set('posts_per_page', 20);
    }

    if (!is_admin() && $query->is_main_query() && $query->is_search()) {
        $query->set('posts_per_page', 12);
    }
    if (!is_admin() && $query->is_main_query() && is_post_type_archive('publication')) {
        $query->set('posts_per_page', 9);
    }
    if (!is_admin() && $query->is_main_query() && is_tax("dress_collections")) {
        $query->set('posts_per_page', 20);
        $query->set('meta_key', 'order');
        $query->set('orderby', 'meta_value_num');
        $query->set('order', 'ASC');
    }
}

/**
 * Include 'publication' (and 'post') in default search when no post_type is specified.
 * Ensures search results show both posts and publications in a card layout.
 */
function include_publication_in_search($query)
{
    if (is_admin() || !$query->is_main_query() || !$query->is_search()) {
        return;
    }
    $post_type = $query->get('post_type');
    if (!empty($post_type)) {
        return;
    }
    if (!post_type_exists('publication')) {
        return;
    }
    $query->set('post_type', array('post', 'publication'));
}

add_action('pre_get_posts', 'exclude_draft_collections_from_query');
add_action('pre_get_posts', 'include_publication_in_search', 5);
add_action('pre_get_posts', 'set_custom_post_type_posts_per_page');
//add_action('init', 'migrate_images_to_gallery_and_set_featured_image');
function my_get_the_archive_title($title)
{
    if (is_category()) {
        $title = single_cat_title('', false);
    } elseif (is_tag()) {
        $title = single_tag_title('', false);
    } elseif (is_author()) {
        $title = '<span class="vcard">' . get_the_author() . '</span>';
    }

    return $title;
}

function custom_post_type_archive_title($title)
{
    if (is_post_type_archive('dresses')) {
        $post_type = get_post_type_object('dresses');
        if ($post_type) {
            $title = $post_type->labels->name;
        }
    }
    return $title;
}

add_filter('post_type_archive_title', 'custom_post_type_archive_title');
// Custom cron schedule interval
function add_custom_cron_interval($schedules)
{
    $schedules['twenty_minutes'] = array(
        'interval' => 1200, // Run every 20 minutes in seconds
        'display' => esc_html__('Every 20 Minutes'),
    );
    return $schedules;
}

add_filter('cron_schedules', 'add_custom_cron_interval');

// Schedule an action if it's not already scheduled
if (!wp_next_scheduled('notify_bookings_events_hook')) {
    wp_schedule_event(time(), 'twenty_minutes', 'notify_bookings_events_hook');
}

// Hook into that action that'll fire every 20 minutes
add_action('notify_bookings_events_hook', 'notify_bookings_events');

function notify_bookings_events()
{
    $events = EM_Events::get();
    foreach ($events as $event) {
        $bookings = $event->get_bookings();
        $bookings = $bookings->get_bookings();
        foreach ($bookings as $booking) {
            $subject = get_option("dbem_bookings_email_pending_subject");
            $body_template = get_option("dbem_bookings_email_pending_body");
            $booked_date_str = $booking->booking_meta['date-time']; // Assuming this is in 'Y-m-d H:i' format
            if (empty($booked_date_str)) {
                $booked_date_str = $event->event_start_date . " " . $event->event_start_time;
            }
            if ($booked_date_str) {
                $current_time = new DateTime();
                $booked_date = DateTime::createFromFormat('Y-m-d H:i', $booked_date_str);
                $interval = $current_time->diff($booked_date);
                $hours_until_event = ($interval->days * 24) + $interval->h + ($interval->i / 60);
                if ($hours_until_event <= 20) {
                    $email_key = 'email_log_' . $booking->booking_id . $event->event_id . $booking->person->user_email;
                    if (!get_option($email_key, false)) {
                        $body = $booking->output($body_template);
                        $subject = $booking->output($subject);
                        $booking->email_send($subject, $body, $booking->person->user_email);

                        // Record sent email in WP options
                        update_option($email_key, true);
                    }
                }
            }
        }
    }
}

add_filter('big_image_size_threshold', '__return_false');
add_filter('wp_image_editors', function ($editors) {
    return ['WP_Image_Editor_GD', 'WP_Image_Editor_Imagick'];
});
//
if (is_effective_admin()) {
    //  notify_bookins_events();
}
function create_booking_for_event($event_id, $posted_data)
{
    $EM_Event = new EM_Event(absint($event_id));
    $EM_Booking = em_get_booking();
    $person = new EM_Person();
    $name_parts = explode(" ", $posted_data['your-name']);
    $person->first_name = @$name_parts[0];
    $person->last_name = @$name_parts[1];
    $person->phone = @$posted_data['your-phone'];
    $person->user_email = $posted_data['your-email'];
    $person->ID = 0;
    $person->loaded_no_user = null;
    $EM_Booking->person = $person;
    $EM_Booking->person_id = "";
    $EM_Booking->booking_spaces = 1;
    $EM_Booking->booking_comment = "Date and time: " . $posted_data['book-date-time'] . "\n"
        . "Boutique name: " . $posted_data['your-boutique-name'] . " \n"
        . "Boutique location: " . $posted_data['your-boutique-location'] . " \n"
        . "Role : " . $posted_data['your-store-role'] . " \n"
        . "Website: " . $posted_data['your-website'] . " \n";
    $EM_Booking->booking_meta = [
        'date-time' => $posted_data['book-date-time'],
        'boutique-name' => $posted_data['your-boutique-name'],
        'boutique-location' => $posted_data['your-boutique-location'],
        'role' => $posted_data['your-store-role'],
        'consent' => true,
        'website' => $posted_data['your-website'],
        'registration' => [
            'user_name' => $posted_data['your-name'],
            'first_name' => @$name_parts[0],
            'last_name' => @$name_parts[1],
            'dbem_phone' => @$posted_data['your-phone'],
            'user_email' => $posted_data['your-email'],
        ]
    ];
    $available_tickets = $EM_Event->get_tickets();
    $ticket_id = 1;
    if (!empty($available_tickets)) {
        $first_ticket = $available_tickets->get_first();
        if (!empty($first_ticket)) {
            $ticket_id = $first_ticket->ticket_id;
        }
    }
    $_REQUEST['em_tickets'] = [];
    $_REQUEST['em_tickets'][$ticket_id] = ['spaces' => 1];
    $_REQUEST['user_email'] = $EM_Booking->booking_meta['registration']['user_email'];
    $_REQUEST['user_name'] = $EM_Booking->booking_meta['registration']['user_name'];
    $_REQUEST['dbem_phone'] = $EM_Booking->booking_meta['registration']['dbem_phone'];

    $EM_Booking->get_post();
    $EM_Booking->booking_spaces = 1;
    $post_validation = $EM_Booking->validate();
    do_action('em_booking_add', $EM_Event, $EM_Booking, $post_validation);
    $registration = em_booking_add_registration($EM_Booking);
    $EM_Bookings = $EM_Event->get_bookings();
    $EM_Bookings->add($EM_Booking);
}

function create_boooking_on_form_submit($contact_form, $result)
{
    $submission = WPCF7_Submission::get_instance();
    if ($submission && $submission->get_contact_form()->name() == "book-an-appoitment_copy") {
        $posted_data = $submission->get_posted_data();
        create_booking_for_event($_REQUEST['event_id'], $posted_data);
    }
}

add_shortcode('display_event', 'display_event_details');


function getAttachmentIdFromUrl($imageUrl)
{
    // Ensure this function is called within a WordPress environment
    $attachmentId = attachment_url_to_postid($imageUrl);
    return $attachmentId;
}

function downloadImage($url)
{
    $image_path = getThumbnailFileSystemPath($url);
    // $image_path = wp_get_attachment_image_src($attachId, 'thumbnail');
    //$image_path = wp_get_original_image_path($attachId);
    return $image_path;
}

function getThumbnailFileSystemPath($url, $size = 'thumbnail')
{
    // Get attachment ID from URL
    $attachId = getAttachmentIdFromUrl($url);
    if (!$attachId) return false; // Ensure attachment ID was found

    // Get the URL of the specified thumbnail size
    $image_info = wp_get_attachment_image_src($attachId, $size);
    if (!$image_info) return false; // Ensure image info was found

    $image_url = $image_info[0]; // Get the URL

    // Get the base directory for uploads
    $upload_dir = wp_upload_dir();
    $baseurl = $upload_dir['baseurl'];

    // Convert the URL to a relative path
    $relative_path = str_replace($baseurl, '', $image_url);

    // Convert the relative path to an absolute file system path
    $file_path = $upload_dir['basedir'] . $relative_path;

    return $file_path;
}

const SIZE_OPTIONS = [
    "eur" => [34, 36, 38, 40, 42, 44, 46],
    "usa" => [4, 6, 8, 10, 12, 14, 16],
];

function export_taxonomy_terms_to_json()
{
    $taxonomy = 'dress_collections'; // Replace with your taxonomy name
    $terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => false));

    if (empty($terms) || is_wp_error($terms)) {
        return json_encode(array('error' => 'No terms found.'));
    }

    $terms_data = array();

    foreach ($terms as $term) {
        $price_list_link = get_term_meta($term->term_id, 'price_list_link', true);
        $terms_data[] = array(
            'term_id' => $term->term_id,
            'name' => $term->name,
            'slug' => $term->slug,
            'price_list_link' => $price_list_link
        );
    }

    return json_encode($terms_data, JSON_PRETTY_PRINT);
}


function enqueue_fontawesome_thin_style()
{
    // Registers the style with WordPress
    wp_register_style('fontawesome-thin-css', get_template_directory_uri() . '/fontawesome/all.min.css', array(), null);

    // Enqueues the style so it is added to the head of the page
    wp_enqueue_style('fontawesome-thin-css');
}

// Add the action that tells WordPress to run your function during the CSS enqueueing phase
add_action('wp_enqueue_scripts', 'enqueue_fontawesome_thin_style');

function custom_menu_collection_image_shortcode($atts)
{

    // Extract the menu_id and initial_image attributes
    $atts = shortcode_atts(array(
        'menu_id' => '0',  // default to '0' if not set
        'initial-image' => '', // no default image
    ), $atts);

    // Prepare HTML output for the image container, including initial image setup
    $initialBackground = $atts['initial-image'] ? 'background-image: url(' . esc_url($atts['initial-image']) . ');' : '';
    $output = '<div id="menu-collection-image-container" style="max-width: 100%;width: auto; height: 200px; border: 1px solid #ccc; display: flex; align-items: center; justify-content: center;">';
    $output .= '<div id="menu-collection-display-image" style="width: 100%; height: 100%; ' . $initialBackground . ' background-size: contain; background-repeat: no-repeat; background-position: center top; transition: opacity 0.5s ease-in-out; opacity: 1;"></div>';
    $output .= '</div>';

    // Enqueue the JavaScript file
    wp_enqueue_script('custom-menu-image-js', get_template_directory_uri() . '/js/custom-menu-image.js', array('jquery'), null, true);
    // Localize script to pass menu ID and initial image to JavaScript
    wp_localize_script('custom-menu-image-js', 'menuData', array(
        'menuId' => $atts['menu_id'],
        'initialImage' => $atts['initial-image']
    ));

    return $output;
}

add_shortcode('menu-collection-hover-preview', 'custom_menu_collection_image_shortcode');
function import_taxonomy_terms_from_json($json_file)
{
    $json_data = file_get_contents($json_file);
    $terms = json_decode($json_data, true);

    if (is_null($terms)) {
        return 'Invalid JSON data.';
    }

    foreach ($terms as $term_data) {
        $term = get_term_by('slug', $term_data['slug'], 'dress_collections');

        if (!$term) {
            // Insert new term
            $term_data = wp_insert_term($term_data['name'], 'dress_collections', array('slug' => $term_data['slug']));
            if (is_wp_error($term_data)) {
                continue; // Skip on error
            }
            $term_id = $term_data['term_id'];
        } else {
            $term_id = $term->term_id;
        }

        // Update custom field
        update_term_meta($term_id, 'price_list_link', $term_data['price_list_link']);
    }

    return 'Import completed.';
}

function api_callings_scripts()
{
    wp_enqueue_script('score-script', get_template_directory_uri() . '/js/ScoreSaving.js', ['jquery'], NULL, TRUE);
    // Pass nonce to JS.
    wp_localize_script('score-script', 'CustomerFormCreds', [
        'nonce' => wp_create_nonce('wp_rest'),
    ]);
}

function sort_dresses_by_order($query)
{
    // Ensure we're modifying the main query and not in the admin area
    if (!is_admin() && $query->is_main_query()) {
        // Check if we're on the dresses archive or a taxonomy related to dresses
        if (is_post_type_archive('dresses')) {
            $query->set('meta_key', 'order');
            $query->set('orderby', 'meta_value_num');
            $query->set('order', 'ASC'); // Change to 'DESC' if needed
        }
    }
}

add_action('pre_get_posts', 'sort_dresses_by_order');

// Clear taxonomy archive cache on template load
add_action('template_redirect', 'clear_publisher_cache');
function clear_publisher_cache() {
    if (is_tax('publisher')) {
        // Prevent any caching
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        if (!defined('DONOTCACHEDB')) {
            define('DONOTCACHEDB', true);
        }
        if (!defined('DONOTMINIFY')) {
            define('DONOTMINIFY', true);
        }
        if (!defined('DONOTCDN')) {
            define('DONOTCDN', true);
        }
        if (!defined('DONOTCACHEOBJECT')) {
            define('DONOTCACHEOBJECT', true);
        }
        
        nocache_headers();
    }
}

function set_dress_featured_image($post_id)
{
    // Check if this is an autosave or a revision. If so, skip it.
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    // Check if the post type is 'dress'
    if (get_post_type($post_id) !== 'dresses') {
        return;
    }

    // Get the custom field 'dress_images'
    $dress_images = get_field('dress_images', $post_id);

    // Check if there are images in the 'dress_images' field
    if (!empty($dress_images)) {
        // Get the first image
        $first_image = $dress_images[0];

        // Set the featured image (post thumbnail) using the media ID
        set_post_thumbnail($post_id, $first_image['ID']);
    }
}

add_action('save_post', 'set_dress_featured_image');
add_action('wp_enqueue_scripts', 'api_callings_scripts');
//add_action('wp_head', 'hide_menu_item_based_on_country');
if (is_effective_admin()) {
    add_action('wp_head', function () {
        //update_dresses_order();
     //   update_dresses_from_collections_google_sheets();
        //  import_dealers_from_google_sheet("1Z7Tck_mxgWueoj102hZoZW-oWnZvuHDq1YTa96Zk0xU","Sheet1");
        //  file_put_contents("./taxcolections.json", export_taxonomy_terms_to_json());
        //  echo import_taxonomy_terms_from_json("./taxcolections.json");
  //update_dresses_order_sku();


//        $payload = get_field("order_data", 6062);
////        $payload = json_decode($payload, true);
//       $payload = get_field("order_data", 6192);
//        $payload = json_decode($payload, true);
//       process_and_send_to_google_sheets($payload);
////        dd($payload);
//        $excel = generateOrderExcel($payload);
//        send_order_email_with_template($payload, "bridal@riccasposa.com", "Ricca Ordeƒr", $excel);
//        dd($payload);

        //  update_dresses_from_collections_google_sheets();
        //  update_post_titles_from_excel();
        ///import_dealers_from_excel(__DIR__. "/files/updated.xlsx");
        //sync_collection_titles();
//        change_order_of_images_for_dress(3674, [
//            4=> 1
//        ]);
        //update_dresses_order();
//        $images = [3581, 3582, 3583];
//        $post_id = 3585;
//        $index = 0;
//// If "images" is a group field
//        $images_group = array();
//        foreach ($images as $img) {
//            $images_group['img_' . $index] = $img;
//            $index++;
//        }
//        update_field('images', $images_group, $post_id);
        // var_dump(geoip_detect2_get_info_from_current_ip());
        // exit;
        //  set_countries_for_dealers();
        //var_dump(generate_dealers_json());
        //exit;
        //   get_all_dresses();
//        import_dealers_from_json();
        //    sync_evening_stock_list();     //updateAllTermDescriptions("silhouette");
    });

    //read_all_prices();

    //translate_posts();
}