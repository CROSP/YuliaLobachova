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
       class="news-item__link button button--dark-filled"><span><?= _e("Read More") ?></span></a>
</div>
