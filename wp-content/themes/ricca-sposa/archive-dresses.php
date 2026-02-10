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

    <div id="posts-container" class="container posts-container">
        <div class="row">
            <div class="col-12 filter-button-container">
                <button class="filter-button">
                    <i class="fa-thin fa-filter-list"></i>
                    <?= _e("Filters") ?>
                </button>
            </div>
            <div id="filter-content" class="filter-content" style="display:none" class=" col-12">
                <header><?= _e("Filters") ?></header>
                <section><?php echo do_shortcode('[searchandfilter id="5181"]') ?></section>
                <footer></footer>
            </div>
        </div>
        <div class="row">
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
    <div class="row not-found">
        <h1 class="page-title main-page-title_title"><?= _e("Dresses not found, try change filters"); ?></h1>
    </div>
    <div class="row">
        <div class="col-12 filter-button-container">
            <button class="filter-button">
                <i class="fa-thin fa-filter-list"></i>
                <?= _e("Filters") ?>
            </button>
        </div>
        <div id="filter-content" class="filter-content" style="display:none" class=" col-12">
            <header><?= _e("Filters") ?></header>
            <section><?php echo do_shortcode('[searchandfilter id="5181"]') ?></section>
            <footer></footer>
        </div>
    </div>
<?php endif; ?>
    <script>
        $(document).ready(function () {
            $(".searchandfilter > ul ").accordionjs({
                closeAble: true,
                ignoreItems: [".sf-field-reset"]
            });
            const slideOutPanel = $('#filter-content').SlideOutPanel({
                slideFrom: 'right'
            });
            $(".filter-button").click(function () {
                slideOutPanel.toggle();
            })
        });

    </script>
<?php
get_footer();