<?php
/**
 * Black Friday Hero Section Template Part
 * File: template-parts/black-friday-hero.php
 */

// Get Black Friday settings - try options page first, then regular field
$enable_black_friday = get_field('enable_black_friday_mode', 'option') ?: get_field('enable_black_friday_mode');
$black_friday_image = get_field('black_friday_image', 'option') ?: get_field('black_friday_image');
$black_friday_image_mobile = get_field('black_friday_image_mobile', 'option') ?: get_field('black_friday_image_mobile');
$black_friday_email = get_field('black_friday_email', 'option') ?: get_field('black_friday_email') ?: 'info@riccasposa.com'; // Default email

// Helper to resolve image URL - handles ID, array or URL string
if (!function_exists('ricca_sposa_resolve_black_friday_image_url')) {
    function ricca_sposa_resolve_black_friday_image_url($image) {
        if (empty($image)) {
            return '';
        }

        if (is_numeric($image)) {
            return wp_get_attachment_image_url($image, 'full');
        }

        if (is_array($image)) {
            return isset($image['url']) ? $image['url'] : '';
        }

        if (is_string($image)) {
            return $image;
        }

        return '';
    }
}

$black_friday_image_url = ricca_sposa_resolve_black_friday_image_url($black_friday_image);
$black_friday_mobile_image_url = ricca_sposa_resolve_black_friday_image_url($black_friday_image_mobile);

// Fallback to default image if toggle is enabled but no image set
if ($enable_black_friday && empty($black_friday_image_url)) {
    $black_friday_image_url = 'https://riccasposa.com/wp-content/uploads/2025/11/IMG_9704.jpg';
}

// Ensure mobile has at least the desktop image (fallback or user-set)
if (empty($black_friday_mobile_image_url)) {
    $black_friday_mobile_image_url = $black_friday_image_url;
}

// Check for GET parameter to auto-open modal
$auto_open_modal = isset($_GET['bf_offer']) && !empty($_GET['bf_offer']);

