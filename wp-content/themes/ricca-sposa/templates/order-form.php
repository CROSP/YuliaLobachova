<?php
/* Template Name: Order form */

get_header("empty");

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

?>
<link href="/wp-content/themes/ricca-sposa/exhibitionform/exhibitionform/build/static/css/main.e6c13ad2.css"
      rel="stylesheet">

<noscript>You need to enable JavaScript to run this app.</noscript>
<div id="root"></div>
<!-- Correct the paths to your React app's JS -->
<script defer="defer"
        src="/wp-content/themes/ricca-sposa/exhibitionform/exhibitionform/build/static/js/main.f7853448.js"></script>
    <style>
        .fcb-container {
            display: none;
        }
    </style>

<?php get_footer("empty") ?>