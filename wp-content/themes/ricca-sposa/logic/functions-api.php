<?php
function create_term_from_api($request)
{
    // Basic authentication
    $username = $_SERVER['PHP_AUTH_USER'];
    $password = $_SERVER['PHP_AUTH_PW'];
    $user = wp_authenticate($username, $password);

    if (is_wp_error($user)) {
        return new WP_Error('rest_forbidden', 'You are not currently logged in.', array('status' => 401));
    }

    // Parse the request body
    $data = json_decode($request->get_body(), true);
    if (!isset($data['name']) || !isset($data['taxonomy'])) {
        return new WP_Error('invalid_term_data', 'Invalid term data.', array('status' => 400));
    }

    // Create a new term
    $term = wp_insert_term(
        $data['name'],   // the term
        $data['taxonomy'], // the taxonomy
        array(
            'parent' => $data['parent'] ?? 0 // parent term id
        )
    );

    if (is_wp_error($term)) {
        return new WP_Error('cannot_create_term', $term->get_error_message(), array('status' => 400));
    }

    // Return the ID of the new term
    return new WP_REST_Response($term['term_id'], 200);
}

add_filter('wpcf7_form_elements', function ($content) {
    $content = preg_replace('/<(span).*?class="\s*(?:.*\s)?wpcf7-form-control-wrap(?:\s[^"]+)?\s*"[^\>]*>(.*)<\/\1>/i', '\2', $content);

    if (str_contains($content, 'aria-required="true"')) {
        $content = str_replace('aria-required="true"', 'aria-required="true" required', $content);
    }
    return $content;
});

add_action('rest_api_init', function () {
    register_rest_route('term-api/v1', '/create', array(
        'methods' => 'POST',
        'callback' => 'create_term_from_api',
        'permission_callback' => function () {
            return current_user_can('manage_categories');
        },
    ));
});
function upload_dress_image(WP_REST_Request $request)
{
    $files = $request->get_file_params();

    if (!isset($files['image'])) {
        return new WP_REST_Response('No image provided', 400);
    }

    $file = $files['image'];

    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');

    $attachment_id = media_handle_upload('image', 0); // 0 means no parent

    if (is_wp_error($attachment_id)) {
        return new WP_Error('upload_failed', $attachment_id->get_error_message(), array('status' => 500));
    }

    return new WP_REST_Response(array('id' => $attachment_id, 'url' => wp_get_attachment_url($attachment_id)), 200);
}

add_action('rest_api_init', function () {
    register_rest_route('dresses/v1', '/upload-image', array(
        'methods' => 'POST',
        'callback' => 'upload_dress_image',
        'permission_callback' => '__return_true'
    ));
});

add_action('rest_api_init', function () {
    register_rest_route('dresses/v1', '/search-dresses', array(
        'methods' => 'GET',
        'callback' => 'search_dresses_in_terms_with_price_list',
        'permission_callback' => '__return_true'
    ));
    register_rest_route('dresses/v1', '/collections', array(
        'methods' => 'GET',
        'callback' => 'get_dress_collections_api',
        'permission_callback' => '__return_true'
    ));
});
add_action('rest_api_init', function () {
    register_rest_route('api/v1', '/dresses/', array(
        'methods' => 'GET',
        'callback' => 'get_all_dresses',
    ));
});

add_action('rest_api_init', function () {
    // Endpoint for fetching managers
    register_rest_route('api/v1', '/managers', array(
        'methods' => 'GET',
        'callback' => 'get_all_managers',
        'permission_callback' => '__return_true'
    ));

    // Endpoint for fetching clients
    register_rest_route('api/v1', '/clients', array(
        'methods' => 'GET',
        'callback' => 'get_all_clients',
        'permission_callback' => '__return_true'
    ));
});
// Register the custom endpoint
add_action('rest_api_init', function () {
    register_rest_route('dress-api/v1', '/create', array(
        'methods' => 'POST',
        'callback' => 'create_or_update_dress_from_api',
        'permission_callback' => function () {
            return current_user_can('edit_posts');
        },
    ));
});

