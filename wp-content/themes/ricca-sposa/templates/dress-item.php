<div id="<?php echo $post->ID ?>" class="product-col <?php echo $class; echo ' '; echo $class_2; ?>">
    <div class="product-item">
        <?php
        //echo "<pre>";
        //var_dump($postTerms);
        ?>
        <div class="slides-slick">
            <?php foreach( $mainImg as $key => $value): ?>
                <?php if (($key == "img_0") || ($key == "img_1") || ($key == "img_2")): ?>
                    <?php if (strlen($value) > strlen("")): ?>
                        <?php

                        $attachment_id = attachment_url_to_postid($value);
                        $thumb_value = wp_get_attachment_image($attachment_id,"medium_large");

                        if ($key == array_key_first($mainImg)): ?>
                            <div><?= $thumb_value ;?></div>
                        <?php else : ?>
                            <div><?= $thumb_value ;?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <a href="<?php echo the_permalink();?>" title="Yuliia Lobachova <?php the_title();?>" class="product-name">
            <?php the_title();?>
        </a>
    </div>
</div>
