<?php
/* Template Name: О нас */
?>

<?php get_header(); ?>
<?php global $post; ?>
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

    <?php
    $block1 = get_field('block_1');
    $blockplus = get_field('block_plus');
    $block2 = get_field('block_2');
    ?>

    <section class="title">
        <div class="about-block_title">
            <h1 class="about-title"><?= $block1['title'] ?></h1>
            <hr class="about-title_bg">
        </div>
    </section>
    <div class="container">
        <?php the_content(); ?>
    </div>


    <section class="section second-section">
        <div class="container container-main">
            <div class="row">
                <div class="about-info"><span><?= $block1['description'] ?></span></div>
                <div class="image-block about-info"><img class="img-fluid" src="<?= $block1['img']['url'] ?>" alt="Image"></div>
            </div>
        </div>
    </section>
    
    <!--<section class="article-brand">-->
    <!--    <div class="row">-->
    <!--        <div class="container-img about-info"><img src="<?php echo $blockplus['img_2']['url']?>" alt="Image"></div>-->
    <!--        <div class="container-article about-info"><?= $blockplus['description'] ?></div>-->
    <!--    </div>-->
    <!--</section>-->

    <section class="section third-section">
        <div class="container">
            <div class="row">
                <div class="garant_title"><span><?= $block2['garant_title']?></span></div>
            </div>
            <div class="row garant-row">
                <?php foreach ($block2['garants'] as $key => $garant) { ?>
                    <div class="garant-block">
                        <img src="<?= get_template_directory_uri();?>/img/<?= $garant['icon_name'] ?>" alt="icon">
                        <span><?= $garant['title'] ?></span>
                    </div>
                <?php } ?>
            </div>

        </div>
    </section>

    <section class="fours-section">
        <div class="underline_block">
        </div>
    </section>

    <section class="fives-section">
        <div class="quotes">“</div>
        <div class=""><span>
			We tried to create for you a comfortable work environment where your interests are taken into account and which promotes the long effective cooperation!</span></div>
        <div class="quotes transform-rotate-180"><span>“</span></div>
    </section>

    <section class="six-section">
        <div class="underline_block"></div>
    </section>

<?php endwhile; endif; ?>
<script type="text/javascript">
        $(".about-title_bg").animate({width: "100%"}, 1500);
    </script>
<?php get_footer(); ?>
