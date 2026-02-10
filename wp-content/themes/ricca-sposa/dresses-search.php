<?php
/**
 * Custom Post Type Search result page.
 *
 * @package Aquila
 */
get_header();
global $wp_query;
global $post;
$postTerms = wp_get_post_terms($post->ID, array('dress_collections'));
$numberProduct = 0;
?>
    <div>
        <main id="main" class="site-main mt-5 mb-14" role="main">
            <div class="container">
                <section class="mb-5">
                    <div class="main-page-title-container">
                        <div class="main-page-title">
                            <h1 class="main-page-title_title">
                                <?php _e('Search results for', 'text-domain'); ?>: "<?php the_search_query(); ?>"
                            </h1>
                        </div>
                    </div>
                </section>

                <?php if (have_posts()) { ?>
                    <div class="section-catalog-list">
                        <div class="catalog-col">
                            <div class="products-list">
                                <?php while (have_posts()) {
                                    the_post();
                                    $mainImg = get_field('images');
                                    $numberProduct = $numberProduct + 1;

                                    if (($numberProduct == 2) || ($numberProduct == 5) || ($numberProduct == 8) || ($numberProduct == 11)) {
                                        $class = 'pt';
                                    } elseif ($numberProduct == 12) {
                                        $numberProduct = 0;
                                        $class = '';
                                    } else {
                                        $class = '';
                                    }

                                    if ($numberProduct % 2 == 0) {
                                        $class_2 = 'pt2';
                                    } else {
                                        $class_2 = '';
                                    }
                                    include "templates/dress-item.php";
                                }
                                ?>
                            </div>
                            <div class="search-results-post-navigation my-5">
                                <?php
                                the_posts_navigation();
                                ?>
                            </div>

                        </div>

                    </div>
                <?php } else {
                    get_template_part('template-parts/content', 'none');
                } ?>

            </div>
        </main>
    </div>

<?php
function add_inline_slider_script() {
    ?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.slides-slick').slick({
                dots: true,
                infinite: true,
                speed: 500,
                fade: true,
                arrows: false,
                cssEase: 'linear'
            });
        });
    </script>
    <?php
}
add_action('wp_footer', 'add_inline_slider_script', 30);

get_footer(); ?>

