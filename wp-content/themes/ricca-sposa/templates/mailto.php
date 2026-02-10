<?php
/* Template Name: MailtTo */
?>

<?php get_header(); ?>
<?php
// Fetch and sanitize GET parameters
$subject = isset($_GET['subject']) ? htmlspecialchars($_GET['subject'], ENT_QUOTES, 'UTF-8') : '';
$message = isset($_GET['body']) ? htmlspecialchars($_GET['body'], ENT_QUOTES, 'UTF-8') : '';
$mailto = isset($_GET['mailto']) ? htmlspecialchars($_GET['mailto'], ENT_QUOTES, 'UTF-8') : '';

// Check if all required parameters are present
if (!empty($subject) && !empty($message) && !empty($mailto)) {
    // Build the mailto link
    $mailtoLink = "mailto:$mailto";
    $mailtoLink .= '?subject=' . rawurlencode($subject);
    $mailtoLink .= '&body=' . rawurlencode($message);

    // Redirect to the mailto link
    header("Location: $mailtoLink");
    exit();
}
// Start of your existing HTML structure
?>
<div class="container">
    <section class="mb-1 mt-5">
        <div class="main-page-title-container">
            <div class="main-page-title">
                <h1 class="main-page-title_title"><?php the_title(); ?></h1>
                <hr class="main-page-title_bg" style="width: 100%;">
            </div>
        </div>
    </section>
    <article class=" page type-page status-publish hentry">


        <div class="entry-content">
            <div class="pntrst_main_before_after"></div>
            <div class="wpcf7 js" id="wpcf7-f4206-p4207-o1" lang="en-US" dir="ltr">
                <div class="screen-reader-response"><p role="status" aria-live="polite" aria-atomic="true"></p>
                    <ul></ul>
                </div>
                <form action="/" method="post" class="wpcf7-form init" id="custom-mailto-form"
                      aria-label="Contact form" novalidate="novalidate" data-status="init">
                    <div style="display: none;">
                        <input type="hidden" name="_wpcf7" value="4206">
                        <input type="hidden" name="_wpcf7_version" value="5.8.4">
                        <input type="hidden" name="_wpcf7_locale" value="en_US">
                        <input type="hidden" name="_wpcf7_unit_tag" value="wpcf7-f4206-p4207-o1">
                        <input type="hidden" name="_wpcf7_container_post" value="4207">
                        <input type="hidden" name="_wpcf7_posted_data_hash" value="">
                    </div>
                    <div class="client-form">
                        <div class="group">
                            <input size="40" class="focused wpcf7-form-control wpcf7-text wpcf7-validates-as-required"
                                   autocomplete="mailto" aria-required="true" required="" aria-invalid="false"
                                   value="<?php echo htmlspecialchars($mailto); ?>" disabled type="text" name="mailto">
                            <span class="highlight"></span><span class="bar"></span>
                            <label>Recipient</label>
                        </div>

                        <div class="group">
                            <input size="40" class="focused wpcf7-form-control wpcf7-text wpcf7-validates-as-required"
                                   autocomplete="subject" aria-required="true" required="" aria-invalid="false"
                                   value="<?php echo htmlspecialchars($subject); ?>" type="text" name="subject">
                            <span class="highlight"></span><span class="bar"></span>
                            <label>Subject</label>
                        </div>

                        <div class="group">
                            <textarea cols="40" rows="10"
                                      class="wpcf7-form-control wpcf7-textarea wpcf7-validates-as-required"
                                      aria-required="true" required="" aria-invalid="false"
                                      name="message"><?php echo htmlspecialchars($message); ?></textarea>
                            <span class="highlight"></span><span class="bar"></span>
                            <label> Your message
                            </label>
                        </div>


                        <div class="group text-center">
                            <input class="wpcf7-form-control has-spinner appointment-submit-btn"
                                   type="submit" value="Submit"></div>
                    </div>
                </form>
            </div>
        </div><!-- .entry-content -->
    </article>

</div>
<script>
    document.getElementById('custom-mailto-form').addEventListener('submit', function (e) {
        var form = this;
        var subject = form.querySelector('[name="subject"]').value;
        var message = form.querySelector('[name="message"]').value;
        var mailto = form.querySelector('[name="mailto"]').value;

        var mailtoLink = 'mailto:' + encodeURIComponent(mailto) +
            '?subject=' + encodeURIComponent(subject) +
            '&body=' + encodeURIComponent(message);

        window.open(mailtoLink, '_blank');
    });
</script>
<?php get_footer(); ?>
