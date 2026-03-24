<?php
/* Template Name: Homepage */
?>

<?php get_header(); ?>


<?php global $post; ?>

<?php
$video_main = get_field('video_main');
$video_hero_details = get_field('video_hero_details');
$featured_image_url = $video_hero_details['cover_image']['url'];


// Check if Black Friday mode is enabled
$enable_black_friday = get_field('enable_black_friday_mode');

if ($enable_black_friday) {
    // Include Black Friday hero template part
    get_template_part('template-parts/black-friday-hero');
} else {
    ?>
    <div class="slider-hero">
        <img src="/wp-content/uploads/2024/10/YL-Vector.svg" class="slider-placeholder" alt="Loading"/>
        <?php echo do_shortcode('[rev_slider alias="lingerie-store-website-slider"][/rev_slider]'); ?>
    </div>
    <script>
        jQuery(document).on('ready', function () {
            jQuery('.rev_slider').on('revolution.slide.onloaded', function () {
                jQuery('.slider-placeholder').fadeOut();
            });
        });
    </script>

<?php } ?>

<div class="container">
    <div class=" new-wedding-collections-section">
        <h2 class="new-wedding-collections-section__title title title--h2 col-12"><?= _e("Latest Wedding Gowns"); ?></h2>
        <div class="new-wedding-collections-section__dresses row">
            <?php
            // Query for the latest 'dresses' posts
            $args = array(
                'post_type' => 'dresses',
                'posts_per_page' => 4, // Adjust this to the number of dresses you want to display
                'orderby' => 'date',
                'order' => 'DESC'
            );

            $latest_dresses = new WP_Query($args);

            if ($latest_dresses->have_posts()) :
                while ($latest_dresses->have_posts()) : $latest_dresses->the_post();
                    // Use template part to display the dress
                    get_template_part('template-parts/content', get_post_type(), 'excerpt');
                endwhile;
            else : ?>
                <p><?php _e("No dresses found."); ?></p>
            <?php endif;
            wp_reset_postdata(); ?>
        </div>
    </div>
</div>

<?php
$args = array(
    'post_type' => 'news',
    'posts_per_page' => 3,
    'orderby' => 'date',
    'order' => 'DESC'
);
$news_query = new WP_Query($args);

if ($news_query->have_posts()) : ?>
    <div class=" news-section__wrapper">
        <div class="news news-section container">
            <h2 class="news-section__title title title--h2 col-12"><?= _e("Latest news"); ?></h2>
            <div class="row news__wrapper">
                <?php while ($news_query->have_posts()) : $news_query->the_post(); ?>
                    <div class="news-item col-12 col-md-4">
                        <a href="<?php the_permalink(); ?>" class="news-item__link">
                            <?php if (has_post_thumbnail()) : ?>
                                <div class="news-item__image">
                                    <?php the_post_thumbnail('full'); ?>
                                </div>
                            <?php endif; ?>
                            <h3 class="news-item__title"><?php the_title(); ?></h3>
                        </a>
                        <p class="news-item__date"><?php echo get_the_date('F j, Y'); ?></p>
                        <a href="<?php the_permalink(); ?>"
                           class="news-item__link button button--light"><span><?= _e("Read More") ?></span></a>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="row news-section__all-news">
                <div class="col-12">
                    <a href="/news" class="news-all-button button button--light"><span><?= _e("All news") ?></span></a>
                </div>
            </div>
        </div>
    </div>
    <?php
    wp_reset_postdata();
endif; ?>


<div class="latest-events">

    <h2 class="latest-events__title title title--h2 col-12"><?= _e("Our events"); ?></h2>
    <div class="latest-events__wrapper container">
        <?php
        em_events(['limit' => 3, 'scope' => 'all']);
        ?>
    </div>

</div>


<?php
get_footer(); ?>
