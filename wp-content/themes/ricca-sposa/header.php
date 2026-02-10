<!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js no-svg">
<head>

    <!-- END Global site tag (gtag.js)  -->
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" sizes="57x57"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-57x57.png">
    <link rel="apple-touch-icon" sizes="60x60"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-60x60.png">
    <link rel="apple-touch-icon" sizes="72x72"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-72x72.png">
    <link rel="apple-touch-icon" sizes="76x76"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-76x76.png">
    <link rel="apple-touch-icon" sizes="114x114"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-114x114.png">
    <link rel="apple-touch-icon" sizes="120x120"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-120x120.png">
    <link rel="apple-touch-icon" sizes="144x144"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-144x144.png">
    <link rel="apple-touch-icon" sizes="152x152"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-152x152.png">
    <link rel="apple-touch-icon" sizes="180x180"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/apple-icon-180x180.png">
    <link rel="icon" type="image/png" sizes="192x192"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/android-icon-192x192.png">
    <link rel="icon" type="image/png" sizes="32x32"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="96x96"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/favicon-96x96.png">
    <link rel="icon" type="image/png" sizes="16x16"
          href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/favicon-16x16.png">
    <link rel="manifest" href="<?php echo get_stylesheet_directory_uri(); ?>/favicons/manifest.json">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage"
          content="<?php echo get_stylesheet_directory_uri(); ?>/favicons/ms-icon-144x144.png">
    <meta name="theme-color" content="#ffffff">
    <link rel="profile" href="httpgmpg.org/xfn/11">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cormorant:wght@300;700&display=swap');
        @import url('https://fonts.cdnfonts.com/css/amalfi-coast');
    </style>

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="container-fluid">
    <div class="header-wrapper ">
        <div class="header-site-switcher">
            <a href="/"
               class="header-site-switcher__link header-site-switcher__link--current button button--light"><span><?= _e("Yuliia Lobachova") ?></span></a>
            <a href="https://riccasposa.com" target="_blank"
               class="header-site-switcher__link button button--light"><span><?= _e("Ricca Sposa") ?></span></a>
        </div>

        <header class="header ">
            <div class="container">
                <div class=" header__topbar row">
                    <div class="col-3 col-md-4 text-start nav-links-container">
                        <a href="/book-an-appointment" class="nav-menu-link"><?= _e("Book an appointment") ?></a>
                    </div>
                    <div class="header-logo-img-container header-logo col-6 col-md-4">
                        <a href="/" class="header-logo__link logo-link">
                            <?php
                            $main_logo = get_field('main_logo', 'option');
                            ?>
                            <img class="header-logo__img" alt="Yuliia Lobachova" src="<?= $main_logo['url'] ?>"/>
                        </a>
                    </div>
                    <div class="col-3 col-md-4 text-end ">
                        <div class="menu-nav-icons-container">
                        <span class="wishlist-link-wrapper">
                            <a href="/wishlist/favourite-dresses/"
                               aria-label="Search Icon Link">
                                <i class=" fa-thin fa-heart"></i></a>
                        </span>
                            <span class="search-menu-item astm-search-menu is-menu popup menu-item"><a href="#"
                                                                                                       aria-label="Search Icon Link"><i
                                            class=" fa-thin fa-magnifying-glass"></i>
                            </a>

                        </span>
                        </div>
                    </div>
                </div>

                <div class="header-nav header-menu  row">
                    <div class="col-12 header-menu__wrapper">
                        <?php wp_nav_menu(array('theme_location' => 'main_menu', 'menu_id' => '', 'menu_class' => 'nav row', 'container' => false, 'add_li_class' => 'nav-item')); ?>
                    </div>
                </div>

            </div>

        </header>
    </div>
