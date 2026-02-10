<?php
/**
 * Publication Card Template
 * File: template-parts/publication-card.php
 */

 
// Get the external link from ACF field - try multiple possible field names
$publication_link = get_field('external_link');
if (empty($publication_link)) {
    $publication_link = get_field('External Link');
}
if (empty($publication_link)) {
    $publication_link = get_field('wrtf');
}
if (empty($publication_link)) {
    $publication_link = get_field('publication_link');
}

// Handle ACF link field type (returns array with 'url' key)
if (is_array($publication_link) && isset($publication_link['url'])) {
    $publication_link = $publication_link['url'];
}

// Ensure we have a valid URL, otherwise set to empty to prevent linking to archive
if (empty($publication_link) || !filter_var($publication_link, FILTER_VALIDATE_URL)) {
    $publication_link = '';
}
$publishers = get_the_terms(get_the_ID(), 'publisher');
$publisher = $publishers ? $publishers[0] : null;

// Get publisher data if available
$publisher_logo = null;
$publisher_name = '';
$publisher_url = '';

if ($publisher) {
    $publisher_logo_id = get_field('image', 'publisher_' . $publisher->term_id);
    $publisher_logo = $publisher_logo_id ? wp_get_attachment_image_src($publisher_logo_id, 'thumbnail') : null;
    $publisher_name = $publisher->name;
    $publisher_url = get_term_link($publisher);

    // Fallback to taxonomy archive page if no custom URL is set
    if (empty($publisher_url)) {
        $publisher_url = get_term_link($publisher);
    }
}
?>

<article class="publication-card">
    <!-- Featured Image -->
    <div class="publication-image">
        <?php if (has_post_thumbnail()) : ?>
            <?php the_post_thumbnail('medium_large', ['class' => 'publication-featured-image']); ?>
        <?php else : ?>
            <div class="publication-placeholder">
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M19 3H5C3.89 3 3 3.89 3 5V19C3 20.11 3.89 21 5 21H19C20.11 21 21 20.11 21 19V5C21 3.89 20.11 3 19 3ZM19 19H5V5H19V19Z" fill="#ccc"/>
                    <path d="M13.96 12.17L11.06 15.96L9 13.41L6.04 17H17.96L13.96 12.17Z" fill="#ccc"/>
                </svg>
            </div>
        <?php endif; ?>

        <!-- Publisher Logo Overlay -->
        <?php if ($publisher_logo && $publisher_url) : ?>
            <a href="<?php echo esc_url($publisher_url); ?>"
               class="publisher-logo-overlay publisher-link"
               title="View all <?php echo esc_attr($publisher_name); ?> publications">
                <img src="<?php echo esc_url($publisher_logo[0]); ?>"
                     alt="<?php echo esc_attr($publisher_name); ?>"
                     class="publisher-logo">
            </a>
        <?php elseif ($publisher_logo) : ?>
            <div class="publisher-logo-overlay">
                <img src="<?php echo esc_url($publisher_logo[0]); ?>"
                     alt="<?php echo esc_attr($publisher_name); ?>"
                     class="publisher-logo">
            </div>
        <?php endif; ?>
    </div>

    <!-- Publication Content -->
    <div class="publication-content">
        <?php if (!empty($publication_link)) : ?>
            <a href="<?php echo esc_url($publication_link); ?>" target="_blank" rel="noopener noreferrer" class="publication-link">
                <h2 class="publication-title"><?php the_title(); ?></h2>
            </a>
        <?php else : ?>
            <h2 class="publication-title"><?php the_title(); ?></h2>
        <?php endif; ?>

        <?php if ($publisher) : ?>
            <div class="publication-publisher">
                <?php if ($publisher_logo) : ?>
                    <img src="<?php echo esc_url($publisher_logo[0]); ?>"
                         alt="<?php echo esc_attr($publisher_name); ?>"
                         class="publisher-icon">
                <?php endif; ?>
                <?php if ($publisher_url) : ?>
                    <a href="<?php echo esc_url($publisher_url); ?>"
                       class="publisher-name publisher-link"
                       title="View all <?php echo esc_attr($publisher_name); ?> publications">
                        <?php echo esc_html($publisher_name); ?>
                    </a>
                <?php else : ?>
                    <span class="publisher-name"><?php echo esc_html($publisher_name); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="publication-meta">
            <time class="publication-date" datetime="<?php echo get_the_date('c'); ?>">
                <?php echo get_the_date('F j, Y'); ?>
            </time>
        </div>
    </div>

    <!-- External Link Icon -->
    <?php if (!empty($publication_link)) : ?>
        <a href="<?php echo esc_url($publication_link); ?>" target="_blank" rel="noopener noreferrer" class="external-link-wrapper">
            <div class="external-link-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M18 13V19C18 19.5304 17.7893 20.0391 17.4142 20.4142C17.0391 20.7893 16.5304 21 16 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V8C3 7.46957 3.21071 6.96086 3.58579 6.58579C3.96086 6.21071 4.46957 6 5 6H11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M15 3H21V9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M10 14L21 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </a>
    <?php endif; ?>
</article>

