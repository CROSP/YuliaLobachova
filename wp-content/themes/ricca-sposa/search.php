<?php
/**
 * Search results page with card layout.
 * Displays publications as publication cards and posts as simple cards.
 *
 * @package Ricca_Sposa
 */
get_header();
?>

<div class="search-results-page">
    <div class="container">
        <section class="search-results-header">
            <div class="main-page-title-container">
                <h1 class="main-page-title_title search-results-title">
                    <?php printf( esc_html__( 'Search results for: %s', 'text-domain' ), '<span class="search-query">' . get_search_query() . '</span>' ); ?>
                </h1>
            </div>
        </section>

        <?php if ( have_posts() ) : ?>
            <div class="search-results-section">
                <div id="posts-container" class="search-results-grid publications-grid">
                    <?php
                    while ( have_posts() ) :
                        the_post();
                        if ( get_post_type() === 'publication' ) {
                            get_template_part( 'template-parts/publication', 'card' );
                        } else {
                            get_template_part( 'template-parts/content', 'search-card' );
                        }
                    endwhile;
                    ?>
                </div>
                <div class="search-results-navigation">
                    <?php the_posts_navigation(); ?>
                </div>
            </div>
        <?php else : ?>
            <div class="search-no-results">
                <?php get_template_part( 'template-parts/content', 'none' ); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
