<?php
get_header();
require_once __DIR__ . "/inc/CountryCodeConverter.php";

use writecrow\CountryCodeConverter\CountryCodeConverter;

if (have_posts()) :
    the_post();
    $country = get_field("country");
    $city = get_field("dealer_city");
    $address = get_field("address");
    $latitude = get_field("latitude");
    $longitude = get_field("longitude");
    $raw_address = get_field("raw_address");
    $phone = get_field("phone_number");
    $formatted_phone = preg_replace('/[^0-9+]/', '', $phone); // Remove unsupported characters from the phone number
    $google_maps_link = "https://www.google.com/maps/search/?api=1&query=" . $latitude . "," . $longitude;
    $google_maps_styles_json = get_option('dbem_google_maps_styles') ? json_decode(get_option('dbem_google_maps_styles')) : null;

    $country_code = strtolower(CountryCodeConverter::convert($country, "two-digit"));
    $country_image = get_template_directory_uri() . "/img/flags/svg/" . $country_code . ".svg";
    ?>
    <h1 class="page-title main-page-title_title"><?php the_title() ?></h1>

    <article id="post-<?php the_ID(); ?>" <?php post_class("dealer-single container"); ?>>
        <div class="dealer-single__wrapper row">
            <div class="col-12 col-md-6">
                <div class="dealer-single__country-info">
                    <div class="dealer-single__country-flag">
                        <img src="<?= esc_url($country_image) ?>" alt="<?= esc_attr(get_the_title()) ?>"
                             class="dealer-single__country-flag-img">
                    </div>
                    <h3 class="dealer-single__city-name">
                        <?= esc_html($city) ?>
                    </h3>
                </div>
                <div class="dealer-single__content">
                    <p class="dealer-single__address"><a href="<?= esc_url($google_maps_link) ?>"
                                                         target="_blank"><?= esc_html($address) ?></a></p>

                    <?php if (!empty($phone)) : ?>
                        <p class="dealer-single__phone"><a
                                    href="tel:<?= esc_attr($formatted_phone) ?>"><?= esc_html($phone) ?></a></p>
                    <?php endif; ?>

                    <div class="dealer-single__details">
                        <?php the_content(); ?>
                    </div>

                    <div class="dealer-single__book-appointment">
                        <a class="more-info-link-button button button--dark-filled"
                           href="/book-an-appointment/?dealer_id=<?= esc_attr(get_the_ID()) ?>"><span><?= esc_html__("Book an appointment") ?></span></a>
                    </div>
                </div>
            </div>

            <div class="dealer-single__map-wrapper col-12 col-md-6">
                <div class="dealer-single__map" id="map"></div>
            </div>
        </div>
    </article>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            function initMap() {
                var location = {lat: <?= esc_js($latitude) ?>, lng: <?= esc_js($longitude) ?>};
                var map = new google.maps.Map(document.getElementById('map'), {
                    zoom: 15,
                    center: location,
                    styles: <?=  json_encode($google_maps_styles_json); ?>
                });
                var marker = new google.maps.Marker({
                    position: location,
                    map: map
                });
            }

            initMap();
        });
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= get_option('dbem_google_maps_browser_key') ?>"></script>

<?php
endif;

get_footer();
