<?php get_header(); ?>
<?php //dynamic_sidebar('filter_taxonomy'); ?>
    <section class="single-event-item">
        <div class="container">

            <section class="mb-1 mt-5">
                <div class="main-page-title-container">
                    <div class="main-page-title">
                        <h1 class="main-page-title_title">
                            <?php echo get_the_title(); ?>
                        </h1>
                    </div>
                </div>
            </section>
            <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    <div class="entry-content">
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
        <script>
            $(document).ready(function() {
                // When mouse enters .em-item-image
                if($(".overlay-play-button__overlay").length) {
                    $('.em-item-image').hover(function() {
                        // Find the img element within it and hide it
                        $(this).find('img').css({
                            'opacity': '0',
                            'z-index': '-1'
                        });

                        // Find the .overlay-play-button__overlay within it and hide it
                        $(this).find('.overlay-play-button__overlay').css({
                            'opacity': '0',
                            'z-index': '-1'
                        });

                        // Find the video within .video-container and play it
                        $(this).find('.video-container video').get(0).play();
                        // Show the video container
                        $(this).find('.video-container').css({
                            'opacity': '1',
                            'z-index': '1'
                        });

                    }, function() {
                        // When mouse leaves .em-item-image
                        // Find the img element within it and show it
                        $(this).find('img').css({
                            'opacity': '1',
                            'z-index': '1'
                        });

                        // Find the .overlay-play-button__overlay within it and show it
                        $(this).find('.overlay-play-button__overlay').css({
                            'opacity': '1',
                            'z-index': '1'
                        });

                        // Find the video within .video-container and pause it
                        $(this).find('.video-container video').get(0).pause();
                        // Hide the video container
                        $(this).find('.video-container').css({
                            'opacity': '0',
                            'z-index': '-1'
                        });
                    });
                }
            });
        </script>
    </section>
<?php get_footer(); ?>