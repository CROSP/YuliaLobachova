<?php
if (is_tax() || is_category() || is_tag()) {
    $term = get_queried_object();
    $term_title = $term->name;
    $term_description = $term->description;
}

if (!is_parent_collection($term)) {
    include "taxonomy.php";
    return;
}

get_header();
global $post;
$logo = get_field("logo",$term);
$names = array();
?>
<div class="entry-content container subbrand-page">
    <div class="subbrand-page__logo-wrapper">
        <img src="<?= $logo['sizes']['medium'] ?>" alt="<?= _e($term_title . " Collections"); ?>" class="subbrand-page__logo">
    </div>
    <h1 class="new-wedding-collections-section__title title title--h2 col-12"><?= _e($term_title . " Collections"); ?></h1>
    <p class="new-wedding-collections__description"><?= esc_html($term_description) ?></p>
    <div class="new-wedding-collections-section__collections row">
        <?php
        // Get child terms of the current term
        $child_terms = get_terms(array(
            'taxonomy' => $term->taxonomy,
            'hide_empty' => false,
            'parent' => $term->term_id,
            'orderby' => 'term_id',
            'order' => 'DESC'
        ));

        // Check if there are child terms
        if (!empty($child_terms)) {
            foreach ($child_terms as $child_term) {
                $collection_name = $child_term->name;
                $collection_image = get_field('image', $child_term);
                $collection_link = get_term_link($child_term);
                ?>
                <div class="collection-item col-md-4 col-12">
                    <div class="collection-item__wrapper">
                        <div class="collection-item__img-container">
                            <img src="<?= esc_url($collection_image['url']) ?>" alt="<?= esc_attr($collection_name) ?>"
                                 class="collection-item__img collection-item__img--base" loading="lazy">
                        </div>
                        <div class="collection-item__head">
                            <div class="collection-item__content">
                                <h3 class="collection-item__title"><?= esc_html($collection_name) ?></h3>
                                <div class="collection-item__cta">
                                    <a href="<?= esc_url($collection_link) ?>"
                                       class="collection-item__link button button--light-border-transform">
                                        <span><?= _e("Discover") ?></span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<p>No collections found.</p>';
        }
        ?>
    </div>
</div>
<?php
get_footer();
?>
