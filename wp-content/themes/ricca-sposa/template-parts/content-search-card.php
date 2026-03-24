<?php
/**
 * Simple card template for post types (e.g. post) in search results.
 * Keeps layout consistent with publication cards.
 *
 * @package Ricca_Sposa
 */
?>


<article id="post-<?php the_ID(); ?>" <?php post_class( 'search-result-card post-card' ); ?>>
    <a href="<?php echo esc_url( get_permalink() ); ?>" class="post-card__link">
        <div class="post-card__image">
            <?php if ( has_post_thumbnail() ) : ?>
                <?php the_post_thumbnail( 'medium_large', array( 'class' => 'post-card__thumb' ) ); ?>
            <?php else : ?>
                <div class="post-card__placeholder">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M19 3H5C3.89 3 3 3.89 3 5V19C3 20.11 3.89 21 5 21H19C20.11 21 21 20.11 21 19V5C21 3.89 20.11 3 19 3Z" fill="#ddd"/>
                        <path d="M13.96 12.17L11.06 15.96L9 13.41L6.04 17H17.96L13.96 12.17Z" fill="#ccc"/>
                    </svg>
                </div>
            <?php endif; ?>
        </div>
        <div class="post-card__content">
            <h2 class="post-card__title"><?php the_title(); ?></h2>
            <?php if ( has_excerpt() ) : ?>
                <div class="post-card__excerpt"><?php the_excerpt(); ?></div>
            <?php endif; ?>
            <span class="post-card__date"><?php echo get_the_date(); ?></span>
        </div>
    </a>
</article>