function get_all_managers()
{
    $args = array(
        'post_type' => 'client_order', // Assuming 'client_order' stores the manager information
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'fields' => 'ids' // Fetching post IDs only for performance
    );
    $managers_query = new WP_Query($args);
    $managers = [];

    // Collect unique managers
    if ($managers_query->have_posts()) {
        while ($managers_query->have_posts()) {
            $managers_query->the_post();
            $author_id = get_post_field('post_author', get_the_ID());
            if (!empty($author_id) && !in_array($author_id, $managers)) {
                $managers[] = $author_id;
            }
        }
    }
    wp_reset_postdata();

    // Get user data
    $manager_details = array_map(function ($id) {
        $user_info = get_userdata($id);
        return [
            'ID' => $user_info->ID,
            'display_name' => $user_info->display_name
        ];
    }, $managers);

    return new WP_REST_Response($manager_details, 200);
}

function get_all_clients()
{
    $args = array(
        'post_type' => 'clients', // Your custom post type for clients
        'posts_per_page' => -1,        // Retrieve all clients
        'post_status' => 'publish'  // Only get published posts
    );

    $client_query = new WP_Query($args);
    $clients = array();

    // Loop through the posts and get the required data
    if ($client_query->have_posts()) {
        while ($client_query->have_posts()) {
            $client_query->the_post();

            // Collecting the required fields directly on the same level
            $id = get_the_ID();
            $clients[] = array(
                'ID' => $id,
                'post_title' => get_the_title(),
                'name' => get_post_meta($id, 'name', true),
                'contact_person' => get_post_meta($id, 'contact_person', true),
                'country' => get_post_meta($id, 'country', true),
                'city' => get_post_meta($id, 'city', true),
                'post_code' => get_post_meta($id, 'post_code', true),
                'fax' => get_post_meta($id, 'fax', true),
                'phone' => get_post_meta($id, 'phone', true),
                'email' => get_post_meta($id, 'email', true),
                'address' => get_post_meta($id, 'address', true),
                'boutique_name' => get_post_meta($id, 'boutique_name', true),
                'website' => get_post_meta($id, 'website', true)
            );
        }
    }

    wp_reset_postdata(); // Reset the query

    return new WP_REST_Response($clients, 200);
}

add_action('rest_api_init', function () {
    register_rest_route('api/v1', '/client-orders', array(
        'methods' => 'GET',
        'callback' => 'get_client_orders',
        'permission_callback' => '__return_true'
    ));
});
function get_client_orders($request)
{
    // Extract parameters from the request
    $page_number = $request->get_param('start') ? (int)$request->get_param('start') : 0;
    $page_size = $request->get_param('size') ? (int)$request->get_param('size') : 10;
    $filters = $request->get_param('filters') ? json_decode($request->get_param('filters'), true) : [];
    $filter_modes = $request->get_param('filterModes') ? json_decode($request->get_param('filterModes'), true) : [];
    $global_filter = $request->get_param('globalFilter');
    $sorting = $request->get_param('sorting') ? json_decode($request->get_param('sorting'), true) : [];

    // Prepare arguments for WP_Query
    $args = [
        'post_type' => 'client_order',
        'post_status' => 'publish',
        'posts_per_page' => $page_size,
        'offset' => $page_number * $page_size,
        'meta_query' => [],
        'orderby' => []
    ];

    // Handle filters
    foreach ($filters as $filter) {
        if ($filter['id'] === 'Manager' && !empty($filter['value'])) {
            $args['author'] = (int)$filter['value']; // Filter by author ID
        } else if (!empty($filter['id']) && !empty($filter['value'])) {
            $args['meta_query'][] = [
                'key' => $filter['id'],
                'value' => $filter['value'],
                'compare' => $filter_modes[$filter['id']] ?? 'LIKE'
            ];
        }
    }

    // Global filter
    if (!empty($global_filter)) {
        $args['s'] = $global_filter;
    }

    // Handle sorting
    if (!empty($sorting)) {
        foreach ($sorting as $sort) {
            $args['orderby'][$sort['id']] = $sort['desc'] ? 'DESC' : 'ASC';
        }
    } else {
        $args['orderby'] = ['date' => 'DESC'];
    }

    // Perform the query
    $query = new WP_Query($args);
    $client_orders = [];

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $order_id = get_the_ID();
            $author_id = get_post_field('post_author', $order_id);
            $author_data = get_userdata($author_id);
            $client_id = get_post_meta($order_id, 'client', true);
            $client_post = get_post($client_id);

            $client_orders[] = [
                'ID' => $order_id,
                'date' => get_the_date(),
                'post_title' => get_the_title(),
                'author' => [
                    'ID' => $author_id,
                    'display_name' => $author_data->display_name,
                ],
                'order_data' => json_decode(get_post_meta($order_id, 'order_data', true)),
                'client' => [
                    'ID' => $client_id,
                    'post_title' => isset($client_post) ? $client_post->post_title : null,
                    'custom_fields' => get_post_custom($client_id)  // Assume you need all custom fields of the client
                ]
            ];
        }
    }

    wp_reset_postdata();

    // Prepare and return the response
    return new WP_REST_Response([
        'data' => $client_orders,
        'total' => $query->found_posts
    ], 200);
}


