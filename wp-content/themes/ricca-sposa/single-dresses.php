<?php
get_header();
global $post;

// Fetching terms associated with the dress
$postTerms = wp_get_post_terms($post->ID, 'dress_collections');
if (is_wp_error($postTerms)) {
    $postTerms = [];
}
$next_dress = get_next_link_for_dress();
$previous_dress = get_previous_link_for_dress();

$silhouettes = wp_get_post_terms($post->ID, 'silhouette');
if (is_wp_error($silhouettes)) {
    $silhouettes = [];
}

$colors = wp_get_post_terms($post->ID, 'dress_colour');
if (is_wp_error($colors)) {
    $colors = [];
}

$fabrics = wp_get_post_terms($post->ID, 'dress_fabric');
if (is_wp_error($fabrics)) {
    $fabrics = [];
}

$dressVideoID = get_field("dress_video"); // This should return the attachment ID
$dressImages = get_field('dress_images');
$dressNumber = get_field('sku');
$featured_image_url = !empty($dressImages) ? esc_url($dressImages[0]['url']) : '';

// Fetch other dresses from the same collection
$related_dresses_query = null;
if (!empty($postTerms)) {
    $related_dresses_query = new WP_Query(array(
        'post_type' => 'dresses',
        'posts_per_page' => 4,
        'orderby' => 'rand',
        'post__not_in' => array($post->ID),
        'tax_query' => array(
            array(
                'taxonomy' => 'dress_collections',
                'field' => 'id',
                'terms' => $postTerms[0]->term_id,
            )
        )
    ));
}
?>
<div class="single-dress container">
    <div class="row dress-navigation">
        <div class="col-6 text-left">
            <div class="dress-navigation__container dress-navigation__container--prev ">
                <i class="fa-thin fa-chevron-left"></i>
                <a href="<?= get_the_permalink($previous_dress) ?>"
                   class="dress-navigation__link dress-navigation__link--previous"><?= esc_html__("Previous", "text-domain") ?></a>
            </div>
        </div>
        <div class="col-6 text-right">
            <div class="dress-navigation__container dress-navigation__container--next ">
                <a href="<?= get_the_permalink($next_dress) ?>"
                   class="dress-navigation__link dress-navigation__link--next"><?= esc_html__("Next", "text-domain") ?></a>
                <i class="fa-thin fa-chevron-right"></i>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="single-dress__content col-lg-5 col-md-12">
            <div class="single-dress__content-wrapper">
                <div class="single-dress__title-container">
                    <h1 class="single-dress__title"><?php the_title(); ?></h1>
                    <?php echo do_shortcode('[wishlist_button id="' . get_the_ID()
                        . '" obj_type="dresses" show_count="no" show_menu="no" icon_active="" icon_inactive="" icon_loading="" ]'); ?>
                </div>
                <div class="single-dress__sticky-content">
                    <p class="single-dress__description"><?php the_content(); ?></p>

                    <?php if (!empty($postTerms)): ?>
                        <div class="single-dress__info mt-4">
                            <div class="single-dress__collection mb-4 mr-4">
                                <div class="single-dress__subheader small">Collection</div>
                                <a href="<?php echo get_term_link($postTerms[0]); ?>"
                                   class="single-dress__link p-small"><?php echo esc_html($postTerms[0]->name); ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($colors)): ?>
                        <div class="single-dress__info mb-4">
                            <div>
                                <div class="single-dress__subheader small">Color</div>
                                <p class="single-dress__terms p-small">
                                    <?php foreach ($colors as $index => $color): ?>
                                        <a href="<?php echo get_term_link($color); ?>" class="single-dress__link p-small">
                                            <?php echo esc_html($color->name); ?>
                                        </a>
                                        <?php if ($index < count($colors) - 1): ?>, <?php endif; ?>
                                    <?php endforeach; ?>
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($dressNumber)): ?>
                        <div class="single-dress__info mb-4">
                            <div>
                                <div class="single-dress__subheader small">Number</div>
                                <div class="single-dress__terms p-small">
                                    <span class="single-dress__link p-small"><?= esc_html($dressNumber) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($silhouettes)): ?>
                        <div class="single-dress__info mb-4">
                            <div>
                                <div class="single-dress__subheader small">Silhouette</div>
                                <p class="single-dress__terms p-small">
                                    <?php foreach ($silhouettes as $index => $silhouette): ?>
                                        <a href="<?php echo get_term_link($silhouette); ?>"
                                           class="single-dress__link p-small">
                                            <?php echo esc_html($silhouette->name); ?>
                                        </a>
                                        <?php if ($index < count($silhouettes) - 1): ?>, <?php endif; ?>
                                    <?php endforeach; ?>
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($fabrics)): ?>
                        <div class="single-dress__info mb-4">
                            <div>
                                <div class="single-dress__subheader small">Fabric</div>
                                <p class="single-dress__terms p-small">
                                    <?php foreach ($fabrics as $index => $fabric): ?>
                                        <a href="<?php echo get_term_link($fabric); ?>" class="single-dress__link p-small">
                                            <?php echo esc_html($fabric->name); ?>
                                        </a>
                                        <?php if ($index < count($fabrics) - 1): ?>, <?php endif; ?>
                                    <?php endforeach; ?>
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <a href="/book-an-appointment?dress_id=<?= get_the_ID() ?>"
                       class="single-dress__button button mt-4 mb-4 button--dark-border-transform"><span><?= esc_html__("Book an appointment", "text-domain") ?></span></a>
                </div>
            </div>
        </div>
        <div class="single-dress__gallery dress-gallery col-lg-7 col-md-12 product">
            <div class="row">
                <?php
                $items = [];

                // Handle Dress Video
                if ($dressVideoID) {
                    // Fetch video URL and MIME type using attachment ID
                    $video_url = wp_get_attachment_url($dressVideoID);
                    $video_mime_type = get_post_mime_type($dressVideoID);

                    // Optional: Fetch poster image (featured image)
                    // Ensure that $featured_image_url is correctly set
                    if (!$featured_image_url && !empty($dressImages)) {
                        $featured_image_url = esc_url($dressImages[0]['url']);
                    }

                    if ($video_url && $video_mime_type) {
                        $items[] = [
                            'type' => 'video',
                            'url' => esc_url($video_url),
                            'full_url' => esc_url($video_url),
                            'mime_type' => esc_attr($video_mime_type),
                            'poster' => $featured_image_url,
                        ];
                    }
                }

                // Handle Dress Images
                if (!empty($dressImages)) {
                    foreach ($dressImages as $image) {
                        // Ensure that each image has the necessary properties
                        if (isset($image['url'], $image['sizes']['medium'], $image['sizes']['xxl'], $image['alt'])) {
                            $items[] = [
                                'type' => 'image',
                                'url' => esc_url($image['sizes']['medium']),
                                'full_url' => esc_url($image['sizes']['xxl']),
                                'alt' => esc_attr($image['alt']),
                            ];
                        }
                    }
                }

                // Iterate through each item and display accordingly
                foreach ($items as $index => $item):
                    // Determine the column class based on the item type or other conditions
                    // You can customize the logic as needed
                    $col_class = 'dress-gallery__item--half col-md-6 col-12';
                    ?>
                    <div class="dress-gallery__item <?= esc_attr($col_class) ?>">
                        <div class="dress-gallery__component-container">
                            <?php if ($item['type'] === 'video'): ?>
                                <video poster="<?php echo esc_url($item['poster']); ?>" class="ricca-video" id="hero-video" loop
                                       muted webkit-playsinline autoplay playsinline width="100%">
                                    <source src="<?php echo esc_url($item['url']); ?>"
                                            type="<?php echo esc_attr($item['mime_type']); ?>">
                                    <?php esc_html_e('Your browser does not support the video tag.', 'text-domain'); ?>
                                </video>
                            <?php else: ?>
                                <img src="<?php echo esc_url($item['url']); ?>"
                                     alt="<?php echo esc_attr($item['alt']); ?>" data-src="<?= esc_url($item['full_url']) ?>"
                                     class="dress-gallery__img img-fluid">
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php if ($related_dresses_query && $related_dresses_query->have_posts()): ?>
        <div class="related-dresses mt-5 container">
            <h2 class="related-dresses__title"><?= esc_html__("Discover other luxury wedding dresses", "text-domain") ?></h2>
            <div class="row">
                <?php while ($related_dresses_query->have_posts()): $related_dresses_query->the_post(); ?>
                    <?php get_template_part('template-parts/content', get_post_type(), 'excerpt'); ?>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
    jQuery(document).ready(function ($) {
        if ($(window).width() >= 768) {
            var stickyContent = $('.single-dress__content-wrapper').hcSticky({
                stickTo: $('.single-dress'),
            });
        }
        lightGallery(document.querySelector('.dress-gallery'), {
            speed: 500,
            plugins: [lgZoom, lgShare],
            mode: 'lg-fade',
            selector: '.dress-gallery__item .dress-gallery__component-container .dress-gallery__img'
        });
    });
</script>
<?php
get_footer();
?>
