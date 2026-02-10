<?php
/* Template Name: Featured Image */
?>
<?php get_header(); ?>

<div class="featured-image-post__featured-image">
    <?php if (has_post_thumbnail()) {
        the_post_thumbnail('full');
    } ?>
    <div class="featured-image-post__title">
        <?php the_title(); ?>
    </div>
</div>
<div id="primary" class="content-area container static-content">
    <main id="main" class="site-main" role="main">
        <?php
        while (have_posts()) :
            the_post();
            ?>
            <article class="featured-image-post">
                <div class="featured-image-post__content">
                    <?php the_content(); ?>
                </div>
            </article>

        <?php endwhile; ?>

    </main><!-- #main -->
</div><!-- #primary -->

<?php get_footer(); ?>