// The callback function to handle the request
function create_or_update_dress_from_api($request)
{
    // Basic authentication
    $username = $_SERVER['PHP_AUTH_USER'];
    $password = $_SERVER['PHP_AUTH_PW'];
    $user = wp_authenticate($username, $password);

    if (is_wp_error($user)) {
        return new WP_Error('rest_forbidden', 'You are not currently logged in.', array('status' => 401));
    }

    // Parse the request body
    $data = json_decode($request->get_body(), true);

    if (!isset($data['title']) || !isset($data['content']) || !isset($data['images'])) {
        return new WP_Error('invalid_product_data', 'Invalid product data.', array('status' => 400));
    }

    // Check if a dress with the same title already exists
    $existing_post = get_page_by_title($data['title'], OBJECT, 'dresses');

    if ($existing_post !== null) {
        // Update existing post
        $post_id = $existing_post->ID;
        $post_data = array(
            'ID' => $post_id,
            'post_content' => $data['content'],
            // Include any other fields you want to update
        );
        //wp_update_post($post_data);
    } else {
        // Create a new dress
        $post_id = wp_insert_post(array(
            'post_title' => $data['title'],
            'post_content' => $data['content'],
            'post_status' => 'publish',
            'post_type' => 'dresses',
        ));
    }

    if (is_wp_error($post_id)) {
        return $post_id; // Return the error if there's an issue creating/updating the post
    }

    // Assuming the use of ACF for images
    if (function_exists('update_field')) {
        $index = 0;
        $images_group = array();
        foreach ($data['images'] as $img) {
            $images_group['img_' . $index] = $img;
            $index++;
        }
        update_field('images', $images_group, $post_id);
    }

    // Set the taxonomy terms
    if (isset($data['terms']) && !empty($data['terms'])) {
        foreach ($data['terms'] as $term_id) {
            wp_set_object_terms($post_id, (int)$term_id, 'dress_collections', true);
        }
    }

    // Return the ID of the created/updated dress
    return new WP_REST_Response($post_id, 200);
}

