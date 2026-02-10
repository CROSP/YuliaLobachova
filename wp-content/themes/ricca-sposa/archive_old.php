<?php 
    get_header(); 
    global $post;
?>
<h1>ARCHIVE</h1>
<section class="section-catalog-list">
    <div class="container">
        <button class="btn-filter">
            Фильтры <i class="icon-options"></i>
        </button>
        <div class="filter-col">
            <div class="filters">
                <?php dynamic_sidebar('filter_taxonomy'); ?>
            </div>
        </div>
       
        <div class="catalog-col">
            <?php if ( have_posts() ) : ?>
                <div class="products-list">
                    <?php while ( have_posts() ) : the_post(); ?>
                    <?php $mainImg = get_field('featured_img') ;?>
                	<div id="<?php echo $post->ID ?>" class="product-col">
                        <div class="product-item">
						
							<?php 
                                $postTerms = wp_get_post_terms($post->ID, array ('dress_collections') );
                                // echo "<pre>";
                                // print_r($postTerms);
                                // echo "<pre>";
                                foreach( $postTerms as $term ) {
                                    $sale = get_field( 'sale', $term );
                                    $dress_sale = get_field( 'dress_sale' );
                                    if(strlen($sale) > 0){
                                        echo '<div class="sale-label">Sale <span>-'. $sale .'%</span></div>';
                                    } else if (strlen($dress_sale) > 0) {
                                        echo '<div class="sale-label">Sale <span>-'. $dress_sale .'%</span></div>';
                                    } else {
										echo '';
									}
                                }
                            ?>
                            <div class="product-img">
                                <button class="btn-add-basket">
                                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                                    	 viewBox="0 0 471.701 471.701" style="enable-background:new 0 0 471.701 471.701;width:17px;height:15px" xml:space="preserve">
                                    	<path d="M433.601,67.001c-24.7-24.7-57.4-38.2-92.3-38.2s-67.7,13.6-92.4,38.3l-12.9,12.9l-13.1-13.1
                                    		c-24.7-24.7-57.6-38.4-92.5-38.4c-34.8,0-67.6,13.6-92.2,38.2c-24.7,24.7-38.3,57.5-38.2,92.4c0,34.9,13.7,67.6,38.4,92.3
                                    		l187.8,187.8c2.6,2.6,6.1,4,9.5,4c3.4,0,6.9-1.3,9.5-3.9l188.2-187.5c24.7-24.7,38.3-57.5,38.3-92.4
                                    		C471.801,124.501,458.301,91.701,433.601,67.001z M414.401,232.701l-178.7,178l-178.3-178.3c-19.6-19.6-30.4-45.6-30.4-73.3
                                    		s10.7-53.7,30.3-73.2c19.5-19.5,45.5-30.3,73.1-30.3c27.7,0,53.8,10.8,73.4,30.4l22.6,22.6c5.3,5.3,13.8,5.3,19.1,0l22.4-22.4
                                    		c19.6-19.6,45.7-30.4,73.3-30.4c27.6,0,53.6,10.8,73.2,30.3c19.6,19.6,30.3,45.6,30.3,73.3
                                    		C444.801,187.101,434.001,213.101,414.401,232.701z"/>
                                    </svg>
                                </button>
                                <a href="<?php echo the_permalink();?>" title="<?php the_title();?>">AA<img src="<?php echo $mainImg ;?>" alt=""></a>
                            </div>
                            <a href="<?php echo the_permalink();?>" title="Yuliia Lobachova <?php the_title();?>" class="product-name">
                                <div class="name"><?php the_title();?></div>
                                <img class="arrow" src="<?php echo get_stylesheet_directory_uri() ;?>/img/arrow-dark.svg" alt="">
                            </a>
                        </div>
                    </div>
                    <?php endwhile;?>
                    
                        <?php $args = array(
                        'show_all'     => false,
                        'end_size'     => 1,
                        'mid_size'     => 0,
                        'prev_next'    => true,
                        'prev_text'    => '«',
                        'next_text'    => '»',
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
                
                </div>
                <?php else : ?>
                
                <div style="text-align: center">
                    <p>Нет результатов соответствующих Вашему запросу</p>
                    <a href="/dresses" class="btn btn-border" title="Вернуться к каталогу">Вернуться к каталогу</a>
                </div>

            <?php endif;?>
        </div>
    </div>
</section>

<?php
get_footer();