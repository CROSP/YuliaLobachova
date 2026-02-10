<?php
// Load the spreadsheet
require_once dirname(__DIR__) . "/inc/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

function get_previous_link_for_dress()
{
    $current_post_id = get_the_ID();
    $terms = get_the_terms($current_post_id, 'dress_collections');
    if (empty($terms) || is_wp_error($terms)) {
        return false;
    }
    $current_term = $terms[0];
    $dresses = get_posts(array(
        'post_type' => 'dresses',
        'numberposts' => -1,
        'order' => 'ASC',
        'meta_key' => 'order',
        'orderby' => 'meta_value_num',
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'id',
                'terms' => $current_term->term_id
            )
        )
    ));

    if (empty($dresses)) {
        return false;
    }

    return get_previous_post_in_array($dresses, $current_post_id);
}

function parse_titles_and_save_sku()
{
    // Query to get all posts of type 'dresses'
    $args = array(
        'post_type' => 'dresses',
        'posts_per_page' => -1
    );

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title($post_id);

            // Regular expression to extract name and code
            if (preg_match('/^([A-Za-z\s]+)\s+([A-Z]?\d{2}-\d{3}(\(\d\))?)$/', $title, $matches)) {
                $name = isset($matches[1]) ? trim($matches[1]) : '';
                $code = $matches[2];


                $name = str_replace("WEDDING DRESS", "", $name);
                $name = str_replace("EVENING DRESS", "", $name);
                $name = str_replace("Evening dress", "", $name);
                $name = trim($name);
                // Update the post title if a name exists
                if (!empty($name)) {
                    $new_title = $name;
                    $post_data = array(
                        'ID' => $post_id,
                        'post_title' => $new_title
                    );
                    wp_update_post($post_data);
                }
                if (!empty($code)) {
                    update_field('sku', $code, $post_id);
                }
            }
        }

        wp_reset_postdata();
    }
}

add_action('init', function () {
    if (is_effective_admin()) {
        //  parse_titles_and_save_sku();
    }
});

function get_previous_post_in_array($posts, $current_post_id)
{
    $previous_post = false;
    foreach ($posts as $index => $post) {
        if ($post->ID == $current_post_id) {
            if (isset($posts[$index - 1])) {
                $previous_post = $posts[$index - 1];
            }
            break;
        }
    }

    if ($previous_post) {
        return $previous_post;
    }

    return false;
}

function get_next_post_in_array($posts, $current_post_id)
{
    $current_key = null;

    // Find the key of the post with the given ID
    foreach ($posts as $key => $post) {
        if ($post->ID == $current_post_id) {
            $current_key = $key;
            break;
        }
    }

    // If the post with the given ID was not found, return false
    if ($current_key === null) {
        return false;
    }

    // If there is a next post, return it
    if (isset($posts[$current_key + 1])) {
        return $posts[$current_key + 1];
    }

    // If there is no next post (i.e., the current post is the last one), return the first post
    return reset($posts);
}

function get_next_link_for_dress()
{
    $current_post_id = get_the_ID();
    $terms = get_the_terms($current_post_id, "dress_collections");
    if (empty($terms) || is_wp_error($terms)) {
        return false;
    }
    $current_term = $terms[0];
    $dresses = get_posts(array(
        'post_type' => 'dresses',
        'numberposts' => -1,
        'order' => 'ASC',
        'meta_key' => 'order',
        'orderby' => 'meta_value_num',
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'id',
                'terms' => $current_term->term_id
            )
        )
    ));

    if (empty($dresses)) {
        return false;
    }

    return get_next_post_in_array($dresses, $current_post_id);
}