function search_dresses_in_terms_with_price_list(WP_REST_Request $request)
{
    $taxonomy = 'dress_collections';
    $keyword = $request->get_param('keyword');
    if ($keyword === null || $keyword === '') {
        $keyword = '';
    } else {
        $keyword = is_string($keyword) ? trim($keyword) : '';
    }
    $search_all = $request->get_param('all');

    // Fetch terms -- if 'all' param is set, search ALL collections (not just ones with price_list_link)
    $term_args = array(
        'taxonomy' => $taxonomy,
        'hide_empty' => false,
    );
    if (!$search_all) {
        $term_args['meta_query'] = array(
            array(
                'key' => 'price_list_link',
                'value' => '',
                'compare' => '!=',
            ),
        );
    }
    $terms = get_terms($term_args);

    if (is_wp_error($terms) || empty($terms)) {
        return new WP_Error('no_terms_found', 'No terms found.', array('status' => 404));
    }

    $dresses = [];
    global $wpdb;

    foreach ($terms as $term) {
        $tax_query = array(
            array(
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => $term->term_id,
            ),
        );

        $kw = $keyword;
        $collection_name_matches = !empty($kw) && (
            stripos($term->name, $kw) !== false ||
            stripos($term->slug, $kw) !== false
        );

        if ($collection_name_matches) {
            // Keyword matches collection name (e.g. "YL") -> return ALL dresses from this collection
            $posts = get_posts(array(
                'post_type' => 'dresses',
                'numberposts' => -1,
                'post_status' => 'publish',
                'tax_query' => $tax_query,
            ));
        } else {
            // Run TWO queries and merge: (title match) OR (SKU match). Use partial SKU match (e.g. "YL 27-00" -> "YL 27-001", "YL 27-002").
            $by_sku = array();
            if (!empty($kw)) {
                $sku_like = '%' . $wpdb->esc_like($kw) . '%';
                $by_sku = get_posts(array(
                    'post_type' => 'dresses',
                    'numberposts' => -1,
                    'post_status' => 'publish',
                    'tax_query' => $tax_query,
                    'meta_query' => array(
                        array(
                            'key' => 'sku',
                            'value' => $sku_like,
                            'compare' => 'LIKE',
                        ),
                    ),
                ));
            }
            $by_title = array();
            if (!empty($kw)) {
                $by_title = get_posts(array(
                    'post_type' => 'dresses',
                    'numberposts' => -1,
                    'post_status' => 'publish',
                    'tax_query' => $tax_query,
                    's' => sanitize_text_field($kw),
                ));
            }
            $seen_ids = array();
            $posts = array();
            foreach (array_merge($by_sku, $by_title) as $p) {
                if (!isset($seen_ids[$p->ID])) {
                    $seen_ids[$p->ID] = true;
                    $posts[] = $p;
                }
            }
        }

        foreach ($posts as $post) {
            $raw_price = get_field('price_json_data', $post->ID);
            $price_data = is_string($raw_price) ? json_decode($raw_price, true) : (is_array($raw_price) ? $raw_price : null);
            if (!is_array($price_data)) {
                $price_data = array();
            }

            // Fetching dress images
            $mainImages = get_field('dress_images', $post->ID);
            $filteredImages = array();
            if (is_array($mainImages)) {
                $filteredImages = @array_filter($mainImages, function ($value) {
                    return is_array($value) && !empty($value);
                });
                $filteredImages = array_map(function ($it) {
                    return isset($it['url']) ? $it['url'] : '';
                }, $filteredImages);
                $filteredImages = array_values(array_filter($filteredImages));
            }
            $delivery_price = get_term_meta($term->term_id, 'delivery_price', true);
            $sku = get_field('sku', $post->ID);
            if (!is_string($sku)) {
                $sku = '';
            }

            $dresses[] = array(
                'id' => $post->ID,
                'title' => $post->post_title . (strlen($sku) ? ' ' . $sku : ''),
                'collection' => $term->name,
                'delivery_price' => $delivery_price,
                'images' => $filteredImages,
                'price_data' => $price_data,
            );
        }
    }

    if (empty($dresses)) {
        return new WP_REST_Response(['message' => 'No dresses found in the specified categories with the given search criteria.'], 200);
    }

    return new WP_REST_Response($dresses, 200);
}

function get_dress_collections_api(WP_REST_Request $request) {
    $taxonomy = 'dress_collections';
    $search = $request->get_param('search');
    
    $args = array(
        'taxonomy' => $taxonomy,
        'hide_empty' => false,
    );
    if ($search) {
        $args['search'] = $search;
    }
    
    $terms = get_terms($args);
    if (is_wp_error($terms) || empty($terms)) {
        return new WP_REST_Response(array(), 200);
    }
    
    $draft_ids = function_exists('get_draft_collection_term_ids') ? get_draft_collection_term_ids() : array();
    
    $result = array();
    foreach ($terms as $term) {
        if (in_array($term->term_id, $draft_ids)) continue;
        
        $dress_count = count(get_posts(array(
            'post_type' => 'dresses',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids',
            'tax_query' => array(array(
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => $term->term_id,
            )),
        )));
        
        $result[] = array(
            'id' => $term->term_id,
            'name' => $term->name,
            'slug' => $term->slug,
            'count' => $dress_count,
            'permalink' => get_term_link($term),
        );
    }
    
    return new WP_REST_Response($result, 200);
}

function create_or_update_client($clientInfo)
{
    $args = array(
        'post_type' => 'clients',
        'posts_per_page' => 1,
        'meta_query' => array(
            array(
                'key' => 'email',
                'value' => $clientInfo['email'],
                'compare' => '=',
            )
        )
    );
    $client_query = new WP_Query($args);

    if ($client_query->have_posts()) {
        // Client exists, so update
        $client_query->the_post();
        $post_id = get_the_ID();

        foreach ($clientInfo as $key => $value) {
            update_post_meta($post_id, $key, $value);
        }
    } else {
        // No client found, create new
        $post_id = wp_insert_post(array(
            'post_type' => 'clients',
            'post_title' => $clientInfo['name'],
            'post_status' => 'publish',
        ));

        if ($post_id) {
            foreach ($clientInfo as $key => $value) {
                update_post_meta($post_id, $key, $value);
            }
        }
    }

    return $post_id;
}

function register_dresses_update_endpoint()
{
    register_rest_route('dresses/v1', '/clientorder', array(
        'methods' => 'POST',
        'callback' => 'handle_client_order',
        'permission_callback' => function () {
            return true;
        },
    ));
}

add_action('rest_api_init', 'register_dresses_update_endpoint');

