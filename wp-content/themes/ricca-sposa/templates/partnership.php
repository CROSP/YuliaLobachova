<?php
/* Template Name: Partnership */
?>

<?php get_header(); ?>
    <link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri(); ?>/css/about.css"
          type="text/css" media="all">
    <link rel="stylesheet" id="style-css" href="<?php echo get_template_directory_uri(); ?>/css/partnership.css"
          type="text/css">

    <section class="partnership-block">
        <div class="title-block">
            <h2 class="partnership-title">AFFILIATE PROGRAM</h2>
            <hr class="partnership-title_bg">
        </div>
        <!-- <p>
            <?php //get_field('partnership')?>
        </p> -->

        <p class="partnership-text">
            If you want to enrich the collection of your boutique with dresses of
            RiccaSposa on the best terms, we invite you to become our partner. We are always open for cooperation and
            strive to make this cooperation with RiccaSposa maximum profitable.
            Experience of many years has allowed us to create advantageous terms of cooperation for customers.
        </p>
        </p>
        <div class="partnershipbBtn-form">
            <div class="partnership-btn_block">
                <button type="submit" class="partnership-btn" id="partnership">Partnership</button>
                <div class="partnership-btn_plus"><img src="<?= get_template_directory_uri(); ?>/img/plus.svg" alt="">
                </div>
            </div>
            <div class="partnership-btn_block">
                <button type="submit" class="partnership-btn" id="exlusive">exlusive Partnership</button>
                <div class="partnership-btn_plus"><img src="<?= get_template_directory_uri(); ?>/img/plus.svg" alt="">
                </div>
            </div>
            <div class="partnership-btn_block">
                <button type="submit" class="partnership-btn" id="franchise">Trunk Show</button>
                <div class="partnership-btn_plus"><img src="<?= get_template_directory_uri(); ?>/img/plus.svg" alt="">
                </div>
            </div>
        </div>

        <div class="container partnershipBlock-partnership" style="display: none;">
            <p>Yuliia Lobachova is a Ukrainian manufacturer of luxury wedding dresses.</p>
            <p>Being currently present in more than 50 countries, our brand is recognized all around the world. You can
                always meet us among the most important international events in the wedding industry, such as: NYLBFW,
                National Bridal Market Chicago, Barcelona Bridal Fashion Week and others.</p>
            <p>Every year we create and launch 4 wedding collections. We also have Evening and Plus size lines. </p>
            <p>We will be glad to cooperate with your company on following conditions:</p>
            <p>
            <ul>
                <li>Order production in 2 months</li>
                <li>DHL delivery in 2 weeks</li>
                <li>Minimum order - 5 dresses</li>
                <li>Possibility of tailoring dresses according to the measurements of the bride</li>
                <li>Possibility of changing fabrics, colors or details</li>
                <li>Payment conditions: 50% prepayment on order approval + 50% on shipment day</li>
                <li>Dedicated customer service team</li>
            </ul>
            </p>
            <p>We're looking forward to a successful partnership.</p>
        </div>

        <div class="partnershipBlock-exlusive" style="display: none;">
            <p>Yuliia Lobachova is a world-famous bridal and evening wear brand.</p>
            <p>Luxurious dresses that captivate you, from which you can not remove your gaze, and that inspire you to
                dream of magical events.</p>
            <p>Beautiful, graceful, feminine silhouettes of Yuliia Lobachova's wedding and evening dresses resemble works of
                art.</p>
            <p>Give yourself an opportunity to be the most charming person at an important event and choose Yuliia Lobachova
                dresses.</p>
        </div>

        <div class="container partnershipBlock-franchise" style="display: none;">
            <p>TRUNK SHOW is a special event in a bridal boutique where the brand's new or popular bridal collection is
                shown. This is a new and fresh look for salons and buyers to get attention and interest from customers
                in their region!</p>
            <p>The main advantages of TRUNK SHOW from Yuliia Lobachova:</p>
            <p>- the opportunity to be the first to see and demonstrate new dresses from new collections. This means you
                can be the first to take a look and choose dresses you've never seen before.</p>
            <p><b>Event Duration: </b>
                1-2 weeks
            </p>
            <p><b>Number of Dresses: </b>
                10 - 20 dresses.
            </p>
            <p><b>Payment: </b>
                FREE. Only pay for the delivery to another boutique
            </p>
            <p><b>Promotion: </b>
                TThrough various marketing channels, including social media, email marketing, and in-store signage, from
                boutique and brand
            </p>
            <p><b>Order Requirement: </b>
                From 7 pieces.</p>
            <p>
                Contact your sales manager for additional information
                customer@riccasposa.com
            </p>

        </div>
        <div class="partnership-line"></div>
    </section>

    <section class="partnership-form">
        <h2 class="partnership-form_title">PLEASE FILL BELOW FORM IN CASE OF INTEREST</h2>

        <?php echo do_shortcode('[contact-form-7 id="149" title="Contact form 1"]'); ?>

    </section>
    <script type="text/javascript">
        $(".partnership-title_bg").animate({width: "100%"}, 1500);

        $(document).ready(function () {
            $('#partnership').click(function () {
                $('.partnershipBlock-partnership').slideToggle(300);
                if ($('.partnershipBlock-exlusive').css('display') != 'none') {
                    $('.partnershipBlock-exlusive').slideToggle(300);
                }
                if ($('.partnershipBlock-franchise').css('display') != 'none') {
                    $('.partnershipBlock-franchise').slideToggle(300);
                }
                return false;
            });

            $('#exlusive').click(function () {
                $('.partnershipBlock-exlusive').slideToggle(300);
                if ($('.partnershipBlock-partnership').css('display') != 'none') {
                    $('.partnershipBlock-partnership').slideToggle(300);
                }
                if ($('.partnershipBlock-franchise').css('display') != 'none') {
                    $('.partnershipBlock-franchise').slideToggle(300);
                }
                return false;
            });

            $('#franchise').click(function () {
                $('.partnershipBlock-franchise').slideToggle(300);
                if ($('.partnershipBlock-partnership').css('display') != 'none') {
                    $('.partnershipBlock-partnership').slideToggle(300);
                }
                if ($('.partnershipBlock-exlusive').css('display') != 'none') {
                    $('.partnershipBlock-exlusive').slideToggle(300);
                }
                return false;
            });
        });

    </script>
<?php get_footer(); ?>