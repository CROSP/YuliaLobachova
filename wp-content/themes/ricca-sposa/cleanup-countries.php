<?php
/**
 * Standalone script to cleanup invalid country terms
 * Run: wp eval-file wp-content/themes/ricca-sposa/cleanup-countries.php
 */

require_once(__DIR__ . '/../../../wp-load.php');

// Get all country terms
$terms = get_terms([
    'taxonomy' => 'country',
    'hide_empty' => false,
]);

if (is_wp_error($terms)) {
    echo "Error: Failed to get country terms: " . $terms->get_error_message() . "\n";
    exit(1);
}

// Get valid country names from all dealers (countries that have valid geocoded data)
$valid_countries = [];
$dealers = get_posts([
    'post_type' => 'dealer',
    'posts_per_page' => -1,
    'post_status' => 'any',
]);

foreach ($dealers as $dealer) {
    $country_short = get_field('country', $dealer->ID);
    $country_terms = get_the_terms($dealer->ID, 'country');
    if ($country_terms && !is_wp_error($country_terms)) {
        foreach ($country_terms as $term) {
            // Only consider countries that have valid ISO codes (2-3 characters)
            if ($country_short && strlen($country_short) >= 2 && strlen($country_short) <= 3) {
                $valid_countries[$term->name] = true;
            }
        }
    }
}

$removed_count = 0;
$kept_count = 0;

foreach ($terms as $term) {
    $term_name = $term->name;
    
    // Check if it's a valid country name
    $is_invalid = false;
    
    // Check length
    if (strlen(trim($term_name)) < 2 || strlen(trim($term_name)) > 50) {
        $is_invalid = true;
    }
    
    // Check if it matches a dealer name
    $dealer_check = get_page_by_title($term_name, OBJECT, 'dealer');
    if ($dealer_check) {
        $is_invalid = true;
    }
    
    // Check if it's in our valid countries list (if we have dealers)
    if (!empty($valid_countries) && !isset($valid_countries[$term_name])) {
        // If we have dealers but this country isn't associated with any valid dealer, it might be invalid
        // But be careful - only remove if it has no dealers assigned
        $term_dealers = get_posts([
            'post_type' => 'dealer',
            'posts_per_page' => -1,
            'tax_query' => [
                [
                    'taxonomy' => 'country',
                    'field' => 'term_id',
                    'terms' => $term->term_id,
                ],
            ],
        ]);
        
        // If term has no dealers and isn't in valid list, it's likely invalid
        if (empty($term_dealers) && !isset($valid_countries[$term_name])) {
            $is_invalid = true;
        }
    }
    
    if ($is_invalid) {
        echo "Removing invalid country: '{$term_name}' (ID: {$term->term_id})\n";
        $result = wp_delete_term($term->term_id, 'country');
        if (is_wp_error($result)) {
            echo "Warning: Failed to delete term '{$term_name}': " . $result->get_error_message() . "\n";
        } else {
            $removed_count++;
        }
    } else {
        $kept_count++;
    }
}

echo "\nCleanup complete. Removed {$removed_count} invalid countries, kept {$kept_count} valid countries.\n";




