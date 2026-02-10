<article id="post-<?php the_ID(); ?>" <?php post_class("col-md-4 col-lg-3 col-12 dress-item"); ?>>
    <?php echo do_shortcode('[wishlist_button id="' . get_the_ID()
        . '" obj_type="dresses" show_count="no" show_menu="no" icon_active="" icon_inactive="" icon_loading="" ]'); ?>

    <a href="<?php echo esc_url(get_permalink()); ?>" class="dress-item__link">

        <div class="dress-item__image-wrapper">
            <?php
            $mainImg = get_field('images');
            $dress_images = get_field('dress_images');
            $number = get_field('sku');

            // Ensure there are images available
            if ($dress_images && count($dress_images) > 0) {
                // Get the first and second images
                $first_image = $dress_images[0];
                $second_image = (count($dress_images) > 1) ? $dress_images[count($dress_images) - 1] : $dress_images[0];
                $first_image_url = $first_image['sizes']['medium_large'];
                $second_image_url = $second_image['sizes']['medium_large'];
                ?>
                <img src="<?php echo esc_url($first_image_url); ?>" class="dress-item__image dress-item__image--primary"
                     alt="<?php the_title_attribute(); ?>"/>
                <img src="<?php echo esc_url($second_image_url); ?>"
                     class="dress-item__image dress-item__image--secondary" alt="<?php the_title_attribute(); ?>"/>
            <?php } ?>
        </div>
        <div class="dress-item__content">
            <h3 class="dress-item__title"><?php the_title(); ?></h3>
            <h4 class="dress-item__subtitle"><?= $number ?></h4>
        </div>
    </a>
</article>
