<?php
/**
 * Taxonomy template for Publisher
 * File: taxonomy-publisher.php
 */

get_header();

// Clear any page cache
nocache_headers();

$publisher_term = get_queried_object();
$term_key = 'publisher_' . $publisher_term->term_id;
$publisher_logo_id = get_field('image', $term_key);
$publisher_logo = $publisher_logo_id ? wp_get_attachment_image_src($publisher_logo_id, 'medium') : null;
$publisher_url = get_field('publisher_link', $term_key);

// ALWAYS use the term slug as the primary source (e.g., "brides" -> "Brides")
// This is the most reliable source since it comes from the URL
$publisher_title = ucwords(str_replace(['-', '_'], ' ', $publisher_term->slug));

// Only if slug produces something weird, try other sources
if (empty($publisher_title) || strlen($publisher_title) < 2) {
    // Try ACF title field
    $acf_title = get_field('title', $term_key);
    $bad_titles = ['Simple Page', 'simple page', 'Page', 'Home', 'Untitled', 'Index'];
    
    if (!empty($acf_title) && !in_array(trim($acf_title), $bad_titles)) {
        $publisher_title = $acf_title;
    }
    // Try term name
    elseif (!empty($publisher_term->name) && !in_array($publisher_term->name, $bad_titles)) {
        $publisher_title = $publisher_term->name;
    }
    // Extract from URL
    elseif (!empty($publisher_url)) {
        $parsed_url = parse_url($publisher_url);
        if (isset($parsed_url['host'])) {
            $domain = str_replace('www.', '', $parsed_url['host']);
            $domain = str_replace(['.com', '.org', '.net', '.co.uk', '.io'], '', $domain);
            $publisher_title = ucwords(str_replace(['-', '_', '.'], ' ', $domain));
        }
    }
    
    // Last resort
    if (empty($publisher_title)) {
        $publisher_title = 'Publisher';
    }
}

$publisher_description = get_field('description', $term_key) ?: $publisher_term->description;
?>


<div class="publisher-archive">
    <div class="container">
        <header class="archive-header">
            <div class="publisher-info">
                <?php if ($publisher_logo) : ?>
                    <div class="publisher-logo-large">
                        <img src="<?php echo esc_url($publisher_logo[0]); ?>"
                             alt="<?php echo esc_attr($publisher_title); ?>"
                             class="publisher-logo-img">
                    </div>
                <?php endif; ?>

                <div class="publisher-details">
                    <h1 class="archive-title"><?php echo esc_html($publisher_title); ?></h1>

                    <?php if ($publisher_description) : ?>
                        <div class="archive-description">
                            <?php echo wpautop(esc_html($publisher_description)); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($publisher_url) : ?>
                        <div class="publisher-website">
                            <a href="<?php echo esc_url($publisher_url); ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-outline-primary">
                                Visit Publisher Website
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                     xmlns="http://www.w3.org/2000/svg" style="margin-left: 8px;">
                                    <path d="M18 13V19C18 19.5304 17.7893 20.0391 17.4142 20.4142C17.0391 20.7893 16.5304 21 16 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V8C3 7.46957 3.21071 6.96086 3.58579 6.58579C3.96086 6.21071 4.46957 6 5 6H11"
                                          stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                          stroke-linejoin="round"/>
                                    <path d="M15 3H21V9" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                          stroke-linejoin="round"/>
                                    <path d="M10 14L21 3" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                          stroke-linejoin="round"/>
                                </svg>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <?php if (have_posts()) : ?>
            <div class="publications-section">
                <h2 class="section-title">Publications by <?php echo esc_html($publisher_title); ?></h2>

                <div class="publications-grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <?php get_template_part('template-parts/publication', 'card'); ?>
                    <?php endwhile; ?>
                </div>

                <?php the_posts_pagination(); ?>
            </div>
        <?php else : ?>
            <div class="no-publications">
                <p><?php printf(__('No publications found for %s.', 'textdomain'), esc_html($publisher_title)); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .publisher-archive {
        padding: 30px 0;
    }

    .archive-header {
        margin-bottom: 40px;
    }

    .publisher-info {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        max-width: 80%;
        margin: 0 auto;
        text-align: center;
    }

    .publisher-logo-img {
        width: 100px;
        height: 100px;
        object-fit: contain;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .archive-title {
        font-size: 2.5rem;
        color: #333;
        margin-bottom: 20px;
        font-weight: 600;
    }

    .archive-description {
        font-size: 1.1rem;
        color: #666;
        margin-bottom: 25px;
        line-height: 1.6;
    }

    .publisher-website {
        margin-top: 20px;
    }

    .section-title {
        font-size: 1.75rem;
        color: #333;
        margin-bottom: 30px;
        text-align: center;
        font-weight: 500;
    }

    .publications-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }

    @media (min-width: 1200px) {
        .publications-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 1199px) and (min-width: 768px) {
        .publications-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
    }

    @media (max-width: 767px) {
        .publications-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .publisher-logo-img {
            width: 80px;
            height: 80px;
        }

        .archive-title {
            font-size: 2rem;
        }

        .publisher-archive {
            padding: 20px 0;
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