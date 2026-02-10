<?php
/* Template Name: Track instagram */
?>

<?php get_header(); ?>
<style>
    .footer-wrapper {
        display: none;
    }

    .header-wrapper {
        display: none;
    }
</style>
<section class=" text-center container main-section">
    <img style="max-width: 100%; max-height: 50vh;" alt="Yuliia Lobachova Instagram"
         src="/wp-content/uploads/2024/06/Instagram_logo_2016.svg.webp"/>
</section>
<script type="text/javascript">
    let retryCount = 0;

    function waitForFBQ(callback) {
        // check for the generic script
        // easiest check to prevent race condition
        if (window.fbq && window.fbq.version) {
            callback();
        } else {
            retryCount += 1;
            if (retryCount < 10) {
                setTimeout(waitForFBQ.bind(null, callback), 1000);
            } else {
                callback();
            }
        }
    }

    window.onload = function () {
        waitForFBQ(function () {
            window.location.href = 'https://www.instagram.com/riccasposa/';
        });
    }
</script>
<?php get_footer(); ?>
