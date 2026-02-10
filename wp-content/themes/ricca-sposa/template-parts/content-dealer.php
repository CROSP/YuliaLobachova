<?php

use writecrow\CountryCodeConverter\CountryCodeConverter;

$country = get_field("country");
$city = get_field("dealer_city");
$address = get_field("address");
$latitude = get_field("latitude");
$longitude = get_field("longitude");
$raw_address = get_field("raw_address");
$phone = get_field("phone_number");
$formatted_phone = preg_replace('/[^0-9+]/', '', $phone); // Remove unsupported characters from the phone number
$google_maps_link = "https://www.google.com/maps/search/?api=1&query=" . $latitude . "," . $longitude;

$country_code = strtolower(CountryCodeConverter::convert($country, "two-digit"));
$country_image = get_template_directory_uri() . "/img/flags/svg/" . $country_code . ".svg";
?>
<article id="post-<?php the_ID(); ?>" <?php post_class("col-md-4 col-lg-3 col-12 dealer-item"); ?>>
    <div class="dealer-item__wrapper">
        <div class="dealer-item__country-info">
            <div class="dealer-item__country-flag">
                <img src="<?= $country_image ?>" alt="<?= get_the_title() ?>" class="dealer-item__country-flag-img">
            </div>
            <span class="dealer-item__city-name">
            <?= $city ?>
        </span>
        </div>
        <div class="dealer-item__content">
            <h3 class="dealer-item__title"><?php the_title(); ?></h3>
            <p class="dealer-item__address"><a href="<?= esc_url($google_maps_link) ?>" target="_blank"><?= $address ?></a></p>

            <?php if (!empty($phone)) : ?>
                <a href="tel:<?= $formatted_phone ?>" class="dealer-item__phone"><?= $phone ?></a>
            <?php endif; ?>

            <a href="<?php echo esc_url(get_permalink()); ?>" class="dealer-item__more-details">
                <?= _e("More details") ?>
            </a>
            <div class="dealer-item__book-appointment">
                <a class="more-info-link-button button button--dark-filled" href="/book-an-appointment/?dealer_id=<?= get_the_ID() ?>"><span><?= _e("Book an appointment") ?></span></a>
            </div>
        </div>
    </div>
</article>
