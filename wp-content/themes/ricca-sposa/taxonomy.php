<?php
/**
 * The template for displaying taxonomy archive pages.
 *
 * @package YourThemeName
 */

get_header(); ?>

    <main id="main" class="site-main" role="main">

        <?php if (have_posts()) : ?>

        <header class="page-header">
            <?php
            the_archive_title('<h1 class="page-title main-page-title_title">', '</h1>');
            the_archive_description('<div class="row taxonomy-description">', '</div>');
            ?>
        </header><!-- .page-header -->
        <div id="content-container" class="container posts-container">
            <div class="row">
                <?php
                /* Start the Loop */
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/content', get_post_type());

                endwhile;
                else :

                    get_template_part('template-parts/content', 'none');

                endif; ?>
            </div>
            <div class="row">
                <?php archive_posts_navigation(); ?>
            </div>
        </div>
    </main>

<?php
get_footer();
