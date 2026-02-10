<?php
/* Template Name: Latest Collections Lead */
?>

<?php get_header();

$args = array(
    'taxonomy' => 'dress_collections',
    'hide_empty' => false,
    'meta_query' => array(
        array(
            'key' => 'display_on_home_page',
            'value' => '1',
            'compare' => '=='
        )
    )
);

$collections = get_terms($args);
if (!empty($collections) && !is_wp_error($collections)) :

    usort($collections, function ($a, $b) {
        $a_order = intval(get_field('sort_order', $a));
        $b_order = intval(get_field('sort_order', $b));
        return $a_order - $b_order;
    });
    $collections = array_filter($collections, function ($collection) {
        return !str_contains($collection->name, "Evening");
    });
    $counter = 0;
    $half_counter = 0;
    $tiktok = get_field('tiktok', 'option');
    $instagram = get_field('instagram', 'option');
    $spotify = get_field('spotify', 'option');

endif; ?>

<style>
    @media (max-width: 768px) {
        .read-more-button {
            display: block;
            margin: 10px 0;
            cursor: pointer;
            color: #000;
            text-decoration: underline;
        }

        .full-content {
            display: none;
        }

        .full-content p {
            margin-top: 0;
        }

        .expanded .full-content {
            display: block;
        }

        .expanded .trimmed-content {
            display: none;
        }
    }

    .contact-ricca-info__collections {
        text-align: center;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
    }

    .social-media-links {
        text-align: center;
        margin-top: 20px;
    }

    .social-media-links a {
        margin: 0 10px;
        color: #000;
        font-size: 24px;
        transition: color 0.3s ease;
    }

    .social-media-links a:hover {
        color: #ff5a5f; /* Change the hover color as needed */
    }

    .main-page-title_title {
        color: white;
    }

    @media (min-width: 768px) {
        .read-more-button {
            display: none;
        }

        .full-content {
            display: block;
        }

        .full-content p {
            margin-top: 0;
        }

        .trimmed-content {
            display: none;
        }
    }
</style>
<div class="lead-page-bg-wrapper row">
    <section class="container main-section">
        <h1 class="page-title main-page-title_title"><?php the_title() ?></h1>

        <div class="contact-ricca-info entry-content static-content row">
            <div class="contact-ricca-info__content col-24 text-center">
                <div class="contact-ricca-info__description">
                    <?php
                    $full_content = get_the_content();
                    $trimmed_content = wp_trim_words($full_content, 20, '...'); // Adjust the number of words as needed
                    ?>
                    <div class="trimmed-content">
                        <?php echo $trimmed_content; ?>
                    </div>
                    <div class="full-content">
                        <?php echo $full_content; ?>
                    </div>
                    <span class="read-more-button"><?php _e("Read More"); ?></span>
                </div>
                <div class="contact-ricca-info__collections">
                    <?php foreach ($collections as $collection) : ?>
                        <a href="<?= get_term_link($collection) ?>"
                           class="contact-ricca-info__collection-button button button--rounded">
                            <img decoding="async" class="collections-icon" alt="Event collections"
                                 src="/wp-content/uploads/2024/05/dress-clothing-clothes-svgrepo-com-1.svg"><span><?= $collection->name ?></span>
                        </a>

                    <?php endforeach; ?>
                    <a href="/dresses"
                       class="contact-ricca-info__collection-button button button--rounded">
                        <img decoding="async" class="collections-icon" alt="Event collections"
                             src="/wp-content/uploads/2024/05/dress-clothing-clothes-svgrepo-com-1.svg"><span>All wedding dresses</span>
                    </a>
                </div>

                <div class="social-media-links">
                    <a href="<?= esc_url($tiktok); ?>" target="_blank" aria-label="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <a href="<?= esc_url($instagram); ?>" target="_blank" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="<?= esc_url($spotify); ?>" target="_blank" aria-label="Spotify">
                        <i class="fab fa-spotify"></i>
                    </a>
                </div>

            </div>
        </div>
        <div class="row">

        </div>
    </section>

</div>


<?php get_footer(); ?>
