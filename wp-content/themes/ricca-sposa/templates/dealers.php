<?php
/* Template Name: Dealers */
?>

<?php get_header(); ?>
    <link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri();?>/css/about.css" type="text/css" media="all">
    <link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri();?>/css/dealers-1.1.css" type="text/css">

    <section class="title">
        <div class="dealers-block_title">
            <h1 class="dealers-title">OUR PARTNERS</h1>
            <hr class="dealers-title_bg">
        </div>
    </section>

    <section class="dealers-map">
        <div id="map" class="map"></div>
    </section>

    <section class="dealers-country">
        <h2 class="dealers-country_title">Select country from the list:</h2>
        <div class="dealers-listCountry">
            <?php
            echo generate_country_list();
            ?>

        </div>
    </section>

    <section class="dealers-block">
        <div class="dealers-selected">
            <h2 class="selected-title">Select country and city:</h2>
        </div>
<!--         <form action="dealers.php" mothod="post" name="selectedCountry" class="form-dealers_selected">
            <p class="pr form-selected_p">
                <label for="formCountry-selected" class="formCountry-label">
                    <span>Country</span>
                    <svg width="12" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0 4.75H12M5.7 10L5.7 0" stroke="#929292"/>
                    </svg>
                </label>
                <input type="text" name="form-country" id="formCountry-selected">
            </p>
            <p class="pr form-selected_p">
                <label for="formCountry-selected" class="formCountry-label">
                    <span>City</span>
                    <svg width="12" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0 4.75H12M5.7 10L5.7 0" stroke="#929292"/>
                    </svg>
                </label>
                <input type="text" name="form-country" id="formCountry-selected">
            </p>
        </form> -->

        <div class="dealers-line"></div>

        <div class="dealers-list">
            <div class="container-list cities-list"></div>
        </div>
    </section>

    <section class="dealers-map">
        <div class="dealers-map_block">
            <a href="/partnership/" class="dealers-map_btn">Join Us</a>
            <p class="dealers-map_string">How to become a partner of Yuliia Lobachova</p>
        </div>
    </section>

    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAEGT1m3rS0e7uwvz4zm2uTLBq425VB8hQ"></script>
    <script>
        <?php
            echo generate_dealers_json();
        ?>
    </script>
    <script type="text/javascript">

        $(".dealers-title_bg").animate({width: "100%"}, 1500);

        let map;
        let markers = [];

        // Sets the map on all markers in the array.
        function setMapOnAll(map) {
            for (let i = 0; i < markers.length; i++) {
                markers[i].setMap(map);
            }
        }

        // Removes the markers from the map, but keeps them in the array.
        function hideMarkers() {
            setMapOnAll(null);
        }

        // Shows any markers currently in the array.
        function showMarkers() {
            setMapOnAll(map);
        }

        // Deletes all markers in the array by removing references to them.
        function deleteMarkers() {
            hideMarkers();
            markers = [];
        }

        function loadAllCountries() {

            deleteMarkers();

            $.each( county, function( index, value ){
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
                var bounds = new google.maps.LatLngBounds();
                for (var i = 0; i < markers.length; i++) {
                    bounds.extend(markers[i].getPosition());
                }
                map.fitBounds(bounds);
            }
        }

        $(".listCountry-btn").click(function (event) {
            event.preventDefault();

            $('.dealers-block').show();
            $('.dealers-country').hide();
            var countryName = $(event.target).data('marker');

            deleteMarkers();

            let cities =  county[countryName];
            var citiesName = [];

            cities.forEach(function (marker) {

                citiesName.push(marker.name)
                markers.push(addMarker(map,
                    marker.lat,
                    marker.long,
                    marker.name,
                    "<?= get_template_directory_uri();?>/img/marker-map.svg",
                    marker.name));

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

            $('.cities-list').html('');

            var content = '<ul>';
            var cityLast = citiesName[citiesName.length ]
            var cityMiddle = citiesName[citiesName.length /2]

            citiesName.forEach(function (city) {

                if (cityLast === city) {
                    content += '<li>' + city + '</li></ul>';
                } else {
                    content += '<li>' + city + '</li>';
                }
                // else {
                //     if (cityMiddle !== city ) {
                //         content += '<li>' + city + '</li>';
                //     }
                //     else {
                //         content += '</ul><ul><li>' + city + '</li>';
                //     }
                // }
            });

            $('.cities-list').html(content);
        });

        function addMarker(map, lat, long, title, icon, content) {
            var marker = new google.maps.Marker({
                position: new google.maps.LatLng(lat, long),
                title: title,
                icon: icon,
                map: map
            });
            var info = new google.maps.InfoWindow({
                content: content
            });
            marker.addListener('click', function () {
                info.open(map, marker);
            });
            return marker;
        }

        function initializeMap() {
            map = new google.maps.Map(document.getElementById("map"));
            loadAllCountries();
        }

        google.maps.event.addDomListener(window, 'load', initializeMap);
    </script>
<?php get_footer(); ?>
