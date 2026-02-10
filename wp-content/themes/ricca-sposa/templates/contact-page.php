<?php
/* Template Name: Контакты */
?>

<?php get_header(); ?>

<link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri(); ?>/css/contact.css"
      type="text/css">

<section class=" container main-section">
    <h1 class="page-title main-page-title_title"><?php the_title() ?></h1>


    <div class="contact-info row">
        <div class="col-12">
            <ul class="contact-info__tabs" data-tabs>
                <li><a href="#contact-bride"><?= _e("I'm a bride") ?></a></li>
                <li><a data-tabby-default href="#contact-parthner"><?= _e("Become a parthner") ?></a></li>
                <li><a href="#contact-press"><?= _e("Press/Feedback") ?></a></li>
            </ul>

            <div id="contact-bride">
                <?php echo apply_shortcodes('[contact-form-7 id="75aa8b8" title="Contact Bride"]'); ?>
            </div>

            <div id="contact-parthner">
                <?php echo apply_shortcodes('[contact-form-7 id="5f9fe83" title="Contact Parthner"]'); ?>
            </div>
            <div id="contact-press">

                <?php echo apply_shortcodes('[contact-form-7 id="eea85bc" title="Contact Press"]'); ?>

            </div>
        </div>

    </div>
</section>
<script type="text/javascript">
    var tabs = new Tabby('[data-tabs]');
</script>
<?php get_footer(); ?>
