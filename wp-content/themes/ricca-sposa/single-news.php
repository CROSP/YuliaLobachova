<?php get_header(); ?>
<?php //dynamic_sidebar('filter_taxonomy');

$video_id = get_post_meta(get_the_ID(), 'video', true);
$video_url = wp_get_attachment_url($video_id);

?>
<?php if (!empty($video_url)) : ?>
    <div class="container-fluid video-fluid-container">
        <div class="video-container">
            <video autoplay muted loop id="new-vidoe" style="width:100%">
                <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>
            <div class="video-overlay"></div>
            <div class="video-title main-page-title">
                <h1 class="main-page-title_title"><?php echo get_the_title(); ?></h1>
                <h2 class="main-page-title__date"><?php echo get_the_date('F j, Y'); ?></h2>
            </div>
        </div>
    </div>
<?php endif; ?>
<section class="single-news-item <?php echo(!empty($video_url) ? '  video-header' : '') ?>">

    <div class="container">
        <?php if (empty($video_url)) : ?>
            <section class="mb-1 mt-3 row">
                <div class="col-12 image-container col-md-12">
                    <?php
                    if (has_post_thumbnail()) {
                        the_post_thumbnail('large');
                    }
                    ?>
                </div>
                <div class="main-page-title-container col-12 col-md-12">
                    <div class="main-page-title">
                        <h1 class="main-page-title_title">
                            <?php echo get_the_title(); ?>
                        </h1>
                        <h2 class="main-page-title__date"><?php echo get_the_date('F j, Y'); ?></h2>
                    </div>
                </div>
            </section>
        <?php endif; ?>
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <div class="entry-content single-news-item__content">
                    <?php
                    the_content(
                        sprintf(
                            wp_kses(
                            /* translators: %s: Post title. Only visible to screen readers. */
                                __('Continue reading<span class="screen-reader-text"> "%s"</span>', 'twentynineteen'),
                                array(
                                    'span' => array(
                                        'class' => array(),
                                    ),
                                )
                            ),
                            get_the_title()
                        )
                    );

                    wp_link_pages(
                        array(
                            'before' => '<div class="page-links">' . __('Pages:', 'twentynineteen'),
                            'after' => '</div>',
                        )
                    );
                    ?>
                </div><!-- .entry-content -->
            </article>
        <?php endwhile; endif; ?>
    </div>
</section>
<script>
    $(document).ready(function () {
        if ($(window).width() <= 768) {
            if ($(".video-fluid-container").length) {
                var headerHeight = $(".header").height();

                $(".video-fluid-container").css({
                    "top": (headerHeight),
                })
                $(".single-event-item").css({
                    "top": (headerHeight),
                })
            }
        }
    });
</script>
<?php get_footer(); ?>
