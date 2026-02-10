<?php
// Include WordPress and EM_Event class
define('WP_USE_THEMES', false);
require(dirname(__DIR__) . '/wp-load.php');

// Include Composer's autoload
require dirname(__DIR__) . '/wp-content/themes/ricca-sposa/vendor/autoload.php';

use EM_Event_Locations\Event_Location, EM_Event_Locations\Event_Locations;

// Define constants for steps
define('STEP_TITLE', 1);
define('STEP_DATE_RANGE', 2);
define('STEP_TIME_SELECTION', 3);
define('STEP_TIME_RANGE', 4);
define('STEP_IMAGE', 5);
define('STEP_DESCRIPTION', 6);
define('STEP_LOCATION_SELECTION', 7);
define('STEP_ADD_LOCATION_NAME', 8);
define('STEP_ADD_LOCATION_ADDRESS', 9);
define('STEP_ADD_LOCATION_LINK', 12);
define('STEP_TYPE_SELECTION', 13);
define('STEP_COLLECTIONS_SELECTION', 14);
define('STEP_BOOTH_INFORMATION', 15);
define('STEP_EXTERNAL_LINK_REGISTRATION', 16);
define('STEP_CONFIRMATION', 17);
define('STEP_COMPLETE', 18);

// Initialize Telegram Bot API (Assuming you're using the Telegram Bot SDK)
use Telegram\Bot\Api;

$botToken = '8088242649:AAFpkZr1KCLPfzXuj2gDXmpEL2zo1u-A-WI';
// Initialize Telegram API
$telegram = new Api($botToken);
programmatic_login("telegrambot");
//$json_string = '{"location_name":"dddd","location_address":"Via Concordato, 89015 Palmi RC, Italy","location_postcode":"89015","location_country":"IT","location_town":"Palmi","location_latitude":38.3630367,"location_longitude":15.853518}';
//
//// Decode JSON string into an associative array
//$location_data = json_decode($json_string, true);
//
//// Check if JSON decoding was successful
//if ($location_data === null) {
//    die('Invalid JSON format');
//}
//
//// Create a new location instance
//$location = new EM_Location();
//$location->location_name = sanitize_text_field($location_data['location_name']);
//$location->location_address = sanitize_text_field($location_data['location_address']);
//$location->location_postcode = sanitize_text_field($location_data['location_postcode']);
//$location->location_country = sanitize_text_field($location_data['location_country']);
//$location->location_town = sanitize_text_field($location_data['location_town']);
//$location->location_latitude = floatval($location_data['location_latitude']);
//$location->location_longitude = floatval($location_data['location_longitude']);
//
//// Save the new location
//if ($location->save()) {
//    dd("Location successfully created!");
//} else {
//    dd($location->get_errors());
//
//    dd( "Failed to create location.");
//}

/**
 * Process each update from Telegram
 */