// Function to update dress details
function update_dress_details_from_excel($worksheet)
{
    $highestRow = $worksheet->getHighestRow();
    for ($row = 2; $row <= $highestRow; $row++) {
        $dressCode = trim($worksheet->getCellByColumnAndRow(1, $row)->getValue());
        $dressName = trim($worksheet->getCellByColumnAndRow(2, $row)->getValue());
        $description = trim($worksheet->getCellByColumnAndRow(3, $row)->getValue());
        $silhouette = trim($worksheet->getCellByColumnAndRow(4, $row)->getValue());
        $fabric = trim($worksheet->getCellByColumnAndRow(5, $row)->getValue());
        $colour = trim($worksheet->getCellByColumnAndRow(6, $row)->getValue());

        // Convert values to slugs
        $silhouette_slug = sanitize_title($silhouette);
        $fabric_slug = sanitize_title($fabric);
        $colour_slug = sanitize_title($colour);

        // Find the post by title (dress name)
        $args = array(
            'post_type' => 'dresses',
            's' => $dressName,
        );

        $query = new WP_Query($args);
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                // Update post content
                $post_data = array(
                    'ID' => $post_id,
                    'post_content' => $description,
                );
                wp_update_post($post_data);

                // Find existing terms by slug and assign them to the post
                $silhouette_term = get_term_by('slug', $silhouette_slug, 'silhouette');
                if (!$silhouette_term) {
                    $silhouette_term = wp_insert_term(ucwords($silhouette), 'silhouette', array('slug' => $silhouette_slug));
                }

                $fabric_term = get_term_by('slug', $fabric_slug, 'dress_fabric');
                if (!$fabric_term) {
                    $fabric_term = wp_insert_term(ucwords($fabric), 'dress_fabric', array('slug' => $fabric_slug));
                }

                $colour_term = get_term_by('slug', $colour_slug, 'dress_colour');

                if (!$colour_term) {
                    $colour_term = wp_insert_term(ucwords($colour), 'dress_colour', array('slug' => $colour_slug));
                }

                if (is_array($silhouette_term)) {
                    wp_set_post_terms($post_id, [$silhouette_term['term_id']], 'silhouette', false);
                } else {
                    wp_set_post_terms($post_id, [$silhouette_term->term_id], 'silhouette', false);
                }

                if (is_array($fabric_term)) {
                    wp_set_post_terms($post_id, [$fabric_term['term_id']], 'dress_fabric', false);
                } else {
                    wp_set_post_terms($post_id, [$fabric_term->term_id], 'dress_fabric', false);
                }

                if (is_array($colour_term)) {
                    wp_set_post_terms($post_id, [$colour_term['term_id']], 'dress_colour', false);
                } else {
                    wp_set_post_terms($post_id, [$colour_term->term_id], 'dress_colour', false);
                }

                echo "Updated post ID: " . $post_id . "\n";
            }
        } else {
            echo "No post found for dress title: " . $dressName . " " . $dressCode . "\n";
        }
        wp_reset_postdata();
    }
}

// Hook the function to a WordPress action or run it directly
//add_action('init', 'update_dress_details_from_excel_function');

function update_dress_details_from_excel_function()
{
    $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load(get_template_directory() . "/files/softflow.xlsx");
    $worksheet = $spreadsheet->getActiveSheet();
    update_dress_details_from_excel($worksheet);
}

function render_silhouette_filter_option($option, $default)
{
    $term = get_term_by('slug', $option->value, 'silhouette');
    $image = get_field('silhouette_icon', $term);
    $image_html = '<img class="silhouette-option__image" src="' . esc_url($image['url']) . '" alt="' . esc_attr($term->name) . '">';

    // Insert the image HTML inside the label tag in the default string
    $default = preg_replace('/(<\/label>)/', $image_html . '$1', $default);

    return $default;
}


function sf_render_checkbox($content, $args)
{
    $option = $args['option'];
    $args = $args['args'];
    $arg_field = str_replace("_sft_", "", $args['name']);
    $post_type = get_archive_post_type();
    if ($post_type == "dresses" && $arg_field == "silhouette") {
        return render_silhouette_filter_option($option, $content);
    }
    return $content;
}

add_filter('sf_checkbox_render', 'sf_render_checkbox', 10, 2);
