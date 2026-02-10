<?php
/* Template Name: Contacts Lead */
?>

<?php get_header();

$args = array(
    'taxonomy' => 'dress_collections',
    'hide_empty' => false,
    'meta_query' => array(
        array(
            'key' => 'display_on_home_page',
            'value' => '1',
            'compare' => '=='
        )
    )
);
$google_maps_styles_json = get_option('dbem_google_maps_styles') ? json_decode(get_option('dbem_google_maps_styles')) : null;

$collections = get_terms($args);
if (!empty($collections) && !is_wp_error($collections)) :

    usort($collections, function ($a, $b) {
        $a_order = intval(get_field('sort_order', $a));
        $b_order = intval(get_field('sort_order', $b));
        return $a_order - $b_order;
    });

    $counter = 0;
    $half_counter = 0;
    $admin_phone = get_field('phone', 'option');
    $admin_phone_link = preg_replace("/[^0-9]/", "", $admin_phone);

endif; ?>

<style>
    @media (max-width: 768px) {
        .read-more-button {
            display: block;
            margin: 10px 0;
            cursor: pointer;
            color: #000;
            text-decoration: underline;
        }
        .full-content {
            display: none;
        }

        .full-content p {
            margin-top: 0;
        }

        .expanded .full-content {
            display: block;
        }

        .expanded .trimmed-content {
            display: none;
        }
    }
    @media (min-width: 768px) {
        .read-more-button {
            display: none;
        }
        .full-content {
            display: block;
        }

        .full-content p {
            margin-top: 0;
        }

        .trimmed-content {
            display: none;
        }
    }
</style>

<section class="container main-section">
    <h1 class="page-title main-page-title_title"><?php the_title() ?></h1>

    <div class="contact-ricca-info entry-content static-content row">
        <div class="contact-ricca-info__image-wrapper col-12 col-md-6 text-center">
            <?php if (has_post_thumbnail()) {
                the_post_thumbnail('full');
            } ?>
        </div>
        <div class="contact-ricca-info__content col-12 col-md-6 text-center">
            <div class="contact-ricca-info__description">
                <?php
                $full_content = get_the_content();
                $trimmed_content = wp_trim_words($full_content, 20, '...'); // Adjust the number of words as needed
                ?>
                <div class="trimmed-content">
                    <?php echo $trimmed_content; ?>
                </div>
                <div class="full-content">
                    <?php echo $full_content; ?>
                </div>
                <span class="read-more-button"><?php _e("Read More"); ?></span>
            </div>
            <div class="contact-ricca-info__collections">
                <?php foreach ($collections as $collection) : ?>
                    <a href="<?= get_term_link($collection) ?>"
                       class="contact-ricca-info__collection-button button button--dark-filled"><span><?= $collection->name ?></span></a>
                <?php endforeach; ?>
            </div>
            <div class="contact-ricca-info__contact-details">
                <div class="row">
                    <div class="col-6 contact-ricca-info__contact-button contact-ricca-info__contact-button--messenger">
                        <a target="_blank" href="https://ig.me/m/riccasposa"
                           class="button button--dark-border-transform"><i
                                    class="fab fa-instagram"></i><span><?= _e("Go to Instagram") ?></span></a>

                    </div>
                    <div class="col-6 contact-ricca-info__contact-button contact-ricca-info__contact-button--whatsapp">
                        <a target="_blank" href="https://wa.me/+<?= $admin_phone_link; ?>"
                           class="button button--dark-border-transform"><i
                                    class="fab fa-whatsapp"></i><span><?= _e("Go to WhatsApp") ?></span></a>
                    </div>
                </div>
                <div class="row">
                    <?php echo do_shortcode('[contact-form-7 id="0d55d67" title="Contact Lead Phone"]') ?>
                </div>
                <div class="row">
                    <div class="col-12">
                        <a target="_blank" data-hystmodal="#map-modal" href="#"
                           class="show-shops-near-me-button button button--accent-filled"><span><?= _e("Show shops near me") ?></span></a>
                    </div>
                    <div class="col-12">
                        <a target="_blank" data-hystmodal="#map-modal" href="#"
                           class="show-all-shops-button button button--dark-border-transform"><span><?= _e("Show all shops") ?></span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="hystmodal" id="map-modal" aria-hidden="true">
    <div class="hystmodal__wrap">
        <div class="hystmodal__window" role="dialog" aria-modal="true">
            <button data-hystclose class="hystmodal__close">Close</button>
            <section class="contact-ricca-dealers-map">
                <div id="map" class="map"></div>
            </section>
        </div>
    </div>
