<?php
/* Template Name: Price List Collections Lead */
?>

<?php get_header();

// Define the collections as an array of arrays with links and names
$collections = [
    ['name' => 'Love by RS 2025 Price List', 'link' => 'https://drive.google.com/file/d/1QMYF6g5sTnPHLnTrkpufPv9D3OuL8ZT2/view?usp=drivesdk'],
    ['name' => 'Couture RS 2025 Price List', 'link' => 'https://drive.google.com/file/d/1xwGaAIILArFO8Wyw8id8HW5fnj6us5cl/view?usp=drivesdk'],
    ['name' => 'Atelier RS 2025 Price List', 'link' => 'https://drive.google.com/file/d/1iSFYxBJ188qTTlMypF-GYn1PCMS5joV9/view?usp=drivesdk'],
    ['name' => 'Evening 2025 List', 'link' => 'https://drive.google.com/file/d/1Lr5SFrJ0IZ4CnMqAFgEDfwUkhKJC8WAP/view?usp=drivesdk']
];

// Social media links
$tiktok = get_field('tiktok', 'option');
$instagram = get_field('instagram', 'option');
$spotify = get_field('spotify', 'option');

?>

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
                        <a href="<?= esc_url($collection['link']) ?>" target="_blank"
                           class="contact-ricca-info__collection-button button button--rounded">
                            <img decoding="async" class="collections-icon" alt="Event collections"
                                 src="/wp-content/uploads/2024/05/dress-clothing-clothes-svgrepo-com-1.svg">
                            <span><?= esc_html($collection['name']) ?></span>
                        </a>
                    <?php endforeach; ?>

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
