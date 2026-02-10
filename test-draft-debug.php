<?php
/**
 * Test script to debug draft collections
 * Access via: http://your-site.local/test-draft-debug.php
 */

// Load WordPress
require_once('wp-load.php');

echo "<h1>Draft Collections Debug</h1>";

// Check if taxonomy exists
if (!taxonomy_exists('dress_collections')) {
    echo "<p style='color:red;'>ERROR: Taxonomy 'dress_collections' does not exist!</p>";
    exit;
}

echo "<p style='color:green;'>Taxonomy 'dress_collections' exists</p>";

// Get all terms
$all_terms = get_terms(array(
    'taxonomy' => 'dress_collections',
    'hide_empty' => false,
));

if (is_wp_error($all_terms)) {
    echo "<p style='color:red;'>ERROR: " . $all_terms->get_error_message() . "</p>";
    exit;
}

echo "<h2>Total Collections: " . count($all_terms) . "</h2>";

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Term ID</th><th>Name</th><th>Slug</th><th>is_draft (direct)</th><th>is_draft (taxonomy_ID)</th><th>is_draft (term_ID only)</th><th>Result</th></tr>";

foreach ($all_terms as $term) {
    $is_draft_1 = get_field('is_draft', $term);
    $is_draft_2 = get_field('is_draft', 'dress_collections_' . $term->term_id);
    $is_draft_3 = get_field('is_draft', $term->term_id);

    $final_result = is_collection_draft($term) ? 'DRAFT' : 'Published';

    echo "<tr>";
    echo "<td>{$term->term_id}</td>";
    echo "<td>{$term->name}</td>";
    echo "<td>{$term->slug}</td>";
    echo "<td>" . var_export($is_draft_1, true) . "</td>";
    echo "<td>" . var_export($is_draft_2, true) . "</td>";
    echo "<td>" . var_export($is_draft_3, true) . "</td>";
    echo "<td style='background:" . ($final_result == 'DRAFT' ? 'yellow' : 'lightgreen') . "'><strong>{$final_result}</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<h2>Draft Collection IDs (from function):</h2>";
$draft_ids = get_draft_collection_term_ids();
echo "<pre>" . print_r($draft_ids, true) . "</pre>";