</div>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= get_option('dbem_google_maps_browser_key') ?>"></script>
<script>
    <?php echo generate_dealers_json(); ?>

    const mapModal = new HystModal({
        linkAttributeName: "data-hystmodal",
        beforeOpen: function (modal) {
            console.log('Message before opening the modal');
            console.log(modal); //modal window object
        },
    });

    // Global variables
    let map;
    let markers = [];
    let detectedCountry = '';

    // Function to set the map on all markers in the array
    function setMapOnAll(map) {
        for (let i = 0; i < markers.length; i++) {
            markers[i].setMap(map);
        }
    }

    // Removes the markers from the map, but keeps them in the array
    function hideMarkers() {
        setMapOnAll(null);
    }

    // Shows any markers currently in the array
    function showMarkers() {
        setMapOnAll(map);
    }

    // Deletes all markers in the array by removing references to them
    function deleteMarkers() {
        hideMarkers();
        markers = [];
    }

    function loadAllCountries() {
        deleteMarkers();
        $.each(county, function (index, value) {
            value.forEach(function (marker) {
                markers.push(addMarker(map,
                    marker.lat,
                    marker.long,
                    marker.name,
                    "<?= get_template_directory_uri();?>/img/marker-map.svg",
                    marker.name));
            });
        });

        if (markers.length == 1) {
            map.setCenter(markers[0].getPosition());
            map.setZoom(8);
        } else {
            const bounds = new google.maps.LatLngBounds();
            for (let i = 0; i < markers.length; i++) {
                bounds.extend(markers[i].getPosition());
            }
            map.fitBounds(bounds);
        }
    }

    function addMarker(map, lat, long, title, icon, content) {
        const marker = new google.maps.Marker({
            position: new google.maps.LatLng(lat, long),
            title: title,
            icon: icon,
            map: map
        });
        const info = new google.maps.InfoWindow({
            content: content
        });
        marker.addListener('click', function () {
            info.open(map, marker);
        });
        return marker;
    }

    function initializeMap() {
        map = new google.maps.Map(document.getElementById("map"), {
            styles: <?= json_encode($google_maps_styles_json); ?>
        });
        loadAllCountries();
    }

    google.maps.event.addDomListener(window, 'load', initializeMap);

    // Function to detect the country and store it
    function detectCountry() {
        fetch("https://ipapi.co/json")
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                detectedCountry = data.country_name;
                console.log("Detected country: " + detectedCountry);
            })
            .catch(function () {
                console.log("Failed to detect country");
            });
    }

    // Call detectCountry on load
    detectCountry();

    // Function to zoom to detected country
    function zoomToDetectedCountry() {
        if (detectedCountry) {
            $.each(county, function (index, value) {
                if (index === detectedCountry) {
                    const bounds = new google.maps.LatLngBounds();
                    value.forEach(function (marker) {
                        bounds.extend(new google.maps.LatLng(marker.lat, marker.long));
                    });
                    map.fitBounds(bounds);
                }
            });
        }
    }

    // Event listeners for buttons
    document.querySelector('.show-shops-near-me-button').addEventListener('click', function () {
        document.querySelector('.contact-ricca-dealers-map').style.display = 'block';
        zoomToDetectedCountry();
    });

    document.querySelector('.show-all-shops-button').addEventListener('click', function () {
        document.querySelector('.contact-ricca-dealers-map').style.display = 'block';
        loadAllCountries();
    });
</script>
<script>
    const input = document.querySelector("#phone");
    window.intlTelInput(input, {
        separateDialCode: true,
        strictMode: true,
        initialCountry: "auto",
        geoIpLookup: function (success, failure) {
            fetch("https://ipapi.co/json")
                .then(function (res) {
                    return res.json();
                })
                .then(function (data) {
                    success(data.country_code);
                })
                .catch(function () {
                    failure();
                });
        }
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const readMoreButton = document.querySelector('.read-more-button');
        const description = document.querySelector('.contact-ricca-info__description');

        if (readMoreButton && description) {
            readMoreButton.addEventListener('click', function () {
                description.classList.toggle('expanded');
            });
        }
    });
</script>

<?php get_footer(); ?>
