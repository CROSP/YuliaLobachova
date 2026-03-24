<?php
/**
 * Dress search results page.
 *
 * @package Ricca_Sposa
 */
get_header();
?>
<div class="search-results-page">
    <div class="container">
        <section class="mb-5">
            <div class="main-page-title-container">
                <div class="main-page-title">
                    <h1 class="main-page-title_title">
                        <?php _e('Search results for', 'text-domain'); ?>: "<?php the_search_query(); ?>"
                    </h1>
                </div>
            </div>
        </section>

        <?php if (have_posts()) { ?>
            <div class="row" id="posts-container">
                <?php while (have_posts()) {
                    the_post();
                    get_template_part('template-parts/content', 'dresses');
                } ?>
            </div>
            <div class="row my-5">
                <?php the_posts_navigation(); ?>
            </div>
        <?php } else {
            get_template_part('template-parts/content', 'none');
        } ?>
    </div>
</div>

<?php get_footer(); ?>
