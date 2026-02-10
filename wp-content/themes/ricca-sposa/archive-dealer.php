<?php
/**
 * The template for displaying archive pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package WordPress
 * @subpackage Twenty_Twenty_One
 * @since Twenty Twenty-One 1.0
 */

get_header();

$description = get_the_archive_description();
?>

<?php
require_once __DIR__ . "/inc/CountryCodeConverter.php";
$dealers_data = array();
$google_maps_styles = get_option('dbem_google_maps_styles') ? json_decode(get_option('dbem_google_maps_styles')) : null;
if (have_posts()) : ?>

    <header class="page-header alignwide">
        <?php
        $post_type = get_post_type_object(get_archive_post_type());
        if ($post_type) {
            echo '<h1 class="page-title main-page-title_title">' . esc_html($post_type->labels->name) . '</h1>';
        }
        ?>
        <?php if ($description) : ?>
            <div class="archive-description"><?php echo wp_kses_post(wpautop($description)); ?></div>
        <?php endif; ?>
    </header>

    <div id="content-container" class="container posts-container">
        <div class="row">
            <div class="col-6 filter-container--search">
                <?php echo do_shortcode('[searchandfilter id="5245"]') ?>
            </div>
            <div class="col-6 filter-container--toggle">
                <div class="toggle-button toggle-button--map-list">
                    <input type="checkbox" id="toggle-view" class="toggleCheckbox"/>
                    <label for="toggle-view" class='toggleContainer'>
                        <span><?= _e("List") ?></span>
                        <span><?= _e("Map") ?></span>
                    </label>
                </div> <!-- This div tag was unclosed -->
            </div>

        </div>

        <div id="list-view" class="row">
            <?php
            while (have_posts()) : the_post();
                $country = get_field("country");
                $city = get_field("dealer_city");
                $address = get_field("address");
                $latitude = get_field("latitude");
                $longitude = get_field("longitude");
                $phone = get_field("phone_number");

                $dealers_data[] = array(
                    'title' => get_the_title(),
                    'lat' => $latitude,
                    'lng' => $longitude,
                    'address' => $address,
                    'phone' => $phone
                );

                get_template_part('template-parts/content', get_post_type(), 'excerpt');
            endwhile;
            ?>
        </div>
        <div id="map-view" class="row" style="display: none;">
            <div id="map" style="height: 500px; width: 100%;"></div>
        </div>
        <div class="row">
            <?php archive_posts_navigation(); ?>
        </div>
    </div>

<?php else : ?>
    <div class="row not-found">
        <h1 class="page-title main-page-title_title"><?= _e("Dealers not found, try change filters"); ?></h1>
    </div>
    <div class="row">
        <?php echo do_shortcode('[searchandfilter id="5245"]') ?>
    </div>
<?php endif; ?>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= get_option('dbem_google_maps_browser_key') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let dealersData = <?php echo json_encode($dealers_data); ?>;
        let map;
        let markers = [];
        let mapStyles = <?php echo json_encode($google_maps_styles); ?>;

        function initializeMap() {
            let mapOptions = {
                zoom: 2,
                center: {lat: 20, lng: 0}
            };
            if (mapStyles) {
                mapOptions.styles = mapStyles;
            }

            map = new google.maps.Map(document.getElementById("map"), mapOptions);
            loadAllDealers();
        }

        function loadAllDealers() {
            deleteMarkers();

            dealersData.forEach(function (dealer) {
                markers.push(addMarker(map, dealer.lat, dealer.lng, dealer.title, "<?php echo get_template_directory_uri();?>/img/marker-map.svg", dealer.address));
            });

            if (markers.length == 1) {
                map.setCenter(markers[0].getPosition());
                map.setZoom(8);
            } else {
                var bounds = new google.maps.LatLngBounds();
                for (var i = 0; i < markers.length; i++) {
                    bounds.extend(markers[i].getPosition());
                }
                map.fitBounds(bounds);
            }
        }

        function setMapOnAll(map) {
            for (let i = 0; i < markers.length; i++) {
                markers[i].setMap(map);
            }
        }

        function hideMarkers() {
            setMapOnAll(null);
        }

        function deleteMarkers() {
            hideMarkers();
            markers = [];
        }

        function addMarker(map, lat, lng, title, icon, address) {
            var marker = new google.maps.Marker({
                position: new google.maps.LatLng(lat, lng),
                title: title,
                icon: icon,
                map: map
            });
            var info = new google.maps.InfoWindow({
                content: '<h3>' + title + '</h3><p>' + address + '</p>'
            });
            marker.addListener('click', function () {
                info.open(map, marker);
            });
            return marker;
        }

        document.getElementById('toggle-view').addEventListener('click', function () {
            var mapView = document.getElementById('map-view');
            var listView = document.getElementById('list-view');

            if (mapView.style.display === 'none') {
                mapView.style.display = 'block';
                listView.style.display = 'none';
                this.textContent = 'Switch to list';
                google.maps.event.trigger(map, 'resize');
            } else {
                mapView.style.display = 'none';
                listView.style.display = 'flex';
                this.textContent = 'Switch to map';
            }
        });

        initializeMap();
    });
</script>

<script>
    $(document).ready(function () {
        var options = {
            searchable: true,
            placeholder: 'All Countries',
            searchtext: 'Country',
            selectedtext: 'countries'
        };
        NiceSelect.bind(document.querySelector('[name="_sft_country[]"]'), options);
    });
</script>

<?php get_footer(); ?>