function processUpdate($telegram, $update)
{
    global $botToken; // Ensure access to $botToken within the function

    // Handle callback queries first (for inline keyboards)
    if ($update->getCallbackQuery()) {
        handleCallbackQuery($telegram, $update->getCallbackQuery());
        return;
    }

    // Handle message updates
    $message = $update->getMessage();
    if (!$message) {
        return;
    }

    $chat_id = $message->getChat()->getId();
    $text = trim($message->getText(true));

    // Retrieve session
    $session = get_transient("telegram_bot_session_$chat_id") ?: [];

    // **Handle "Cancel" Command Globally**
    if (strtolower($text) === 'cancel' || strtolower($text) === '/cancel') {
        // Reset the session
        delete_transient("telegram_bot_session_$chat_id");

        // Inform the user
        $telegram->sendMessage([
            'chat_id' => $chat_id,
            'text' => "❌ **Event creation has been canceled.**\nYou can start over anytime by sending a new message.",
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode([
                'keyboard' => [
                    ['Start New Event']
                ],
                'one_time_keyboard' => true,
                'resize_keyboard' => true
            ])
        ]);
        return;
    }

    // Initialize step if not set
    if (!isset($session['step'])) {
        $session['step'] = STEP_TITLE;
        $telegram->sendMessage([
            'chat_id' => $chat_id,
            'text' => "👋 Welcome! Let's add a new event. Please enter the **Title of the event**:",
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode([
                'keyboard' => [
                    ['Cancel']
                ],
                'one_time_keyboard' => true,
                'resize_keyboard' => true
            ])
        ]);
        set_transient("telegram_bot_session_$chat_id", $session, 3600);
        return;
    }

    // Handle steps using constants
    $current_step = $session['step'];

    switch ($current_step) {
        case STEP_TITLE:
            $session['title'] = sanitize_text_field($text);
            $session['step'] = STEP_DATE_RANGE;
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "📅 Enter the **Date range of the event** (e.g., 2024-05-01 to 2024-05-05):",
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
            break;

        case STEP_DATE_RANGE:
            // Validate date range
            if (preg_match('/^\d{4}-\d{2}-\d{2} to \d{4}-\d{2}-\d{2}$/', $text)) {
                list($start_date, $end_date) = explode(' to ', $text);
                $session['start_date'] = $start_date;
                $session['end_date'] = $end_date;
                $session['step'] = STEP_TIME_SELECTION;
                // Provide options for time
                $keyboard = [
                    ['Whole Day'],
                    ['Specify Time'],
                    ['Cancel']
                ];
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⏰ Select the **Time of the event**:",
                    'reply_markup' => json_encode(['keyboard' => $keyboard, 'one_time_keyboard' => true, 'resize_keyboard' => true]),
                    'parse_mode' => 'Markdown'
                ]);
            } else {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Invalid date format. Please enter the **Date range** in the format `YYYY-MM-DD to YYYY-MM-DD`.",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            }
            break;

        case STEP_TIME_SELECTION:
            if ($text === 'Whole Day') {
                $session['time_option'] = 'whole_day';
                $session['step'] = STEP_IMAGE;
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "📸 Please send the **Image** for the event (send as a photo).",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            } elseif ($text === 'Specify Time') {
                $session['time_option'] = 'range';
                $session['step'] = STEP_TIME_RANGE;
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⏰ Enter the **Time range** (e.g., 09:00 to 17:00):",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            } else {
                $keyboard = [
                    ['Whole Day'],
                    ['Specify Time'],
                    ['Cancel']
                ];
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Please choose a valid option.",
                    'reply_markup' => json_encode(['keyboard' => $keyboard, 'one_time_keyboard' => true, 'resize_keyboard' => true]),
                    'parse_mode' => 'Markdown'
                ]);
            }
            break;

        case STEP_TIME_RANGE:
            // Validate time range
            if (preg_match('/^\d{2}:\d{2} to \d{2}:\d{2}$/', $text)) {
                list($start_time, $end_time) = explode(' to ', $text);
                $session['start_time'] = $start_time;
                $session['end_time'] = $end_time;
                $session['step'] = STEP_IMAGE;
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "📸 Please send the **Image** for the event (send as a photo).",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            } else {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Invalid time format. Please enter the **Time range** in the format `HH:MM to HH:MM`.",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            }
            break;

        case STEP_IMAGE:
            if ($message->getPhoto()) {
                $photos = $message->getPhoto();
                if ($photos && $photos->count() > 0) {
                    // Get the highest resolution photo
                    $photo = $photos->last();
                    $file_id = $photo->getFileId();
                    // Get the file path
                    $file = $telegram->getFile(['file_id' => $file_id]);
                    $file_path = $file->getFilePath();
                    // Download the image
                    $image_url = "https://api.telegram.org/file/bot$botToken/$file_path";
                    $image_data = file_get_contents($image_url);
                    $image_name = basename($file_path);
                    // Save the image to WordPress media library
                    $upload_dir = wp_upload_dir();
                    $image_path = $upload_dir['path'] . '/' . $image_name;
                    file_put_contents($image_path, $image_data);
                    $wp_filetype = wp_check_filetype($image_name, null);
                    $attachment = [
                        'guid' => $upload_dir['url'] . '/' . basename($image_path),
                        'post_mime_type' => $wp_filetype['type'],
                        'post_title' => sanitize_file_name($image_name),
                        'post_content' => '',
                        'post_status' => 'inherit'
                    ];
                    $attach_id = wp_insert_attachment($attachment, $image_path);
                    require_once(ABSPATH . 'wp-admin/includes/image.php');
                    $attach_data = wp_generate_attachment_metadata($attach_id, $image_path);
                    wp_update_attachment_metadata($attach_id, $attach_data);

                    $session['image_id'] = $attach_id;
                    $session['step'] = STEP_DESCRIPTION;
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "📝 Enter the **Description** (optional) or type `Skip` to skip:",
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Skip', 'Cancel']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ]),
                        'parse_mode' => 'Markdown'
                    ]);
                } else {
                    // Handle the case where getPhoto() did not return an array or is empty
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "⚠️ No image detected. Please send a valid image (as a photo).",
                        'parse_mode' => 'Markdown',
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Cancel']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                }
            } else {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Please send a valid image (as a photo).",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            }
            break;

        case STEP_DESCRIPTION:
            if (strtolower($text) === 'skip') {
                // User chose to skip the description
                $session['description'] = 'N/A';
                $session['step'] = STEP_LOCATION_SELECTION;
            } elseif (strtolower($text) !== 'cancel') {
                // User provided a description
                $session['description'] = sanitize_textarea_field($text);
                $session['step'] = STEP_LOCATION_SELECTION;
            }
            // Proceed to Location Selection
            $locations = get_posts([
                'post_type' => 'location',
                'numberposts' => -1,
                'post_status' => 'publish',
            ]);
            $keyboard = [];
            $keyboard[] = ['Add New Location'];
            foreach ($locations as $location) {
                if (is_object($location) && isset($location->post_title) && is_string($location->post_title)) {
                    $keyboard[] = [$location->post_title];
                }
            }
            $keyboard[] = ['Skip'];
            $keyboard[] = ['Cancel'];

            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "📍 Select the **Location**:",
                'reply_markup' => json_encode(['keyboard' => $keyboard, 'one_time_keyboard' => true, 'resize_keyboard' => true]),
                'parse_mode' => 'Markdown'
            ]);

            break;

        case STEP_LOCATION_SELECTION:
            if ($text === 'Add New Location') {
                $session['step'] = STEP_ADD_LOCATION_NAME;
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "📌 Enter the **Name** of the new location:",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            } else {
                // Handle selecting existing location
                $location = new_get_page_by_title($text, OBJECT, 'location');
                if ($location && !is_wp_error($location)) {
                    $em_location = em_get_location($location->ID, 'post_id'); // Using EM_Location Class
                    if ($em_location && !is_wp_error($em_location)) {
                        $session['location_id'] = $em_location->location_id;
                        $session['step'] = STEP_TYPE_SELECTION;

                        // Proceed to Type selection
                        $type_options = get_terms([
                            'taxonomy' => 'event-categories', // Changed Taxonomy
                            'hide_empty' => false,
                        ]);

                        $keyboard = [];
                        foreach ($type_options as $type) {
                            if (is_object($type) && isset($type->name) && is_string($type->name)) {
                                $keyboard[] = [$type->name];
                            }
                        }
                        $keyboard[] = ['Cancel'];

                        $telegram->sendMessage([
                            'chat_id' => $chat_id,
                            'text' => "🎨 Select the **Type** of the event:",
                            'reply_markup' => json_encode(['keyboard' => $keyboard, 'one_time_keyboard' => true, 'resize_keyboard' => true]),
                            'parse_mode' => 'Markdown'
                        ]);
                    } else {
                        // Handle invalid EM_Location
                        $telegram->sendMessage([
                            'chat_id' => $chat_id,
                            'text' => "⚠️ Invalid location selected. Please try again.",
                            'reply_markup' => json_encode([
                                'keyboard' => [['Cancel']],
                                'one_time_keyboard' => true,
                                'resize_keyboard' => true
                            ])
                        ]);
                    }
                } else {
                    // Handle invalid location
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "⚠️ Invalid location selected. Please try again.",
                        'reply_markup' => json_encode([
                            'keyboard' => [['Cancel']],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                }
            }
            break;

        case STEP_ADD_LOCATION_NAME:
            $session['new_location_name'] = sanitize_text_field($text);
            $session['step'] = STEP_ADD_LOCATION_ADDRESS;
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "🏠 Enter the **Address** of the new location:",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
            break;

        case STEP_ADD_LOCATION_ADDRESS:
            $session['new_location_address'] = sanitize_text_field($text);
            // Use Google Geocoding API to fetch location details
            define('GOOGLE_API_KEY', 'AIzaSyD8vq7kUHUR3CDtIPk0AVvar0c2IxHFWos'); // Replace with your actual Google API Key
            $response = wp_remote_get('https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($session['new_location_address']) . '&key=' . GOOGLE_API_KEY);
            if (is_wp_error($response)) {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Failed to retrieve location details. Please try again.",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
                return;
            }
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            if ($data['status'] !== 'OK' || empty($data['results'])) {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Unable to find location details. Please enter a valid address.",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
                return;
            }
            $result = $data['results'][0];
            $formatted_address = $result['formatted_address'];
            $lat = $result['geometry']['location']['lat'];
            $lng = $result['geometry']['location']['lng'];
            $address_components = $result['address_components'];
            $postcode = '';
            $country = '';
            $country_short = '';
            $town = 'N/A'; // Initialize with default value

            foreach ($address_components as $component) {
                if (in_array('postal_code', $component['types'])) {
                    $postcode = $component['long_name'];
                }
                if (in_array('country', $component['types'])) {
                    $country = $component['long_name'];
                    $country_short = $component['short_name'];
                }
                if (in_array('locality', $component['types'])) {
                    $town = $component['long_name'];
                }
            }

            // Check term existence and get term id
            $term = term_exists($country, 'country');

            if ($term !== 0 && $term !== null) {
                $term_id = $term['term_id'];
            } else {
                $term_info = wp_insert_term($country, 'country');
                if (is_wp_error($term_info)) {
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "⚠️ Failed to create country term. Please try again.",
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Cancel']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                    return;
                }
                $term_id = $term_info['term_id'];
            }
            $term_id = intval($term_id);

            $session['formatted_address'] = sanitize_text_field($formatted_address);
            $session['latitude'] = floatval($lat);
            $session['longitude'] = floatval($lng);
            $session['postcode'] = sanitize_text_field($postcode);
            $session['country'] = sanitize_text_field($country_short);
            $session['town'] = sanitize_text_field($town); // Assign town/city to session

            $session['step'] = STEP_ADD_LOCATION_LINK;
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "🔗 Enter the **Link** for the new location (optional) or type `Skip` to skip:",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Skip', 'Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
            break;

        case STEP_ADD_LOCATION_LINK:
            $session['new_location_link'] = sanitize_url($text);
            // **Create the new location using EM_Location Class**
            $location = new EM_Location();
            $location->location_name = sanitize_text_field($session['new_location_name']);
            $location->location_address = sanitize_text_field($session['formatted_address']);
            $location->location_postcode = sanitize_text_field($session['postcode']);
            $location->location_country = sanitize_text_field($session['country']);
            $location->location_town = sanitize_text_field($session['town']); // Assign town/city to location
            $location->location_latitude = floatval($session['latitude']);
            $location->location_longitude = floatval($session['longitude']);
//            $logged_data = json_encode([
//                'location_name' => $location->location_name,
//                'location_address' => $location->location_address,
//                'location_postcode' => $location->location_postcode,
//                'location_country' => $location->location_country,
//                'location_town' => $location->location_town,
//                'location_latitude' => $location->location_latitude,
//                'location_longitude' => $location->location_longitude
//            ]);

             //dd("<script>console.log('Location Data: ' + " . json_encode($logged_data) . ");</script>");
            // Save the new location
            if ($location->save()) {
                $session['location_id'] = $location->location_id;
                $session['step'] = STEP_TYPE_SELECTION;
                // Proceed to Type selection
                $type_options = get_terms([
                    'taxonomy' => 'event-categories', // Adjusted Taxonomy
                    'hide_empty' => false,
                ]);
                $keyboard = [];
                foreach ($type_options as $type) {
                    $keyboard[] = [$type->name];
                }
                $keyboard[] = ['Cancel'];
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "✅ New location added. Select the **Type** of the event:",
                    'reply_markup' => json_encode(['keyboard' => $keyboard, 'one_time_keyboard' => true, 'resize_keyboard' => true]),
                    'parse_mode' => 'Markdown'
                ]);
            } else {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Failed to add new location. Please try again.",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
                // Reset session
                delete_transient("telegram_bot_session_$chat_id");
                return;
            }
            break;

        case STEP_TYPE_SELECTION:
            // Assume user selected a type
            $type = get_term_by('name', $text, 'event-categories'); // Changed Taxonomy
            if ($type) {
                $session['type_id'] = $type->term_id;
                $session['step'] = STEP_COLLECTIONS_SELECTION;

                // Proceed to Collections selection with inline keyboard
                $collections = get_terms([
                    'taxonomy' => 'colections_type', // Adjust taxonomy if different
                    'hide_empty' => false,
                ]);

                if (!empty($collections) && !is_wp_error($collections)) {
                    $inline_keyboard = [];
                    foreach ($collections as $collection) {
                        $inline_keyboard[] = [
                            [
                                'text' => $collection->name,
                                'callback_data' => 'collection_' . $collection->term_id
                            ]
                        ];
                    }
                    // **Added "Next" Button**
                    $inline_keyboard[] = [
                        ['text' => 'Next', 'callback_data' => 'next_collections'],
                        ['text' => 'Skip', 'callback_data' => 'skip_collections'],
                        ['text' => 'Cancel', 'callback_data' => 'cancel']
                    ];

                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "🎁 Select **Collections** (you can choose multiple):",
                        'reply_markup' => json_encode([
                            'inline_keyboard' => $inline_keyboard
                        ]),
                        'parse_mode' => 'Markdown'
                    ]);

                    // Initialize selected_collections in session
                    if (!isset($session['selected_collections'])) {
                        $session['selected_collections'] = [];
                    }

                    $session['step'] = STEP_COLLECTIONS_SELECTION;
                } else {
                    // No collections available, proceed to Booth Information
                    $session['step'] = STEP_BOOTH_INFORMATION;
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "🛠️ Enter the **Booth** information (optional) or type `Skip`:",
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Skip', 'Cancel']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                }
            } else {
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Invalid type selected. Please try again.",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            }
            break;

        case STEP_COLLECTIONS_SELECTION:
            // This step is handled via callback queries
            // Users interact with inline keyboards, so no message handling here
            // Any message here can be ignored or handled as needed
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "⚠️ Please use the buttons to select collections or type `Skip` to skip.",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Skip', 'Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
            break;

        case STEP_BOOTH_INFORMATION:
            $session['booth'] = (strtolower($text) === 'skip') ? 'N/A' : sanitize_text_field($text);
            $session['step'] = STEP_EXTERNAL_LINK_REGISTRATION;
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "🔗 Enter the **External Link** for the event (optional) or type `Skip` to skip:",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Skip', 'Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ]),
                'parse_mode' => 'Markdown'
            ]);
            break;

        case STEP_EXTERNAL_LINK_REGISTRATION:
            $session['external_link'] = (strtolower($text) === 'skip') ? 'N/A' : sanitize_url($text);
            $session['step'] = STEP_CONFIRMATION;

            // Proceed to Confirmation
            // Prepare confirmation details
            $location = em_get_location($session['location_id'], 'location_id'); // Using EM_Location Class
            $type = get_term($session['type_id'], 'event-categories'); // Changed Taxonomy
            $collection_ids = isset($session['selected_collections']) ? $session['selected_collections'] : [];
            $collection_names = !empty($collection_ids) ? implode(', ', wp_list_pluck(get_terms(['taxonomy' => 'colections_type', 'include' => $collection_ids, 'hide_empty' => false]), 'name')) : 'N/A';
            $booth = isset($session['booth']) ? esc_html($session['booth']) : 'N/A';
            $external_link = isset($session['external_link']) ? esc_url($session['external_link']) : 'N/A';

            $confirmation_text = "📝 **Please confirm the event details:**\n\n" .
                "• **Title**: " . esc_html($session['title']) . "\n" .
                "• **Date Range**: " . esc_html($session['start_date'] . ' to ' . $session['end_date']) . "\n" .
                "• **Time Start**: " . (isset($session['start_time']) ? esc_html($session['start_time']) : 'Whole Day') . "\n" .
                "• **Time End**: " . (isset($session['end_time']) ? esc_html($session['end_time']) : 'Whole Day') . "\n" .
                "• **Description**: " . (isset($session['description']) ? esc_html($session['description']) : 'N/A') . "\n" .
                "• **Location**: " . ($location ? esc_html($location->location_name) : 'N/A') . "\n" .
                "• **Type**: " . ($type ? esc_html($type->name) : 'N/A') . "\n" .
                "• **Collections**: " . $collection_names . "\n" .
                "• **Booth**: " . $booth . "\n" .
                "• **External Link**: " . ($external_link !== 'N/A' ? "<a href='{$external_link}'>Link</a>" : 'N/A') . "\n\n" .
                "🔽 Type `Confirm` to add the event or `Cancel` to abort.";

            $keyboard = [
                ['Confirm', 'Cancel']
            ];

            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => $confirmation_text,
                'parse_mode' => 'HTML', // Changed to HTML for clickable link
                'disable_web_page_preview' => true,
                'reply_markup' => json_encode([
                    'keyboard' => $keyboard,
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);

            break;

        case STEP_CONFIRMATION:
            if (strtolower($text) === 'confirm') {
                // Utilize EM_Event class to create and save the event
                $event = new EM_Event();

                // Set event properties from session
                $event->event_name = sanitize_text_field($session['title']);
                $event->event_start_date = sanitize_text_field($session['start_date']);
                $event->event_end_date = sanitize_text_field($session['end_date']);

                if ($session['time_option'] === 'whole_day') {
                    $event->event_all_day = 1;
                } else {
                    $event->event_start_time = sanitize_text_field($session['start_time']);
                    $event->event_end_time = sanitize_text_field($session['end_time']);
                }

                $event->post_content = isset($session['description']) ? sanitize_textarea_field($session['description']) : '';
                $event->location_id = isset($session['location_id']) ? intval($session['location_id']) : 0;
                // Force publish: bot runs without a logged-in user, so EM would save as 'pending' otherwise.
                $event->force_status = 'publish';
                // So event appears in listings: EM filters by event_type/event_archetype; NULL excludes the row.
                $event->event_type = 'single';
                $event->event_archetype = defined('EM_POST_TYPE_EVENT') ? EM_POST_TYPE_EVENT : 'event';
                // **Set Booth via event_attributes['booth']**
                if (isset($session['booth']) && $session['booth'] !== 'N/A') {
                    $event->event_attributes['booth'] = sanitize_text_field($session['booth']);
                }
                $res = $event->save();
                if ($res && isset($session['booth']) && $session['booth'] !== 'N/A') {
                    update_field('booth', $event->event_attributes['booth'], $event->post_id);
                }

                // **Set Custom ACF Field 'collections'**
                if (isset($session['selected_collections']) && !empty($session['selected_collections'])) {
                    update_field('collections', array_map('intval', $session['selected_collections']), $event->post_id);
                }
                if (isset($session['new_location_link']) && !empty($session['new_location_link'])) {
                    $locationUrl = new \EM_Event_Locations\URL($event);
                    $locationUrl->url = $session['new_location_link'];
                    $locationUrl->save();
                }
                // **Assign Term to 'event-categories' Taxonomy Instead of type_id**
                if (isset($session['type_id'])) {
                    wp_set_object_terms($event->post_id, intval($session['type_id']), 'event-categories');
                }
                // **Set External Link as a Custom ACF Field**
                if (isset($session['external_link']) && $session['external_link'] !== 'N/A') {
                    update_field('external_registration_link', esc_url($session['external_link']), $event->post_id);
                }

                // **Set Featured Image**
                if (isset($session['image_id'])) {
                    set_post_thumbnail($event->post_id, $session['image_id']);
                }

                // Save the event
                if ($res) {
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "✅ **Event added successfully!** 🎉",
                        'parse_mode' => 'Markdown',
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Start New Event']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                    // Reset session
                    delete_transient("telegram_bot_session_$chat_id");
                } else {
                    // Handle save failure
                    $errors = $event->get_errors(); // Assuming get_errors() method exists
                    $error_message = !empty($errors) ? implode("\n", $errors) : "Unknown error occurred.";
                    $telegram->sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "⚠️ **Failed to add the event.**\n$error_message",
                        'parse_mode' => 'Markdown',
                        'reply_markup' => json_encode([
                            'keyboard' => [
                                ['Start New Event']
                            ],
                            'one_time_keyboard' => true,
                            'resize_keyboard' => true
                        ])
                    ]);
                    // Optionally, log errors for debugging
                    error_log("EM_Event Save Error: " . print_r($errors, true));
                    // Reset session
                    delete_transient("telegram_bot_session_$chat_id");
                }
            } elseif (strtolower($text) === 'cancel') {
                // Handle cancellation
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "❌ **Event creation has been canceled.**\nYou can start over anytime by sending a new message.",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Start New Event']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
                // Reset session
                delete_transient("telegram_bot_session_$chat_id");
            } else {
                // Prompt user to type 'Confirm' or 'Cancel'
                $telegram->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => "⚠️ Please type `Confirm` to add the event or `Cancel` to abort.",
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            ['Confirm', 'Cancel']
                        ],
                        'one_time_keyboard' => true,
                        'resize_keyboard' => true
                    ])
                ]);
            }
            break;

        default:
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "⚠️ An error occurred. Please try again.",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Start New Event']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
            delete_transient("telegram_bot_session_$chat_id");
            break;
    }

    // Save the session
    set_transient("telegram_bot_session_$chat_id", $session, 3600);
}