function handle_client_order($request)
{

    $payload = $request->get_json_params();
    // Call a function to process and send this data to Google Sheets
    $result = process_and_send_to_google_sheets($payload);

    if ($result) {
        return new WP_REST_Response('Order processed successfully.', 200);
    } else {
        return new WP_REST_Response('Failed to process order.', 500);
    }
}

function getAddedRowNumber($appendResponse)
{
    if (isset($appendResponse->getUpdates()->updatedRange)) {
        $updatedRange = $appendResponse->getUpdates()->updatedRange;
        // Regex to extract row number from a range like 'Sheet1!A32:P32'
        if (preg_match('/!A(\d+):/', $updatedRange, $matches)) {
            return (int)$matches[1]; // Return the row number as an integer
        }
    }
    return null; // Return null if no row number could be extracted
}

function create_client_order_post_with_date($payload)
{
    // Check if the necessary information is available
    if (empty($payload['clientInfo']['name']) || !is_array($payload)) {
        return false;
    }

    // Prepare the post title with the client's name and the current date
    $date_now = date('Y-m-d'); // Format the date as Year-Month-Day
    $post_title = wp_strip_all_tags($payload['clientInfo']['name']) . ' - ' . $date_now;

    // Prepare the post data
    $post_data = array(
        'post_title' => $post_title,
        'post_status' => 'publish',
        'post_type' => 'client_order', // Ensure the 'client_order' custom post type is registered
    );

    // Insert the post into the database
    $post_id = wp_insert_post($post_data);

    if ($post_id === 0) {
        // Handle error in post creation
        return false;
    }

    // Use json_encode with JSON_UNESCAPED_UNICODE to preserve Cyrillic characters
    $json_payload = json_encode($payload, JSON_UNESCAPED_UNICODE);

    // Save the payload as JSON in a custom field named 'order_data'
    update_post_meta($post_id, 'order_data', $json_payload);

    return true; // Indicate success
}

function process_and_send_to_google_sheets($payload)
{
    require_once get_stylesheet_directory() . '/inc/vendor/autoload.php'; // Ensure this path is correct

    $client = setup_google_client();
    $service = new Google_Service_Sheets($client);
    $current_user = wp_get_current_user();
    $user_name = $current_user->display_name;
    $user_login = $current_user->user_login;

    $spreadsheetId = '1s6dF-e9-wa1lWpy5LIFIRWdBWzabhaemFsnYzstoPcA';
    $range = 'Sheet1!A1';

    $clientInfo = $payload['clientInfo'];
    $items = $payload['items'];
    $clientRow = [
        empty($clientInfo['name']) ? "" : $clientInfo['name'],
        empty($clientInfo['contact_person']) ? "" : $clientInfo['contact_person'],
        empty($clientInfo['country']) ? "" : $clientInfo['country'],
        empty($clientInfo['city']) ? "" : $clientInfo['city'],
        empty($clientInfo['post_code']) ? "" : $clientInfo['post_code'],
        empty($clientInfo['fax']) ? "" : $clientInfo['fax'],
        empty($clientInfo['phone']) ? "" : $clientInfo['phone'],
        empty($clientInfo['email']) ? "" : $clientInfo['email'],
        empty($clientInfo['address']) ? "" : $clientInfo['address'],
        empty($clientInfo['boutiqueName']) ? "" : $clientInfo['boutiqueName'],
        empty($clientInfo['website']) ? "" : $clientInfo['website'],
        implode("\n", array_map(function ($item) use ($payload) {
            $accessories = implode(", ", array_map(function ($acc) use ($payload) {
                return "{$acc['name']}/{$acc['prices'][$payload['currency']]}/{$acc['editablePrice'][$payload['currency']]}";
            }, $item['accessories']));
            return "{$item['model']} {$item['modelName']} ({$item['collection']}) | {$item['originalPrice'][$payload['currency']]} | {$item['color']}  | {$item['size']}  | {$item['quantity']} | {$item['price'][$payload['currency']]} | $accessories | {$item['note']}";
        }, $items)),
        empty($payload['orderNotes']) ? "" : $payload['orderNotes'],
        empty($payload['currency']) ? "" : $payload['currency'],
        empty($payload['totalOrderPrice']) ? "" : $payload['totalOrderPrice'],
        $user_name . "(" . $user_login . ")",
    ];
    $totalDressesCount = 0;
    foreach ($payload['items'] as $item) {
        $totalDressesCount += intval($item['quantity']);
    }
    $client_id = create_or_update_client($clientInfo);
    $payload['clientId'] = $client_id;

    $values = [$clientRow];
    $body = new Google_Service_Sheets_ValueRange(['values' => $values]);
    $params = ['valueInputOption' => 'RAW'];
    try {
        //  $current_user = get_user_by_email("bridal@riccasposa.com");
        $current_user = wp_get_current_user();
        $manager_name = "";
        if ($current_user->exists()) {
            $manager_name = $current_user->display_name;
        }
        create_client_order_post_with_date($payload);
        $result = $service->spreadsheets_values->append($spreadsheetId, $range, $body, $params);
        $added_row_num = getAddedRowNumber($result);

        insertOrderDataGoogleSheetsForManagers("1Av4B7l-m4ln2vhglCHFg-lDiADKCpPbPkIid97GuNZM", $totalDressesCount, $clientInfo['name'], $clientInfo['address'], date('d/m/Y'), $manager_name, $payload['orderNotes'], $payload['currency'], $payload['totalOrderPrice'], $added_row_num);
        // Retrieve the admin email address from site settings
        $adminEmail = get_option('admin_email');

        // $result = send_order_email_with_template($payload, $clientInfo['email']);
        $excel = generateOrderExcel($payload);
        //$result = send_order_email_with_template($payload, $adminEmail);
//        $result = send_order_email_with_template($payload, "Bridal@riccasposa.com", "RiccaSposa New Client Order", $excel);

        if ($current_user->exists()) {
            $result = send_order_email_with_template($payload, $current_user->user_email, "RiccaSposa New Client Order", $excel);
        }
        if ($result) {
            echo "Email successfully sent to the admin.";
        } else {
            echo "Failed to send the email.";
        }
        return true;
    } catch (Exception $e) {
        dd($e);
        return false;
    }
}