if ($enable_black_friday && !empty($black_friday_image_url)) : ?>
    <style>
        /* Black Friday Hero Styles */
        .video-top.black-friday-hero {
            height: 80vh;
            position: relative;
        }
        .video-top.black-friday-hero #video-container,
        .video-top.black-friday-hero .black-friday-container {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .video-top.black-friday-hero .black-friday-image-wrapper {
            width: 100%;
            height: 100%;
            display: block;
            position: absolute;
            top: 0;
            left: 0;
            overflow: hidden;
        }
        .video-top.black-friday-hero .black-friday-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .black-friday-hero .black-friday-center-button {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 4;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #000;
            padding: 15px 40px;
            cursor: pointer;
            font-size: 1.2rem;
            font-weight: 400;
            text-transform: uppercase;
            color: #000;
            font-family: 'Anglecia Pro', serif;
            transition: all 0.2s ease;
            letter-spacing: 1px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .black-friday-hero .black-friday-center-button:hover {
            background: rgba(0, 0, 0, 0.95);
            color: #fff;
            border-color: #000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        .black-friday-hero .black-friday-center-button.hidden {
            display: none;
        }
        .black-friday-hero .black-friday-buttons-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }
        .black-friday-hero .black-friday-buttons-overlay.active {
            display: flex;
        }
        .black-friday-hero .black-friday-buttons-overlay .black-friday-buttons-container {
            background: #fff;
            padding: 0;
            max-width: 1200px;
            width: 90%;
            height: auto;
            min-height: 400px;
            position: relative;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0;
        }
        .black-friday-hero .black-friday-buttons-container .black-friday-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #fff;
            border: 1px solid #000;
            font-size: 1.8rem;
            cursor: pointer;
            color: #000;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            transition: all 0.2s ease;
            font-weight: 300;
            line-height: 1;
            font-family: Arial, sans-serif;
        }
        .black-friday-hero .black-friday-buttons-container .black-friday-close:hover {
            background: #000;
            color: #fff;
        }
        .black-friday-hero .black-friday-button {
            background: transparent;
            border: 2px solid #000;
            border-right: none;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            transition: all 0.3s ease;
            text-align: center;
            position: relative;
            min-height: 200px;
        }
        .black-friday-hero .black-friday-button:last-child {
            border-right: 2px solid #000;
        }
        .black-friday-hero .black-friday-button:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
        .black-friday-hero .black-friday-button .bf-button-title {
            font-size: 1.8rem;
            font-weight: 600;
            text-transform: uppercase;
            color: #000;
            display: block;
            margin-bottom: 12px;
            font-family: 'Anglecia Pro', serif;
            line-height: 1.2;
        }
        .black-friday-hero .black-friday-button .bf-button-subtitle {
            font-size: 1.1rem;
            text-transform: uppercase;
            color: #000;
            display: block;
            font-weight: 400;
            font-family: 'Anglecia Pro', serif;
            line-height: 1.3;
        }
        @media only screen and (max-width: 768px) {
            .black-friday-hero .black-friday-center-button {
                padding: 12px 30px;
                font-size: 1rem;
            }
            .black-friday-hero .black-friday-buttons-container .black-friday-close {
                top: 10px;
                right: 10px;
                width: 40px;
                height: 40px;
                font-size: 1.5rem;
            }
            .black-friday-hero .black-friday-buttons-overlay .black-friday-buttons-container {
                width: 95%;
                grid-template-columns: 1fr;
                min-height: auto;
            }
            .black-friday-hero .black-friday-button {
                padding: 15px 10px;
                border-width: 1px;
                border-right: 2px solid #000;
                border-bottom: none;
                min-height: 120px;
            }
            .black-friday-hero .black-friday-button:last-child {
                border-bottom: 2px solid #000;
            }
            .black-friday-hero .black-friday-button .bf-button-title {
                font-size: 1.2rem;
            }
            .black-friday-hero .black-friday-button .bf-button-subtitle {
                font-size: 0.9rem;
            }
        }
    </style>
    <!-- Black Friday Hero Section -->
    <div class="video-top row black-friday-hero">
        <div id="video-container" class="black-friday-container">
            <picture class="black-friday-image-wrapper">
                <?php if (!empty($black_friday_mobile_image_url)) : ?>
                    <source media="(max-width: 768px)" srcset="<?php echo esc_url($black_friday_mobile_image_url); ?>">
                <?php endif; ?>
                <img src="<?php echo esc_url($black_friday_image_url); ?>" 
                    alt="Black Friday Offers" 
                    class="black-friday-image">
            </picture>
            
            <button class="black-friday-center-button" id="bf-center-button">CHOOSE YOUR OPTION</button>
            
            <div class="black-friday-buttons-overlay" id="bf-buttons-overlay">
                <div class="black-friday-buttons-container">
                    <button class="black-friday-close" id="bf-close-modal">×</button>
                    <button class="black-friday-button" data-offer="1" data-email="<?php echo esc_attr($black_friday_email); ?>">
                        <span class="bf-button-title">FREE DELIVERY</span>
                        <span class="bf-button-subtitle">ON THE 2027 COLLECTIONS</span>
                    </button>
                    <button class="black-friday-button" data-offer="2" data-email="<?php echo esc_attr($black_friday_email); ?>">
                        <span class="bf-button-title">EXCLUSIVE DISCOUNTS</span>
                        <span class="bf-button-subtitle">ON THE 2026 COLLECTION</span>
                    </button>
                    <button class="black-friday-button" data-offer="3" data-email="<?php echo esc_attr($black_friday_email); ?>">
                        <span class="bf-button-title">STOCK SALE</span>
                        <span class="bf-button-subtitle">UP TO 20 %</span>
                    </button>
                    <button class="black-friday-button" data-offer="4" data-email="<?php echo esc_attr($black_friday_email); ?>">
                        <span class="bf-button-title">ALL OFFERS</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function($) {
        'use strict';
        
        $(document).ready(function() {
            // Check if we should auto-open the modal from GET parameter
            var autoOpenModal = <?php echo $auto_open_modal ? 'true' : 'false'; ?>;
            
            // Email templates for each offer
            const emailTemplates = {
                '1': {
                    subject: 'FREE DELIVERY on the 2027 Collections',
                    message: 'Hello Ricca Sposa,\n\nMy name is [Name], I am from [Country], My boutique ... and I would like to receive the offer for FREE DELIVERY on the 2027 Collections.\n\nMy promo code is: BFRS25'
                },
                '2': {
                    subject: 'EXCLUSIVE DISCOUNT on the 2026 Collection',
                    message: 'Hello Ricca Sposa,\n\nMy name is [Name], I am from [Country], My boutique ... and I would like to receive the exclusive discount on the 2026 Collections.\n\nMy promo code is: BFRS25'
                },
                '3': {
                    subject: 'STOCK SALE Up to 20% Off',
                    message: 'Hello Ricca Sposa,\n\nMy name is [Name], I am from [Country], My boutique ... and I would like to receive the stock sale offer up to 70% off.\n\nMy promo code is: BFRS25'
                },
                '4': {
                    subject: 'Interested in All Offers',
                    message: 'Hello Ricca Sposa,\n\nMy name is [Name], I am from [Country], My boutique ... and I would like to receive all of your current offers.\n\nMy promo code is: BFRS25'
                }

            };

            // Handle center button click to show 4 buttons
            $('#bf-center-button').on('click', function(e) {
                e.preventDefault();
                var $this = $(this);
                var $overlay = $('#bf-buttons-overlay');
                if ($this.length && $overlay.length) {
                    $this.addClass('hidden');
                    $overlay.addClass('active');
                    $('body').css('overflow', 'hidden');
                }
            });

            // Handle close button click
            $('#bf-close-modal').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $overlay = $('#bf-buttons-overlay');
                var $centerButton = $('#bf-center-button');
                if ($overlay.length && $centerButton.length) {
                    $overlay.removeClass('active');
                    $centerButton.removeClass('hidden');
                    $('body').css('overflow', '');
                }
            });

            // Close modal on backdrop click
            $('#bf-buttons-overlay').on('click', function(e) {
                var $target = $(e.target);
                if ($target.hasClass('black-friday-buttons-overlay')) {
                    var $overlay = $(this);
                    var $centerButton = $('#bf-center-button');
                    if ($overlay.length && $centerButton.length) {
                        $overlay.removeClass('active');
                        $centerButton.removeClass('hidden');
                        $('body').css('overflow', '');
                    }
                }
            });

            // Handle button clicks - create mailto link directly
            $('.black-friday-button').on('click', function(e) {
                e.preventDefault();
                var $this = $(this);
                var offerType = $this.data('offer');
                var email = $this.data('email');
                
                // Get email template
                if (emailTemplates[offerType] && email) {
                    var template = emailTemplates[offerType];
                    var subject = template.subject;
                    var message = template.message;
                    
                    // Create mailto link
                    var mailtoLink = 'mailto:' + encodeURIComponent(email) +
                        '?subject=' + encodeURIComponent(subject) +
                        '&body=' + encodeURIComponent(message);
                    
                    // Open email client
                    if (mailtoLink) {
                        window.location.href = mailtoLink;
                    }
                }
            });
            
            // Auto-open modal if GET parameter is present
            if (autoOpenModal) {
                var $centerButton = $('#bf-center-button');
                var $overlay = $('#bf-buttons-overlay');
                if ($centerButton.length && $overlay.length) {
                    $centerButton.addClass('hidden');
                    $overlay.addClass('active');
                    $('body').css('overflow', 'hidden');
                }
            }
        });
    })(jQuery);
    </script>
<?php endif; ?>

