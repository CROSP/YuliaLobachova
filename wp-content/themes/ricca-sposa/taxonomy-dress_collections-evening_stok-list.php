<?php get_header(); 
    global $post;
    $postTerms = wp_get_post_terms($post->ID, array ('dress_collections') );
    $numberProduct = 0;
                                //echo "<pre>";
                                // print_r($mainImg);
                                //var_dump(array_key_first($mainImg));

                                // echo "<pre>";
                                // var_dump($postTerms);
?>
    <link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri();?>/css/about.css" type="text/css" media="all">   

<section class="section-catalog-list">
        <div class="contact-block_title">
            <h1 class="contact-title">Evening stock list</h1>
            <hr class="contact-title_bg">
        </div>
        <div class="catalog-line_block">
            <hr>
            <span><img src="<?= get_template_directory_uri();?>/img/filterPlus.svg" alt=""></span>
        </div>
        <div class="catalog-col">
            <?php if ( have_posts() ) : ?>
                <div class="products-list">
                    <?php 
                        query_posts($query_string.'&posts_per_page=12');
                        if (have_posts()) : while (have_posts()) : the_post(); 
                    ?>
                    <?php 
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
                    ?>
                	<div id="<?php echo $post->ID ?>" class="product-col <?php echo $class; echo ' '; echo $class_2; ?>">
                        <div class="product-item">						
                        <?php
                            // echo "<pre>";
                            // var_dump($postTerms);
                        ?>
                                <div class="slides-slick">
                                <?php foreach( $mainImg as $key => $value): ?>
                                    <?php if (($key == "img_0") || ($key == "img_1") || ($key == "img_2")): ?>    
                                        <?php if (strlen($value) > strlen("")): ?>
                                                <?php if ($key == array_key_first($mainImg)): ?>
                                                    <div><img class="" src="<?= $value ;?>" alt=""></div>
                                                <?php else : ?>
                                                    <div><img class="" src="<?= $value ;?>" alt=""></div>
                                                <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <? endforeach; ?>   
                                </div>
                            <a href="<?php echo the_permalink();?>" title="Yuliia Lobachova <?php the_title();?>" class="product-name">
                                <?php the_title();?>
                            </a>
                        </div>
                    </div>
                    <?php endwhile;?>
                    <?php endif;?>                
                </div>
                <?php $args = array(
                        'show_all'     => true,
                        'end_size'     => 1,
                        'mid_size'     => 0,
                        'prev_next'    => false,
                        'prev_text'    => '',
                        'next_text'    => '',
                        'add_args'     => false,
                        'add_fragment' => '',
                        'before_page_number' => '',
                        'after_page_number' => '',
                        'screen_reader_text' => '',
                        )
                    ?>
        		    <div class="pagination-wrapp">
        		       <?php the_posts_pagination($args);?>
                    </div>
                    <?php //$wp_query->max_num_pages ?> 
                    <!-- Отображения количество страниц для этого поста -->
                <?php else : ?>
                
                <div style="text-align: center">
                    <p>Нет результатов соответствующих Вашему запросу</p>
                    <a href="/collections/" class="btn btn-border" title="Вернуться к каталогу">Вернуться к каталогу</a>
                </div>

            <?php endif;?>
        </div>
</section>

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