function generateOrderExcel($payload)
{
    require(get_stylesheet_directory() . "/inc/vendor/autoload.php"); // Ensure that this path is correct

    $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    $spreadsheet = $reader->load(get_stylesheet_directory() . "/orderforms/OrderForm.xlsx"); // Replace with the actual path to your template

    $sheet = $spreadsheet->getActiveSheet();

    // Filling in the company information
    $sheet->setCellValue('C4', $payload['clientInfo']['name'] ?? '');
    $sheet->setCellValue('C5', $payload['clientInfo']['address'] ?? '');
    $sheet->setCellValue('C6', $payload['clientInfo']['country'] ?? '');
    $sheet->setCellValue('C7', $payload['clientInfo']['phone'] ?? '');
    $sheet->setCellValue('C8', $payload['clientInfo']['email']);
    $sheet->setCellValue('C9', $payload['orderNotes']);
    $sheet->setCellValue('L4', $payload['clientInfo']['contact_person'] ?? '');
    $sheet->setCellValue('L5', $payload['clientInfo']['city'] ?? '');
    $sheet->setCellValue('L6', $payload['clientInfo']['post_code'] ?? '');
    $sheet->setCellValue('L7', '');
    $sheet->setCellValue('L8', $payload['clientInfo']['website'] ?? '');
    $sizeSystem = $payload['sizeSystem'] ?? 'eur';
    $sizes = SIZE_OPTIONS[$sizeSystem];
    for ($i = 0; $i < count($sizes); $i++) {
        $sheet->setCellValueByColumnAndRow(6 + $i, 11, $sizes[$i]);
    }
    for ($col = 1; $col <= 16; $col++) {
        $cellValue = $sheet->getCellByColumnAndRow($col, 10)->getValue();
        if (strpos($cellValue, '{{CURRENCY}}') !== false) {
            $updatedCellValue = str_replace('{{CURRENCY}}', $payload['currency'], $cellValue);
            $sheet->setCellValueByColumnAndRow($col, 10, $updatedCellValue);
        }
    }

    $row = 12;
    $itemNo = 1;
    foreach ($payload['items'] as $item) {
        // If needed, insert a new row before populating it
        $sheet->insertNewRowBefore($row, 1);

        // Generate the accessories list string
        $totalAccessoriesPrice = 0;
        $accessoriesList = array_map(function ($acc) use (&$totalAccessoriesPrice, $payload) {
            if ($acc['selected'] == true) {
                $totalAccessoriesPrice += intval($acc['editablePrice'][$payload['currency']]);
                return "{$acc['name']}/{$acc['editablePrice'][$payload['currency']]}";
            }
            return "";
        }, $item['accessories']);
        $accessories = implode(", ", array_filter($accessoriesList));
        $itemData = [
            $itemNo,
            $item['model'],
            '',
            $item['color'],
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            '', // Placeholder for sizes, will be handled separately
            getItemPriceWithPercentageDifference($payload, $item),
            $accessories,
            $item['quantity'],
            intval($item['price'][$payload['currency']]) * intval($item['quantity']) + $totalAccessoriesPrice,
            $item['note'],
        ];

        $sheet->fromArray($itemData, null, 'A' . $row);
        $sheet->getRowDimension($row)->setRowHeight(250);
        if (!empty($item['images'])) {
            $imagePath = downloadImage($item['images'][0]); // Ensure this function properly downloads the image and returns the path

            $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
            $drawing->setName('Item Image ' . $itemNo);
            $drawing->setDescription('Item Image');
            $drawing->setPath($imagePath);
            $drawing->setWidth(325);
            $drawing->setHeight(325);
            $drawing->setResizeProportional(false); // Set to false if aspect ratio does not need to be maintained
            $drawing->setCoordinates('C' . $row);
            $drawing->setWorksheet($sheet);
        }
        $sizeColumn = array_search($item['size'], $sizes) + 6; // Offset to match the size columns index
        if ($sizeColumn !== false) {
            $sheet->setCellValueByColumnAndRow($sizeColumn, $row, 1);
        }

        $itemNo++;
        $row++;
    }
    $sheet->setCellValue([15, $row], intval($payload['totalOrderPrice']));
    $sheet->setCellValue([15, $row + 1], str_replace("{{PREPAYMENT_VALUE}}", intval($payload['prepaymentValue']), $sheet->getCell([15, $row + 1])->getValue()));
    $sheet->setCellValue([15, $row + 2], str_replace("{{TOTAL_DELIVERY}}", intval($payload['totalDeliveryPrice']), $sheet->getCell([15, $row + 1])->getValue()));
    $sheet->setCellValue([16, $row + 3], str_replace("{{ORDER_NOTES}}", $payload['orderNotes'], $sheet->getCell([16, $row + 3])->getValue()));
    $sheet->setCellValue([1, $row + 4], str_replace("{{DATE}}", date('d-m-Y'), $sheet->getCell([1, $row + 3])->getValue()));
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $fileName = get_stylesheet_directory() . '/orderforms/order_' . time() . '.xlsx'; // Adjust the path as necessary
    $writer->save($fileName);

    return $fileName;
}

