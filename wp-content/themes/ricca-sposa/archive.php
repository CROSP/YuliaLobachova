<?php
/**
 * The template for displaying archive pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package WordPress
 * @subpackage Twenty_Twenty_One
 * @since Twenty Twenty-One 1.0
 */

get_header();

$description = get_the_archive_description();
?>

<?php

if (have_posts()) : ?>

    <header class="page-header alignwide">
        <?php
        $post_type = get_post_type_object(get_archive_post_type());
        if ($post_type) {
            echo '<h1 class="page-title main-page-title_title">' . esc_html($post_type->labels->name) . '</h1>';
        }
         ?>
        <?php if ($description) : ?>
            <div class="archive-description"><?php echo wp_kses_post(wpautop($description)); ?></div>
        <?php endif; ?>
    </header>

    <div class="container posts-container">
        <div id="post-container" class="row ">
            <?php
            while (have_posts()) : ?>
                <?php the_post(); ?>
                <?php get_template_part('template-parts/content', get_post_type(), 'excerpt'); ?>
            <?php endwhile; ?>
        </div>
        <div class="row">
            <?php archive_posts_navigation(); ?>
        </div>
    </div>

<?php else : ?>
    <?php get_template_part('template-parts/content-none'); ?>
<?php endif; ?>

<?php
get_footer();