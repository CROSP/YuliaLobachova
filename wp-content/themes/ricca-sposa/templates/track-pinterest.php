<?php
/* Template Name: Track Pinterest */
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
<section class="text-center container main-section">
    <img style="max-width: 100%; max-height: 50vh;" alt="Yuliia Lobachova Pinterest" src="/wp-content/uploads/2024/06/pinterest-icon-512x512-3vn0ggs9.png"/>
</section>
<script type="text/javascript">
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
            window.location.href = 'https://www.pinterest.com/riccasposa_official/';
        });
    }
</script>
<?php get_footer(); ?>