function getItemPriceWithPercentageDifference($payload, $item)
{
    $itemPrice = $item['price'][$payload['currency']];

    try {
        $originalPrice = $item['originalPrice'][$payload['currency']];
        $originalPrice = empty($originalPrice) ? 1 : $originalPrice;
        $percentageDifference = round((($itemPrice - $originalPrice) / $originalPrice) * 100, 2);
        return $percentageDifference == 0 ? number_format($itemPrice, 2) : number_format($itemPrice, 2) . ' (' . $percentageDifference . '%)';
    } catch (\Exception $ex) {
        return $itemPrice;
    }
}

function send_order_email_with_template($payload, $toEmail, $subject = "Yuliia Lobachova Order Created", $attachmentFilePath = '')
{
    // Define the path to your HTML template
    $templateFilePath = get_stylesheet_directory() . '/exhibitionform/client_order_template.html';
    // Load the HTML content from the template file
    $htmlTemplate = file_get_contents($templateFilePath);
    // Check if the file was loaded correctly
    if ($htmlTemplate === false) {
        return false; // Error handling if file not loaded
    }
    // Replace placeholders in the template with actual data
    $placeholders = [
        '{{COMPANY_NAME}}' => $payload['clientInfo']['name'] ?? '',
        '{{CONTACT_PERSON}}' => $payload['clientInfo']['contact_person'] ?? '',
        '{{ADDRESS}}' => $payload['clientInfo']['address'] ?? '',
        '{{CITY}}' => $payload['clientInfo']['city'] ?? '',
        '{{CURRENCY}}' => $payload['currency'] ?? '',
        '{{COUNTRY}}' => $payload['clientInfo']['country'] ?? '',
        '{{POST_CODE}}' => $payload['clientInfo']['post_code'] ?? '',
        '{{TEL}}' => $payload['clientInfo']['phone'] ?? '',
        '{{FAX}}' => $payload['clientInfo']['fax'] ?? '',
        '{{E_MAIL}}' => $payload['clientInfo']['email'] ?? '',
        '{{WEBSITE}}' => $payload['clientInfo']['website'] ?? '',
        '{{COMMENTS}}' => $payload['orderNotes'] ?? '',
        '{{ITEM_ROWS}}' => build_item_rows_html($payload['items'], $payload),
        '{{TOTAL}}' => $payload['totalOrderPrice'] ?? '',
        '{{TOTAL_DELIVERY}}' => $payload['totalDeliveryPrice'] ?? '',
        '{{DATE}}' => date('Y-m-d'),
        '{{SIGNATURE}}' => '',
    ];
    foreach ($placeholders as $placeholder => $value) {
        $htmlTemplate = str_replace($placeholder, $value, $htmlTemplate);
    }
    // Setup email parameters
    $to = $toEmail; // Use the provided email address
    $headers = array('Content-Type: text/html; charset=UTF-8');
    $attachments = array();
    if (!empty($attachmentFilePath) && file_exists($attachmentFilePath) && filesize($attachmentFilePath) > 0) {
        $attachments[] = $attachmentFilePath; // Add the attachment file to the array
    }
    // Send the email
    if (wp_mail($to, $subject, $htmlTemplate, $headers, $attachments)) {
        return true; // Email sent successfully
    } else {
        return false; // Email sending failed
    }
}

