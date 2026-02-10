<?php
/**
 * Archive template for Publications
 * File: archive-publication.php
 */

get_header(); ?>

    <div class="publications-archive">
        <div class="container">
            <header class="archive-header">
                <h1 class="archive-title"><?php post_type_archive_title(); ?></h1>
                <?php if (get_the_archive_description()) : ?>
                    <div class="archive-description">
                        <?php the_archive_description(); ?>
                    </div>
                <?php endif; ?>
            </header>

            <?php if (have_posts()) : ?>
                <div class="publications-grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <?php get_template_part('template-parts/publication', 'card'); ?>
                    <?php endwhile; ?>
                </div>

                <?php
                // Pagination
                the_posts_pagination(array(
                    'mid_size' => 2,
                    'prev_text' => __('Previous', 'textdomain'),
                    'next_text' => __('Next', 'textdomain'),
                ));
                ?>

            <?php else : ?>
                <div class="no-publications">
                    <p><?php _e('No publications found.', 'textdomain'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .publications-archive {
            padding: 60px 0;
        }
        

        .archive-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .archive-title {
            font-size: 3rem;
            color: #333;
            margin-bottom: 20px;
            font-weight: 300;
        }

        .archive-description {
            font-size: 1.1rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }

        .publications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 40px;
            margin-bottom: 60px;
        }

        /* Desktop: 3 items per row */
        @media (min-width: 1200px) {
            .publications-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Tablet: 2 items per row */
        @media (max-width: 1199px) and (min-width: 768px) {
            .publications-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 30px;
            }
        }

        /* Mobile: 1 item per row */
        @media (max-width: 767px) {
            .publications-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .archive-title {
                font-size: 2rem;
            }

            .publications-archive {
                padding: 40px 0;
            }
        }

        .no-publications {
            text-align: center;
            padding: 60px 0;
            color: #666;
            font-size: 1.1rem;
        }
        
    </style>

<?php get_footer(); ?>