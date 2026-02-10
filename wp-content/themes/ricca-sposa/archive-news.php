<?php
get_header();
?>

    <script>
        jQuery(document).ready(function ($) {
            // Toggle the share popup
            $('.custom-share-button').on('click', function () {
                $(this).find('.share-popup').toggle();
            });

            // Share functionality
            $('.share-popup a').on('click', function(e) {
                e.preventDefault();
                var closestReadMoreUrl = $(this).closest('.pxl-grid-item').find('.btn-readmore').attr('href');
                var socialNetwork = $(this).data('network');

                if (socialNetwork === 'facebook') {
                    window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(closestReadMoreUrl), 'facebook-share-dialog', 'width=800,height=600');
                } else if (socialNetwork === 'twitter') {
                    var text = document.title; // Modify as needed
                    window.open('https://twitter.com/intent/tweet?url=' + encodeURIComponent(closestReadMoreUrl) + '&text=' + encodeURIComponent(text), 'twitter-share-dialog', 'width=800,height=600');
                }
                // Add more networks as needed
            });

            // Close the popup when clicking outside
            $(document).on('click', function (event) {
                if (!$(event.target).closest('.custom-share-button').length) {
                    $('.share-popup').hide();
                }
            });
        });
    </script>
    <div class="container">
        <section class="mb-1 mt-5">
            <div class="main-page-title-container">
                <div class="main-page-title">
                    <h1 class="main-page-title_title">
                        <?php echo post_type_archive_title(); ?>
                    </h1>
                </div>
            </div>
        </section>
        <div class="news-list row">
            <?php if (have_posts()) : ?>
                <?php while (have_posts()) : ?>
                    <?php the_post(); ?>
                    <?php get_template_part('templates/news', 'item'); ?>
                <?php endwhile; ?>
            
                <?php $args = array(
                'show_all' => true,
                'end_size' => 1,
                'mid_size' => 0,
                'prev_next' => false,
                'prev_text' => '',
                'next_text' => '',
                'add_args' => false,
                'add_fragment' => '',
                'before_page_number' => '',
                'after_page_number' => '',
                'screen_reader_text' => '',
            )
                ?>
                <div class="pagination-wrapp">
                    <?php the_posts_pagination($args); ?>
                </div>

            <?php else : ?>
                <?php get_template_part('template/content-none'); ?>
            <?php endif; ?>

        </div>
    </div>

<?php
get_footer();