function build_item_rows_html($items, $payload)
{
    $html = '';
    foreach ($items as $index => $item) {
        // Assuming $item['accessories'] is an array of accessories for each item
        $totalAccessoriesPrice = 0;

        $accessoriesList = array_map(function ($acc) use (&$totalAccessoriesPrice, $payload) {
            if ($acc['selected'] == true) {
                $totalAccessoriesPrice += intval($acc['editablePrice'][$payload['currency']]);
                return "{$acc['name']}/{$acc['editablePrice'][$payload['currency']]}";
            }
            return "";
        }, $item['accessories']);
        $accessories = implode(", ", $accessoriesList);
        $dress_url = get_permalink(intval($item['id']));
        $price_formatted = getItemPriceWithPercentageDifference($payload, $item);
        $item_image = isset($item['images']) && !empty($item['images']) ? $item['images'][0] : "";
        $html .= "<tr>
            <td>" . ($index + 1) . "</td>
            <td><a href='{$dress_url}'><img style='max-height: 100px;' src='{$item_image}'/></a></td>
            <td>{$item['model']}</td>
            <td>{$item['color']}</td>
            <td>{$item['size']}</td>
            <td>{$item['note']}</td>
            <td>$accessories</td>
            <td>{$price_formatted}</td>
            <td>{$item['quantity']}</td>
            <td>" . ($item['price'][$payload['currency']] * $item['quantity'] + $totalAccessoriesPrice) . "</td>
        </tr>";
    }
    return $html;
}

function insertOrderDataGoogleSheetsForManagers($spreadsheetId, $totalDressesCnt, $clientName, $address, $orderDate, $manager, $comments, $currency, $orderAmount, $extOrderID)
{
    $client = setup_google_client();
    $service = new Google_Service_Sheets($client);
    $sheetName = "Замовлення";
    // Define the range to search for an empty "Client name"
    $range = $sheetName . '!B:B'; // Include explicit sheet name
    $response = $service->spreadsheets_values->get($spreadsheetId, $range);
    $values = $response->getValues();

    // Find the first empty row in the Client Name column
    $emptyRow = count($values) + 1; // Start from the first row
    // Update only specific cells, not the whole row
    $updates = [
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!B' . $emptyRow,
            'values' => [[$clientName]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!D' . $emptyRow,
            'values' => [[$orderDate]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!F' . $emptyRow,
            'values' => [[$manager]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!L' . $emptyRow,
            'values' => [[$comments]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!N' . $emptyRow,
            'values' => [[$address]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!P' . $emptyRow,
            'values' => [[strtoupper($currency)]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!M' . $emptyRow,
            'values' => [[$totalDressesCnt]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!Q' . $emptyRow,
            'values' => [[intval($orderAmount)]]
        ]),
        new Google_Service_Sheets_ValueRange([
            'range' => $sheetName . '!Z' . $emptyRow,
            'values' => [[$extOrderID]]
        ])
    ];
    // Batch update the values
    $body = new Google_Service_Sheets_BatchUpdateValuesRequest([
        'valueInputOption' => 'USER_ENTERED',
        'data' => $updates
    ]);

    $result = $service->spreadsheets_values->batchUpdate($spreadsheetId, $body);
    return $result;
}

?>