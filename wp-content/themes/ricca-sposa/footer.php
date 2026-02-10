<style>
    .social-networks img path {
        fill: black;
    }
</style>
<footer class="footer-wrapper  ">

    <!--    <div class="container">-->
    <div class="container footer">
        <div class="footer-main row">
            <div class="col-12 col-md-10 social-footer-container">

                <div class="social-icons-menu-wrapper">
                    <?php wp_nav_menu(array('theme_location' => 'social_menu', 'menu_id' => '', 'menu_class' => 'nav row', 'container' => false, 'add_li_class' => 'nav-item')); ?>
                </div>
                <?php
                $admin_email = get_field('email', 'option');
                $address = get_field('main_address', 'option');
                $admin_phone = get_field('phone', 'option');
                $encoded_address = urlencode($address);
                $google_maps_url = "https://www.google.com/maps/search/?api=1&query=$encoded_address";

                $admin_phone_link = preg_replace("/[^0-9]/", "", $admin_phone);
                ?>

                <div class="footer-contact-wrapper">
                    <a href="mailto:<?php echo $admin_email; ?>" class="footer-contact-link footer-mail"><i
                                class="fa-thin fa-at"></i><?php echo $admin_email; ?> </a>
                    <a href="tel:<?php echo $admin_phone_link; ?>" class="footer-contact-link footer-phone"><i
                                class="fa-thin fa-phone"></i><?php echo $admin_phone; ?></a>
                    <a href="<?php echo $google_maps_url; ?>" class="footer-contact-link footer-address"><i
                                class="fa-thin fa-map-marker"></i><?php echo $address; ?></a>
                </div>
            </div>
            <div class="col-12 col-md-2 footer-menu-wrapper collections-footer-menu-wrapper">
                <h4 class="footer-menu-title">Collections</h4>
                <?php wp_nav_menu(array('theme_location' => 'footer_collections', 'menu_id' => '', 'menu_class' => 'nav row', 'container' => false, 'add_li_class' => 'nav-item')); ?>

            </div>
        </div>
        <div class="footer-bar row">
            <div class="col-9 col-md-8 footer-copyright-bar">
                <?php
                $currentYear = date("Y");
                ?>
                <span class="copyright-text">
                     © 2024 - <?php echo $currentYear; ?> <?php bloginfo('name'); ?> - Wedding Dresses. All rights reserved.
                </span>
            </div>
            <div class="col-3 col-md-4 footer-logo-bar">
                <?php
                $main_logo = get_field('main_logo', 'option');
                ?>
                <img class="footer-logo" alt="<?php  get_bloginfo( 'name' );?>" src="<?= $main_logo['url'] ?>"/>
            </div>
        </div>
    </div>

</footer>
</div>
<?php
//if (is_effective_admin()) {
//
//    $display_only_theme_files = true;
//    $files = get_included_files();
//    if ($display_only_theme_files === true) {
//        $theme_folder = get_template_directory();
//        foreach ($files as $key => $file) {
//            if (strstr($file, $theme_folder) === false) {
//                unset($files[$key]);
//            }
//        }
//    }
//    print_r($files);
//}
?>

<style>
    .publication-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        overflow: hidden;
        transition: all 0.3s ease;
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .publication-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.15);
    }

    .publication-image {
        position: relative;
        aspect-ratio: 4/3;
        overflow: hidden;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .publication-featured-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .publication-card:hover .publication-featured-image {
        transform: scale(1.05);
    }

    .publication-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .publisher-logo-overlay {
        position: absolute !important;
        top: 12px;
        right: 12px;
        background: white;
        border-radius: 8px;
        padding: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        text-decoration: none;
        transition: all 0.3s ease;
        z-index: 2;
    }

    .publisher-logo-overlay:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .publisher-logo {
        width: 32px;
        height: 32px;
        object-fit: contain;
        display: block;
    }

    .publication-content {
        padding: 24px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .publication-link {
        text-decoration: none;
        color: inherit;
        display: block;
        transition: color 0.3s ease;
    }

    .publication-link:hover {
        color: #007cba;
    }

    .publication-title {
        font-size: 1.25rem;
        font-weight: 600;
        line-height: 1.4;
        margin: 0 0 16px 0;
        color: inherit;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        transition: color 0.3s ease;
    }

    .publication-publisher {
        display: flex;
        align-items: center;
        margin-bottom: 12px;
        gap: 8px;
    }

    .publisher-icon {
        width: 20px;
        height: 20px;
        object-fit: contain;
        border-radius: 2px;
    }

    .publisher-name {
        font-size: 0.9rem;
        color: #666;
        font-weight: 500;
    }

    .publisher-link {
        text-decoration: none;
        color: inherit;
        transition: color 0.3s ease;
        position: relative;
    }

    .publisher-link:hover {
        color: #007cba;
        text-decoration: underline;
    }

    .publication-meta {
        margin-top: auto;
    }

    .publication-date {
        font-size: 0.85rem;
        color: #888;
        font-weight: 400;
    }

    .external-link-wrapper {
        position: absolute;
        bottom: 20px;
        right: 20px;
        text-decoration: none;
        z-index: 1;
    }

    .external-link-icon {
        width: 32px;
        height: 32px;
        background: rgba(0, 0, 0, 0.05);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #666;
        transition: all 0.3s ease;
        opacity: 0;
        transform: translateY(10px);
    }

    .publication-card:hover .external-link-icon {
        opacity: 1;
        transform: translateY(0);
        background: rgba(0, 0, 0, 0.1);
    }

    .external-link-wrapper:hover .external-link-icon {
        background: rgba(0, 0, 0, 0.15);
        transform: scale(1.1) translateY(0);
    }

    @media (max-width: 768px) {
        .publication-content {
            padding: 20px;
        }

        .publication-title {
            font-size: 1.1rem;
        }

        .publisher-logo-overlay {
            top: 8px;
            right: 8px;
            padding: 6px;
        }

        .publisher-logo {
            width: 24px;
            height: 24px;
        }
    }

    .publication-card.loading {
        pointer-events: none;
    }

    .publication-card.loading .publication-image {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: loading 1.5s infinite;
    }

    @keyframes loading {
        0% {
            background-position: 200% 0;
        }
        100% {
            background-position: -200% 0;
        }
    }

    .publication-link:focus,
    .publisher-link:focus,
    .external-link-wrapper:focus {
        outline: 2px solid #007cba;
        outline-offset: 2px;
        border-radius: 2px;
    }

    .external-link-wrapper:focus {
        border-radius: 50%;
    }
</style>

<?php wp_footer(); ?>
</body>

</html>