/**
 * Handle Callback Queries (for Inline Keyboards)
 */
function handleCallbackQuery($telegram, $callback)
{
    $data = $callback->getData();
    $chat_id = $callback->getMessage()->getChat()->getId();

// Retrieve session
    $session = get_transient("telegram_bot_session_$chat_id") ?: [];

    if ($session['step'] === STEP_COLLECTIONS_SELECTION) {
        if (strpos($data, 'collection_') === 0) {
            // User toggles a collection
            $collection_id = intval(str_replace('collection_', '', $data));

            if (!isset($session['selected_collections'])) {
                $session['selected_collections'] = [];
            }

            if (in_array($collection_id, $session['selected_collections'])) {
                // Deselect
                $session['selected_collections'] = array_diff($session['selected_collections'], [$collection_id]);
            } else {
                // Select
                $session['selected_collections'][] = $collection_id;
            }

            // Remove duplicate IDs
            $session['selected_collections'] = array_unique($session['selected_collections']);

            // Acknowledge the callback
            $telegram->answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Selection updated',
                'show_alert' => false
            ]);

            // Update the confirmation text
            $selected_names = [];
            if (!empty($session['selected_collections'])) {
                $selected_terms = get_terms([
                    'taxonomy' => 'colections_type',
                    'include' => $session['selected_collections'],
                    'hide_empty' => false,
                ]);
                foreach ($selected_terms as $term) {
                    $selected_names[] = $term->name;
                }
            }
            $confirmation = !empty($selected_names) ? 'Selected: ' . implode(', ', $selected_names) : 'No collections selected';

            // Recreate the inline keyboard with checkmarks for selected collections
            $collections = get_terms([
                'taxonomy' => 'colections_type',
                'hide_empty' => false,
            ]);

            $inline_keyboard = [];
            foreach ($collections as $collection) {
                $is_selected = in_array($collection->term_id, $session['selected_collections']);
                $inline_keyboard[] = [
                    [
                        'text' => $collection->name . ($is_selected ? ' ✅' : ''),
                        'callback_data' => 'collection_' . $collection->term_id
                    ]
                ];
            }
            // **Added "Next" Button**
            $inline_keyboard[] = [
                ['text' => 'Next', 'callback_data' => 'next_collections'],
                ['text' => 'Skip', 'callback_data' => 'skip_collections'],
                ['text' => 'Cancel', 'callback_data' => 'cancel']
            ];

            // Edit the original message to show current selections
            $telegram->editMessageText([
                'chat_id' => $chat_id,
                'message_id' => $callback->getMessage()->getMessageId(),
                'text' => "🎁 Select **Collections** (you can choose multiple):\n$confirmation",
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => $inline_keyboard
                ])
            ]);

            // Save the updated session
            set_transient("telegram_bot_session_$chat_id", $session, 3600);
        } elseif ($data === 'skip_collections') {
            // User chose to skip collections
            $session['collections'] = [];
            $session['step'] = STEP_BOOTH_INFORMATION;
            set_transient("telegram_bot_session_$chat_id", $session, 3600);

            // Inform the user and proceed
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "🛠️ Enter the **Booth** information (optional) or type `Skip`:",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Skip', 'Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);

            // Acknowledge the callback
            $telegram->answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Collections skipped',
                'show_alert' => false
            ]);
        } elseif ($data === 'next_collections') {
            // **Handle "Next" Button Pressed**
            $session['step'] = STEP_BOOTH_INFORMATION;
            set_transient("telegram_bot_session_$chat_id", $session, 3600);

            // Inform the user and proceed
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "🛠️ Enter the **Booth** information (optional) or type `Skip`:",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Skip', 'Cancel']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);

            // Acknowledge the callback
            $telegram->answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Proceeding to Booth Information',
                'show_alert' => false
            ]);
        } elseif ($data === 'cancel') {
            // Handle "Cancel" command globally
            delete_transient("telegram_bot_session_$chat_id");
            $telegram->sendMessage([
                'chat_id' => $chat_id,
                'text' => "❌ **Event creation has been canceled.**\nYou can start over anytime by sending a new message.",
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode([
                    'keyboard' => [
                        ['Start New Event']
                    ],
                    'one_time_keyboard' => true,
                    'resize_keyboard' => true
                ])
            ]);
        }

        return;
    }
}

/**
 * EM_Event Class Placeholder
 * Ensure that the EM_Event class is properly defined and included.
 * The provided code snippet should be placed in 'path/to/your/EM_Event_Class.php'
 */

// Start polling
// Polling parameters
$offset = 0;
$limit = 100; // Maximum allowed by Telegram
$timeout = 30; // Seconds

while (true) {
    try {
        // Fetch updates
        $updates = $telegram->getUpdates([
            'offset' => $offset,
            'limit' => $limit,
            'timeout' => $timeout
        ]);

        foreach ($updates as $update) {
            processUpdate($telegram, $update);
            // Update the offset to the next update
            $offset = $update->getUpdateId() + 1;
        }

        // Optional: Sleep briefly to avoid hitting rate limits
        usleep(500000); // Sleep for 0.5 seconds
    } catch (Exception $e) {
        // Log the error and continue
        error_log("Telegram Bot Polling Error: " . $e->getMessage());
        // Sleep before retrying to prevent rapid error loops
        sleep(5);
    }
}
// Alternatively, if using long polling without a webhook, adjust accordingly
?>
