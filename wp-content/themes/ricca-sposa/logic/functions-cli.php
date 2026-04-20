<?php
function setup_google_client()
{
    $client = new Google_Client();

    $client->setApplicationName('Dresses Update from Google Sheets');
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS, Google_Service_Sheets::DRIVE]);
    //  $client->setAuthConfig(get_stylesheet_directory() . '/creds/crosp-310911-144d42039fa7.json'); // Update with the path to your credentials
    $client->setAuthConfig(get_stylesheet_directory() . '/creds/riccasposaweb.json'); // Update with the path to your credentials

    return $client;
}

function parse_dress_sheet_data($sheet_id, $column_mapping = null, $start_row = 2) {
    $client = setup_google_client();
    $service = new Google_Service_Sheets($client);

    // First, get the spreadsheet metadata to find the first sheet
    try {
        $spreadsheet = $service->spreadsheets->get($sheet_id);
        $sheets = $spreadsheet->getSheets();
        
        if (empty($sheets)) {
            throw new Exception("No sheets found in the spreadsheet");
        }
        
        // Get the first sheet name
        $first_sheet = $sheets[0];
        $sheet_name = $first_sheet->getProperties()->getTitle();
        
        WP_CLI::log("Using sheet: {$sheet_name}");
        
    } catch (Exception $e) {
        WP_CLI::warning("Could not get sheet metadata, falling back to 'Sheet1': " . $e->getMessage());
        $sheet_name = 'Sheet1';
    }

    $range = $sheet_name;
    $response = $service->spreadsheets_values->get($sheet_id, $range);
    $values = $response->getValues();
    $data = [];
    
    // Use provided column mapping or default mapping
    if (!$column_mapping) {
        // Same column order as RiccaSposaSite sync-prices extract_dress_data_from_row_corrected (CAD after third Accessories names column).
        $column_mapping = [
            'name' => 0,
            'model' => 1,
            'photo' => 2,
            'price_usd' => 3,
            'accessories_price_usd' => 4,
            'accessories_usd' => 5,
            'price_eur' => 6,
            'accessories_price_euro' => 7,
            'accessories_eur' => 8,
            'price_gbp' => 9,
            'accessories_price_gbp' => 10,
            'accessories_gbp' => 11,
            'price_cad' => 12,
            'accessories_price_cad' => 13,
            'accessories_cad' => 14,
            'description' => 15,
            'fabric' => 16,
            'color' => 17,
            'silhouette' => 18,
        ];
    }

    foreach ($values as $index => $row) {
        // Skip rows before the start row
        if ($index < $start_row - 1 || empty($row)) {
            continue;
        }

        $row_data = [];
        foreach ($column_mapping as $field => $column_index) {
            $row_data[$field] = isset($row[$column_index]) ? trim((string) $row[$column_index]) : '';
        }

        foreach (['accessories_usd', 'accessories_eur', 'accessories_gbp', 'accessories_cad'] as $accNamesKey) {
            if (!empty($row_data[$accNamesKey])) {
                $row_data[$accNamesKey] = normalize_slash_list($row_data[$accNamesKey]);
            }
        }
        foreach (['accessories_price_usd', 'accessories_price_euro', 'accessories_price_gbp', 'accessories_price_cad'] as $accPriceKey) {
            if (!empty($row_data[$accPriceKey])) {
                $row_data[$accPriceKey] = clean_price_list_field($row_data[$accPriceKey]);
            }
        }
        if (!empty($row_data['accessories']) && empty($row_data['accessories_usd'])) {
            $row_data['accessories_usd'] = normalize_slash_list($row_data['accessories']);
        }

        $model = $row_data['model'];
        $original_model = $model;

        // NEVER use row index (1,2,3...) as SKU. If model is empty or is just digits, use name as model/SKU when name looks like a model (e.g. YL 27-001)
        if (empty($model) || preg_match('/^\d{1,2}$/', $model)) {
            $name = $row_data['name'];
            if (!empty($name) && (strpos($name, '-') !== false || strpos($name, ' ') !== false) && strlen($name) <= 30) {
                $row_data['model'] = $name;
                if ($original_model !== '' && $original_model !== $name) {
                    $row_data['_original_model'] = $original_model;
                }
                $model = $name;
            }
        }
        // If model is still empty, use name as model so we never fall back to $index
        if (empty($model) && !empty($row_data['name'])) {
            $row_data['model'] = $row_data['name'];
            $model = $row_data['name'];
            // So we can find posts that currently have SKU = row index (8, 9, ...)
            $row_data['_original_model'] = (string) $index;
        }

        $key = !empty($model) ? $model : ('row-' . $index);
        $data[$key] = $row_data;
    }

    return $data;
}

function get_spreadsheet_sheets($sheet_id) {
    $client = setup_google_client();
    $service = new Google_Service_Sheets($client);
    
    try {
        $spreadsheet = $service->spreadsheets->get($sheet_id);
        $sheets = $spreadsheet->getSheets();
        
        $sheet_names = [];
        foreach ($sheets as $sheet) {
            $sheet_names[] = $sheet->getProperties()->getTitle();
        }
        
        return $sheet_names;
    } catch (Exception $e) {
        WP_CLI::warning("Could not get sheet names: " . $e->getMessage());
        return ['Sheet1']; // Fallback
    }
}

/**
 * Same as Ricca Sposa: clean price from sheet - "1 950,00" (EU) -> 1950, handles NBSP and comma/dot
 */
function clean_price_field($value) {
    if (!isset($value)) return null;
    $s = trim((string)$value);
    if ($s === '') return null;
    $s = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $s);
    $s = preg_replace('/[^0-9,.\-]/u', '', $s);
    $lastComma = strrpos($s, ',');
    $lastDot = strrpos($s, '.');
    if ($lastComma !== false && $lastDot !== false) {
        $lastSep = max($lastComma, $lastDot);
        $intPart = preg_replace('/[.,]/', '', substr($s, 0, $lastSep));
        $decPart = substr($s, $lastSep + 1);
        $s = $intPart . '.' . preg_replace('/[^0-9]/', '', $decPart);
    } elseif ($lastComma !== false) {
        $after = strlen($s) - $lastComma - 1;
        if ($after >= 1 && $after <= 2) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    } elseif ($lastDot !== false) {
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }
    }
    if (!is_numeric($s)) return null;
    return (int)round((float)$s, 0);
}

/**
 * Normalize "a / b / c" accessory or taxonomy lists (same as RiccaSposaSite sync-prices.php).
 */
function normalize_slash_list($value) {
    if (!isset($value)) {
        return '';
    }
    $parts = array_values(array_filter(array_map('trim', preg_split('#\s*/\s*#u', (string) $value)), 'strlen'));
    return implode(' / ', $parts);
}

/**
 * Accessory price cells: split on " / ", clean each part with clean_price_field(), rejoin (RiccaSposaSite clean_price_list_field).
 */
function clean_price_list_field($value) {
    if (!isset($value)) {
        return '';
    }
    $raw = trim((string) $value);
    if ($raw === '') {
        return '';
    }
    $parts = preg_split('#\s*/\s*#u', $raw);
    $nums = [];
    foreach ($parts as $p) {
        $n = clean_price_field(trim($p));
        if ($n !== null) {
            $nums[] = (string) $n;
        }
    }
    return implode(' / ', $nums);
}

/**
 * Match RiccaSposaSite: per-currency accessory name columns + parallel price lists; "/" separates items.
 * See sync-prices.php parse_accessories_enhanced_format (currency fill step; no auto FX backfill).
 */
function parse_accessories_enhanced_format($dress_data) {
    $currencies = ['usd', 'euro', 'gbp', 'cad'];
    $master_accessories = [];
    $master_currency = null;

    foreach ($currencies as $currency) {
        $names_key = 'accessories_' . $currency;
        $prices_key = 'accessories_price_' . $currency;

        if (empty($dress_data[$names_key]) || empty($dress_data[$prices_key])) {
            continue;
        }

        $names = array_values(array_filter(array_map('trim', preg_split('#\s*/\s*#u', (string) $dress_data[$names_key])), 'strlen'));
        $prices_raw = $dress_data[$prices_key];

        if (is_numeric($prices_raw)) {
            $prices = [(string) $prices_raw];
        } else {
            $prices = array_map('trim', preg_split('#\s*/\s*#u', (string) $prices_raw));
        }

        $clean_prices = [];
        foreach ($prices as $price) {
            $clean_prices[] = $price === '' ? null : clean_price_field($price);
        }

        if (count($names) === count($clean_prices) && !empty($names)) {
            $master_currency = $currency;
            for ($i = 0; $i < count($names); $i++) {
                if (empty($names[$i])) {
                    continue;
                }
                $master_accessories[] = [
                    'accessories_name' => $names[$i],
                    'prices' => [
                        'usd' => null,
                        'eur' => null,
                        'gbp' => null,
                        'cad' => null,
                    ],
                ];
                $price_key = $currency === 'euro' ? 'eur' : $currency;
                if (isset($clean_prices[$i]) && $clean_prices[$i] !== null) {
                    $master_accessories[count($master_accessories) - 1]['prices'][$price_key] = (int) $clean_prices[$i];
                }
            }
            break;
        }
    }

    if (empty($master_accessories)) {
        return [];
    }

    foreach ($currencies as $currency) {
        if ($currency === $master_currency) {
            continue;
        }
        $prices_key = 'accessories_price_' . $currency;
        if (empty($dress_data[$prices_key])) {
            continue;
        }
        $prices_raw = $dress_data[$prices_key];
        if (is_numeric($prices_raw)) {
            $prices = [(string) $prices_raw];
        } else {
            $prices = array_map('trim', preg_split('#\s*/\s*#u', (string) $prices_raw));
        }
        $clean_prices = [];
        foreach ($prices as $price) {
            $clean_prices[] = $price === '' ? null : clean_price_field($price);
        }
        $price_key = $currency === 'euro' ? 'eur' : $currency;
        for ($i = 0; $i < count($master_accessories) && $i < count($clean_prices); $i++) {
            if ($clean_prices[$i] !== null) {
                $master_accessories[$i]['prices'][$price_key] = (int) $clean_prices[$i];
            }
        }
    }

    return $master_accessories;
}

function update_dress_taxonomies_and_fields($post_id, $dress_data) {
    if (!empty($dress_data['model'])) {
        update_field('sku', $dress_data['model'], $post_id);
    }
    // Update taxonomies
    if (!empty($dress_data['silhouette'])) {
        $silhouette_ids = get_taxonomy_term_ids($dress_data['silhouette'], 'silhouette');
        wp_set_object_terms($post_id, $silhouette_ids, 'silhouette');
    }

    if (!empty($dress_data['color'])) {
        $dress_color_ids = get_taxonomy_term_ids($dress_data['color'], 'dress_colour');
        wp_set_object_terms($post_id, $dress_color_ids, 'dress_colour');
    }

    if (!empty($dress_data['fabric'])) {
        $dress_fabric_ids = get_taxonomy_term_ids($dress_data['fabric'], 'dress_fabric');
        wp_set_object_terms($post_id, $dress_fabric_ids, 'dress_fabric');
    }
    // Update post content (description)
    if (!empty($dress_data['description'])) {
        wp_update_post(array(
            'ID' => $post_id,
            'post_content' => $dress_data['description']
        ));
    }

    // Accessories: RiccaSposaSite layout — per-currency name columns + parallel price lists (slash-separated).
    $dd = $dress_data;
    if (!empty($dd['accessories']) && empty($dd['accessories_usd'])) {
        $shared = normalize_slash_list($dd['accessories']);
        foreach (['accessories_usd', 'accessories_eur', 'accessories_gbp', 'accessories_cad'] as $k) {
            if (empty($dd[$k])) {
                $dd[$k] = $shared;
            }
        }
    }
    $accessoriesData = parse_accessories_enhanced_format($dd);

    $accessories_label = normalize_slash_list($dd['accessories_usd'] ?? $dd['accessories'] ?? '');
    if ($accessories_label === '' && !empty($accessoriesData)) {
        $accessories_label = implode(' / ', array_column($accessoriesData, 'accessories_name'));
    }

    $price_usd = clean_price_field($dress_data['price_usd'] ?? '') ?? 0;
    $price_eur = clean_price_field($dress_data['price_eur'] ?? '') ?? 0;
    $price_gbp = clean_price_field($dress_data['price_gbp'] ?? '') ?? 0;
    $price_cad = clean_price_field($dress_data['price_cad'] ?? '') ?? 0;
    $acc_usd = clean_price_list_field($dress_data['accessories_price_usd'] ?? '');
    $acc_eur = clean_price_list_field($dress_data['accessories_price_euro'] ?? '');
    $acc_gbp = clean_price_list_field($dress_data['accessories_price_gbp'] ?? '');
    $acc_cad = clean_price_list_field($dress_data['accessories_price_cad'] ?? '');

    $json_data = [
        'modelName' => $dress_data['name'],
        'model' => $dress_data['model'],
        'color' => $dress_data['color'],
        'price' => [
            'usd' => $price_usd,
            'eur' => $price_eur,
            'gbp' => $price_gbp,
            'cad' => $price_cad,
        ],
        'accessories' => $accessoriesData,
    ];

    update_field('accessories_data', json_encode($accessoriesData), $post_id);
    update_field('price_usd', $price_usd, $post_id);
    update_field('price_euro', $price_eur, $post_id);
    update_field('price_gbp', $price_gbp, $post_id);
    update_field('price_cad', $price_cad, $post_id);
    update_field('accessories', $accessories_label, $post_id);
    update_field('accessories_price_usd', $acc_usd, $post_id);
    update_field('accessories_price_euro', $acc_eur, $post_id);
    update_field('accessories_price_gbp', $acc_gbp, $post_id);
    update_field('accessories_price_cad', $acc_cad, $post_id);
    update_field('price_json_data', json_encode($json_data), $post_id);
}
function process_dress_sheet($sheet_id, $term_id = null) {
    $dress_data = parse_dress_sheet_data($sheet_id);

    foreach ($dress_data as $model => $data) {
        // Find post by model number (assuming it's stored in SKU field)
        $args = array(
            'post_type' => 'dresses',
            'meta_query' => array(
                array(
                    'key' => 'sku',
                    'value' => $model,
                    'compare' => '='
                )
            ),
            'posts_per_page' => 1
        );

        $query = new WP_Query($args);

        if ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            // Update taxonomies and fields
            update_dress_taxonomies_and_fields($post_id, $data);

            // Set collection term if provided
            if ($term_id) {
                wp_set_object_terms($post_id, array($term_id), 'dress_collections', true);
            }
        }

        wp_reset_postdata();
    }
}
function get_taxonomy_term_ids($taxonomy_values, $taxonomy)
{
    $term_ids = [];
    $values = array_map('trim', explode('/', $taxonomy_values));

    foreach ($values as $value) {
        if (empty($value)) {
            continue;
        }
        // Capitalize the first letter of each word
        $value = ucwords(strtolower($value));

        // Search for the term
        $term = get_term_by('name', $value, $taxonomy);
        if ($term && !is_wp_error($term)) {
            $term_ids[] = $term->term_id;
        } else {
            // If the term doesn't exist, create it
            $new_term = wp_insert_term($value, $taxonomy);
            if (!is_wp_error($new_term)) {
                $term_ids[] = $new_term['term_id'];
            }
        }
    }

    return $term_ids;
}

function sanitize_file_name_cyr($file_name)
{
    // Replace non-ASCII characters with their closest ASCII equivalents
    $file_name = iconv('UTF-8', 'ASCII//TRANSLIT', $file_name);
    // Remove any remaining non-alphanumeric characters
    $file_name = preg_replace('/[^A-Za-z0-9\-\._]/', '', $file_name);
    return $file_name;
}


if (!function_exists('extract_drive_folder_id_from_url')) {
    function extract_drive_folder_id_from_url($url) {
        if (strpos($url, 'http') === 0 || strpos($url, 'drive') !== false) {
            if (preg_match('/folders\/([a-zA-Z0-9_-]+)/', $url, $m)) return $m[1];
            if (preg_match('/id=([a-zA-Z0-9_-]+)/', $url, $m)) return $m[1];
            return null;
        }
        return $url; // raw folder ID
    }
}

function drive_google_import_dresses($args, $assoc_args)
{
    $directory_id = $args[0] ?? null;
    $term_id = $args[1] ?? null;
    $dressSheetId = $args[2] ?? null;
    $start_row = isset($assoc_args['start-row']) ? intval($assoc_args['start-row']) : 2;
    $skip_update_existing = isset($assoc_args['skip-update-existing']);
    $photos_only = isset($assoc_args['photos-only']);
    $resize_threshold_mb = isset($assoc_args['resize-threshold-mb']) ? floatval($assoc_args['resize-threshold-mb']) : 7;
    $max_width = isset($assoc_args['max-width']) ? intval($assoc_args['max-width']) : 4000;
    // Optional: load from a different link than the one passed as first argument
    $drive_link_override = isset($assoc_args['drive-link']) ? trim($assoc_args['drive-link']) : null;
    // Optional: collection ID (dress_collections term) to read photos_drive_link ACF field from.
    // When provided together with a single positional SHEET ID argument, the Drive folder is taken from the collection field.
    $collection_id_option = isset($assoc_args['collection']) ? $assoc_args['collection'] : null;
    // Optional: overwrite existing dress images (default false)
    $overwrite_existing = isset($assoc_args['overwrite-existing']) ?
        filter_var($assoc_args['overwrite-existing'], FILTER_VALIDATE_BOOLEAN) : false;

    // If --collection is used and no explicit collection term argument is provided,
    // treat the option as the collection term and, when there is only one positional
    // argument, interpret it as the sheet ID instead of a Drive directory ID.
    if (!empty($collection_id_option) && empty($term_id)) {
        $term_id = $collection_id_option;

        // If a single positional argument was passed, treat it as sheet ID
        // and expect the Drive folder to come from the collection ACF field.
        if (!empty($directory_id) && empty($dressSheetId)) {
            $dressSheetId = $directory_id;
            $directory_id = null;
        }
    }

    if (!empty($drive_link_override)) {
        $directory_id = extract_drive_folder_id_from_url($drive_link_override);
        if (!$directory_id) {
            WP_CLI::error("Could not extract folder ID from --drive-link. Use a Google Drive folder URL or raw folder ID.");
            return;
        }
        WP_CLI::log("Using override drive link (folder ID: {$directory_id})");
    }

    // If no directory ID was provided but we have a collection term, try to get the
    // Google Drive folder link from the collection ACF field photos_drive_link.
    if (empty($directory_id) && !empty($term_id) && empty($drive_link_override)) {
        $collection_term = null;
        if (is_numeric($term_id)) {
            $collection_term = get_term_by('id', intval($term_id), 'dress_collections');
        } else {
            $collection_term = get_term_by('slug', $term_id, 'dress_collections');
            if (!$collection_term) {
                $collection_term = get_term_by('name', $term_id, 'dress_collections');
            }
        }

        if ($collection_term && !is_wp_error($collection_term)) {
            // Always normalize $term_id to the numeric term ID so taxonomy assignment works
            $term_id = $collection_term->term_id;

            $drive_link_from_acf = get_field('photos_drive_link', $collection_term);
            if (!empty($drive_link_from_acf)) {
                $directory_id = extract_drive_folder_id_from_url($drive_link_from_acf);
                if (!$directory_id) {
                    WP_CLI::error("Could not extract folder ID from photos_drive_link field for collection '{$collection_term->name}'.");
                    return;
                }
                WP_CLI::log("Using photos_drive_link from collection '{$collection_term->name}' (folder ID: {$directory_id})");
            } else {
                WP_CLI::warning("Collection '{$collection_term->name}' has no photos_drive_link ACF field set.");
            }
        }
    }

    if (empty($directory_id)) {
        WP_CLI::error("Please provide the Google Drive directory ID as the first argument, use --drive-link=<url_or_id>, or configure the photos_drive_link ACF field on the collection (and pass it via --collection=<id|slug>).");
        return;
    }
    $column_mapping = [
        'dress_colour' => 9,
        'silhouette' => 10,
        'dress_fabric' => 8,
        'description' => 7,
        'name' => 2,
        'model' => 1
    ];
    $model_map = [];
    if (!empty($dressSheetId)) {
        $model_map = parse_dress_sheet_data($dressSheetId, $column_mapping, $start_row);
    }
    $client = setup_google_client();
    $driveService = new Google_Service_Drive($client);

    $parameters = array('q' => "'$directory_id' in parents and mimeType='application/vnd.google-apps.folder'");
    $folders = $driveService->files->listFiles($parameters);

    foreach ($folders->getFiles() as $folder) {
        $model_name = trim($folder->getName());
        if (in_array($model_name, ["Video Cam", "Video Phone"])) {
            continue;
        }

        if ($model_name == "Image") {
            continue;
        }

        if (!isset($model_map[$model_name])) {
            $model_map[$model_name] = [];
        }
        $model_data = $model_map[$model_name];

        $post_title = $model_data['name'] ?? $model_name;
        $post_content = $model_data['description'] ?? "";
        $sku = $model_name;
        $dress_fabric = $model_data['dress_fabric'] ?? '';
        $dress_color = $model_data['dress_colour'] ?? '';
        $silhouette = $model_data['silhouette'] ?? '';

        $silhouette_ids = get_taxonomy_term_ids($silhouette, 'silhouette');
        $dress_color_ids = get_taxonomy_term_ids($dress_color, 'dress_colour');
        $dress_fabric_ids = get_taxonomy_term_ids($dress_fabric, 'dress_fabric');

        // Match Ricca's CLI output style
        WP_CLI::log("Processing folder: {$model_name} -> SKU: '{$sku}', Title: '{$post_title}'");

        $existing_post = get_page_by_title($post_title, OBJECT, 'dresses');
        if (!$existing_post) {
            if ($photos_only) {
                WP_CLI::warning("Post '{$post_title}' not found and photos-only flag set. Skipping creation.");
                continue;
            }
            $post_id = wp_insert_post(array(
                'post_title' => $post_title,
                'post_content' => $post_content,
                'post_status' => 'publish',
                'post_type' => 'dresses'
            ));

            if (is_wp_error($post_id)) {
                WP_CLI::warning("Failed to create dress: {$post_title} ({$post_title})");
                continue;
            }

            WP_CLI::success("Created dress: {$post_title} (ID: {$post_id}, SKU: {$sku})");
        } else {
            $post_id = $existing_post->ID;
            WP_CLI::log("Dress '{$post_title}' already exists (ID: {$post_id})");

            if ($skip_update_existing && !$overwrite_existing) {
                WP_CLI::log("Skipping existing dress '{$post_title}' (ID: {$post_id}) due to --skip-update-existing and not overwriting.");
                continue;
            }
            // When overwrite_existing: clear existing images before re-importing
            if ($overwrite_existing) {
                $existing_images = get_field('dress_images', $post_id);
                if (!empty($existing_images) && is_array($existing_images)) {
                    delete_post_thumbnail($post_id);
                    update_field('dress_images', array(), $post_id);
                }
            }
        }

        // Set dress collections term
        if (!empty($term_id)) {
            wp_set_object_terms($post_id, intval($term_id), 'dress_collections');
        }

        if (!$photos_only) {
            wp_set_object_terms($post_id, $silhouette_ids, 'silhouette');
            wp_set_object_terms($post_id, $dress_color_ids, 'dress_colour');
            wp_set_object_terms($post_id, $dress_fabric_ids, 'dress_fabric');
            update_post_meta($post_id, 'sku', $sku);
        }

        $photos = $driveService->files->listFiles(array('q' => "'" . $folder->getId() . "' in parents"));

        include_once dirname(__DIR__) . "/inc/vendor/autoload.php";

        $photo_files = $photos->getFiles();
        $image_count = count($photo_files);

        if ($image_count === 0) {
            WP_CLI::log("  No images found in folder '{$model_name}'");
            continue;
        }

        WP_CLI::log("  Found {$image_count} images in folder '{$model_name}'");

        $dress_images = [];
        $imported_count = 0;

        foreach ($photo_files as $index => $photo) {
            $photo_id = $photo->getId();
            $photo_name = sanitize_file_name_cyr($photo->getName());
            $photo_name = preg_replace('/[^\x20-\x7E]/', '', $photo_name);
            $photo_name = str_replace(' ', '', $photo_name);
            $file_path = '/tmp/' . $photo_name;

            $content = $driveService->files->get($photo_id, array('alt' => 'media'))->getBody()->getContents();
            file_put_contents($file_path, $content);

            // Convert HEIC to JPG before importing
            if (preg_match('/\.heic$/i', $photo_name)) {
                try {
                    $jpg_name = preg_replace('/\.heic$/i', '.jpg', $photo_name);
                    $jpg_path = '/tmp/' . $jpg_name;
                    $imagick = new \Imagick($file_path);
                    $imagick->setImageFormat('jpeg');
                    $imagick->setImageCompressionQuality(90);
                    $imagick->writeImage($jpg_path);
                    $imagick->destroy();
                    unlink($file_path);
                    $file_path = $jpg_path;
                    $photo_name = $jpg_name;
                    WP_CLI::log("Converted HEIC to JPG: {$jpg_name}");
                } catch (\Exception $e) {
                    WP_CLI::warning("Failed to convert HEIC image $photo_name: " . $e->getMessage());
                }
            }

            $file_size = filesize($file_path) / (1024 * 1024); // Size in MB

            if ($file_size > $resize_threshold_mb) {
                try {
                    Spatie\Image\Image::load($file_path)
                        ->width($max_width)
                        ->optimize()
                        ->save();
                } catch (\Exception $e) {
                    WP_CLI::warning("Failed to resize image $photo_name: " . $e->getMessage());
                }
            }

            $attachment_id = media_handle_sideload(array('tmp_name' => $file_path, 'name' => $photo_name), $post_id);
            if (is_wp_error($attachment_id)) {
                WP_CLI::warning("Failed to attach photo $photo_name to post $post_title: " . $attachment_id->get_error_message());
            } else {
                $dress_images[] = $attachment_id;
                $imported_count++;

                if ($index == 0) {
                    set_post_thumbnail($post_id, $attachment_id);
                }

                WP_CLI::log("Successfully attached image {$photo_name} to post {$post_title} with attachment ID: {$attachment_id}");
            }

            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        if (!empty($dress_images)) {
            update_field('dress_images', $dress_images, $post_id);
            WP_CLI::success("  Imported {$imported_count}/{$image_count} images for dress: {$post_title}");
        }
    }
}

/**
 * Rebuild dress `order` post meta after price list changes (sort within each collection).
 */
function ricca_cli_refresh_dress_order_after_price_sync() {
    if (!function_exists('update_dresses_order')) {
        WP_CLI::warning('update_dresses_order() is not available; skipping dress order refresh.');
        return;
    }
    WP_CLI::log('Refreshing dress order meta (by title number within each collection)…');
    $n = update_dresses_order();
    WP_CLI::log("Updated order meta on {$n} dress post(s).");
}

function ricca_update_dresses_order_command($args, $assoc_args) {
    $by_sku = !empty($assoc_args['by-sku']);
    WP_CLI::log($by_sku ? 'Ordering dresses by SKU-derived number…' : 'Ordering dresses by post title number…');
    if ($by_sku) {
        if (!function_exists('update_dresses_order_sku')) {
            WP_CLI::error('update_dresses_order_sku() is not available.');
            return;
        }
        $n = update_dresses_order_sku();
    } else {
        if (!function_exists('update_dresses_order')) {
            WP_CLI::error('update_dresses_order() is not available.');
            return;
        }
        $n = update_dresses_order();
    }
    WP_CLI::success(sprintf('Updated order meta on %d dress post(s).', (int) $n));
}

function price_list_sync_command($args, $assoc_args)
{
    $has_options = !empty($assoc_args);
    if (!$has_options) {
        update_dresses_price_lists_data_from_collections_google_sheets();
        return;
    }

    require_once get_stylesheet_directory() . '/inc/vendor/autoload.php';

    $collection_filter = $assoc_args['collection'] ?? 'all';
    $start_row = isset($assoc_args['start-row']) ? intval($assoc_args['start-row']) : 2;
    $column_map_json = $assoc_args['column-map-json'] ?? '';
    $dry_run = isset($assoc_args['dry-run']);
    $batch_size = isset($assoc_args['batch-size']) ? intval($assoc_args['batch-size']) : 50;
    $force_update = isset($assoc_args['force-update']);

    // YL sheet layout matches RiccaSposaSite (repeated Accessories name column per currency block; CAD starts at 12).
    $default_mapping = [
        'name' => 0,
        'model' => 1,
        'photo' => 2,
        'price_usd' => 3,
        'accessories_price_usd' => 4,
        'accessories_usd' => 5,
        'price_eur' => 6,
        'accessories_price_euro' => 7,
        'accessories_eur' => 8,
        'price_gbp' => 9,
        'accessories_price_gbp' => 10,
        'accessories_gbp' => 11,
        'price_cad' => 12,
        'accessories_price_cad' => 13,
        'accessories_cad' => 14,
        'description' => 15,
        'fabric' => 16,
        'color' => 17,
        'silhouette' => 18,
    ];

    $column_mapping = $default_mapping;
    if (!empty($column_map_json)) {
        $parsed = json_decode($column_map_json, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
            $column_mapping = array_merge($column_mapping, $parsed);
        } else {
            WP_CLI::warning('Invalid JSON provided for --column-map-json. Falling back to default mapping.');
        }
    }

    $collections = [];
    if ($collection_filter === 'all') {
        $collections = get_terms(array(
            'taxonomy' => 'dress_collections',
            'hide_empty' => false,
        ));
    } else if (is_numeric($collection_filter)) {
        $term = get_term_by('id', intval($collection_filter), 'dress_collections');
        if ($term && !is_wp_error($term)) { $collections = [$term]; }
    } else {
        $term = get_term_by('slug', $collection_filter, 'dress_collections');
        if (!$term) { $term = get_term_by('name', $collection_filter, 'dress_collections'); }
        if ($term && !is_wp_error($term)) { $collections = [$term]; }
    }

    if (empty($collections)) {
        WP_CLI::error('No collections found for the specified filter.');
        return;
    }

    // Use the first collection as the primary one for creating missing dresses
    $primary_collection = !empty($collections) ? $collections[0] : null;

    $total_processed = 0;
    $total_created = 0;
    $total_updated = 0;
    $total_errors = 0;

    foreach ($collections as $collection) {
        WP_CLI::log("Processing collection: {$collection->name}");
        
        $price_list_link = get_field('price_list_link', $collection);
        if (empty($price_list_link)) {
            WP_CLI::warning("Collection '{$collection->name}' has no price list link. Skipping.");
            continue;
        }

        $spreadsheetId = extract_spreadsheet_id_from_url($price_list_link);
        try {
            // Get available sheets for debugging
            $available_sheets = get_spreadsheet_sheets($spreadsheetId);
            WP_CLI::log("Available sheets in spreadsheet: " . implode(', ', $available_sheets));
            
            $dress_data = parse_dress_sheet_data($spreadsheetId, $column_mapping, $start_row);
            if (empty($dress_data)) {
                WP_CLI::warning("No data found in spreadsheet for collection: {$collection->name}");
                continue;
            }

            $total_items = count($dress_data);
            WP_CLI::log("Found {$total_items} items in collection: {$collection->name}");

            // Process in batches — preserve string keys so $model stays the SKU, not an integer index
            $dress_data_keys = array_keys($dress_data);
            for ($i = 0; $i < $total_items; $i += $batch_size) {
                $batch_keys = array_slice($dress_data_keys, $i, $batch_size);
                $batch = array_intersect_key($dress_data, array_flip($batch_keys));
                $batch_num = floor($i / $batch_size) + 1;
                $total_batches = ceil($total_items / $batch_size);
                
                WP_CLI::log("Processing batch {$batch_num}/{$total_batches} ({$collection->name})");

                foreach ($batch as $model => $row_data) {
                    if (empty($model) || (is_string($model) && strpos($model, 'row-') === 0)) {
                        continue;
                    }
                    $original_model = isset($row_data['_original_model']) ? $row_data['_original_model'] : null;
                    unset($row_data['_original_model']);

                $args_query = array(
                    'post_type' => 'dresses',
                    'post_status' => 'any',
                    'posts_per_page' => -1,
                    'meta_query' => array(
                        array(
                            'key' => 'sku',
                            'value' => $model,
                            'compare' => '='
                        )
                    ),
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'dress_collections',
                            'field' => 'id',
                            'terms' => $collection->term_id,
                        ),
                    ),
                    'fields' => 'ids',
                );

                $query = new WP_Query($args_query);
                // If not found and we had corrected model from row index (1, 8), try find by original wrong SKU and fix it
                if (!$query->have_posts() && $original_model !== null) {
                    $args_query['meta_query'][0]['value'] = $original_model;
                    $query = new WP_Query($args_query);
                    if ($query->have_posts()) {
                        foreach ($query->posts as $post_id) {
                            update_field('sku', $model, $post_id);
                        }
                    }
                }

                // Get title with fallback to model if name is empty
                $dress_title = !empty($row_data['name']) ? trim($row_data['name']) : $model;
                
                if ($query->have_posts()) {
                    if ($dry_run) {
                        WP_CLI::log("DRY RUN: Would update existing dress with SKU: {$model}, Title: {$dress_title}");
                        $total_updated++;
                    } else {
                        foreach ($query->posts as $post_id) {
                            try {
                                // Update post title if it's different
                                $current_post = get_post($post_id);
                                if ($current_post && $current_post->post_title !== $dress_title) {
                                    wp_update_post(array(
                                        'ID' => $post_id,
                                        'post_title' => $dress_title
                                    ));
                                }
                                
                                update_dress_taxonomies_and_fields($post_id, $row_data);
                                $total_updated++;
                            } catch (Exception $e) {
                                WP_CLI::warning("Error updating dress {$model}: " . $e->getMessage());
                                $total_errors++;
                            }
                        }
                    }
                } else {
                    if ($dry_run) {
                        WP_CLI::log("DRY RUN: Would create new dress with SKU: {$model}, Title: {$dress_title}");
                        $total_created++;
                    } else {
                        $post_id = wp_insert_post(array(
                            'post_title' => $dress_title,
                            'post_content' => !empty($row_data['description']) ? $row_data['description'] : '',
                            'post_type' => 'dresses',
                            'post_status' => 'publish',
                        ));

                        if (!is_wp_error($post_id)) {
                            wp_set_object_terms($post_id, array($collection->term_id), 'dress_collections');
                            update_field('sku', $model, $post_id);
                            update_dress_taxonomies_and_fields($post_id, $row_data);
                            WP_CLI::log("Created dress: {$dress_title} (SKU: {$model}, ID: {$post_id})");
                            $total_created++;
                        } else {
                            WP_CLI::warning("Error creating dress {$model}: " . $post_id->get_error_message());
                            $total_errors++;
                        }
                    }
                }
                    $total_processed++;
                }
            }

            if ($dry_run) {
                WP_CLI::success("DRY RUN completed for collection: {$collection->name}");
            } else {
            WP_CLI::success("Updated collection: {$collection->name}");
            }
        } catch (Exception $e) {
            WP_CLI::error("Error processing collection {$collection->name}: " . $e->getMessage());
            $total_errors++;
        }
    }

    // Summary
    WP_CLI::log("=== SYNC SUMMARY ===");
    WP_CLI::log("Total processed: {$total_processed}");
    WP_CLI::log("Total created: {$total_created}");
    WP_CLI::log("Total updated: {$total_updated}");
    WP_CLI::log("Total errors: {$total_errors}");
    
    if ($dry_run) {
        WP_CLI::success("Dry run completed successfully. Use --force-update to perform actual sync.");
    } else {
        WP_CLI::success("Price list sync completed successfully.");
        ricca_cli_refresh_dress_order_after_price_sync();
    }
}

function photos_sync_command($args, $assoc_args)
{
    $directory_id = $args[0] ?? null;
    $collection_id = $args[1] ?? null;
    $dry_run = isset($assoc_args['dry-run']);
    $photos_only = isset($assoc_args['photos-only']);
    $skip_update_existing = isset($assoc_args['skip-update-existing']);
    $resize_threshold_mb = isset($assoc_args['resize-threshold-mb']) ? floatval($assoc_args['resize-threshold-mb']) : 7;
    $max_width = isset($assoc_args['max-width']) ? intval($assoc_args['max-width']) : 4000;
    $batch_size = isset($assoc_args['batch-size']) ? intval($assoc_args['batch-size']) : 10;
    // Optional: load from a different link than the one passed as first argument
    $drive_link_override = isset($assoc_args['drive-link']) ? trim($assoc_args['drive-link']) : null;
    // Optional: collection ID (dress_collections term) to read photos_drive_link ACF field from.
    if (isset($assoc_args['collection']) && empty($collection_id)) {
        $collection_id = $assoc_args['collection'];
    }
    // Optional: create missing dresses when a folder has no matching post (default true)
    $create_missing = isset($assoc_args['create-missing']) ?
        filter_var($assoc_args['create-missing'], FILTER_VALIDATE_BOOLEAN) : true;
    // Optional: overwrite existing images (default false)
    $overwrite_existing = isset($assoc_args['overwrite-existing']) ?
        filter_var($assoc_args['overwrite-existing'], FILTER_VALIDATE_BOOLEAN) : false;
    // Optional: delete all existing attached images before reimporting
    $purge_existing = isset($assoc_args['purge-existing']) ?
        filter_var($assoc_args['purge-existing'], FILTER_VALIDATE_BOOLEAN) : false;

    if (!empty($drive_link_override)) {
        $directory_id = extract_drive_folder_id_from_url($drive_link_override);
        if (!$directory_id) {
            WP_CLI::error("Could not extract folder ID from --drive-link. Use a Google Drive folder URL or raw folder ID.");
            return;
        }
        WP_CLI::log("Using override drive link (folder ID: {$directory_id})");
    }

    // If no directory ID was provided but we have a collection identifier and no explicit override,
    // try to resolve the Google Drive folder from the collection ACF field photos_drive_link.
    if (empty($directory_id) && !empty($collection_id) && empty($drive_link_override)) {
        $collection_term = null;
        if (is_numeric($collection_id)) {
            $collection_term = get_term_by('id', intval($collection_id), 'dress_collections');
        } else {
            $collection_term = get_term_by('slug', $collection_id, 'dress_collections');
            if (!$collection_term) {
                $collection_term = get_term_by('name', $collection_id, 'dress_collections');
            }
        }

        if ($collection_term && !is_wp_error($collection_term)) {
            // Try ACF first, fall back to raw term meta (ACF can behave differently in CLI context)
            $drive_link_from_acf = get_field('photos_drive_link', $collection_term);
            if (empty($drive_link_from_acf)) {
                $drive_link_from_acf = get_term_meta($collection_term->term_id, 'photos_drive_link', true);
            }
            if (!empty($drive_link_from_acf)) {
                $directory_id = extract_drive_folder_id_from_url($drive_link_from_acf);
                if (!$directory_id) {
                    WP_CLI::error("Could not extract folder ID from photos_drive_link field for collection '{$collection_term->name}'.");
                    return;
                }
                WP_CLI::log("Using photos_drive_link from collection '{$collection_term->name}' (folder ID: {$directory_id})");
            } else {
                WP_CLI::warning("Collection '{$collection_term->name}' has no photos_drive_link ACF field set.");
            }
        }
    }

    if (empty($directory_id)) {
        WP_CLI::error("Please provide the Google Drive directory ID as the first argument, use --drive-link=<url_or_id>, or configure the photos_drive_link ACF field on the collection (and pass it via --collection=<id|slug>).");
        return;
    }

    WP_CLI::log("Starting photos sync process...");
    WP_CLI::log("Directory ID: {$directory_id}");
    WP_CLI::log("Collection ID: " . ($collection_id ?: 'All collections'));
    WP_CLI::log("Create missing: " . ($create_missing ? 'Yes' : 'No'));
    WP_CLI::log("Overwrite existing: " . ($overwrite_existing ? 'Yes' : 'No'));
    WP_CLI::log("Purge existing: " . ($purge_existing ? 'Yes (will DELETE media files)' : 'No'));
    WP_CLI::log("Dry run: " . ($dry_run ? 'Yes' : 'No'));

    $client = setup_google_client();
    $driveService = new Google_Service_Drive($client);

    // Verify directory exists
    try {
        $parent_folder = $driveService->files->get($directory_id, ['fields' => 'id, name, mimeType']);
        if ($parent_folder->getMimeType() !== 'application/vnd.google-apps.folder') {
            WP_CLI::error("The provided ID '{$directory_id}' is not a folder.");
            return;
        }
        WP_CLI::log("Processing directory: " . $parent_folder->getName());
    } catch (Exception $e) {
        WP_CLI::error("Failed to retrieve the directory: " . $e->getMessage());
        return;
    }

    // Get collection filter
    $collections = [];
    if ($collection_id) {
        if (is_numeric($collection_id)) {
            $term = get_term_by('id', intval($collection_id), 'dress_collections');
        } else {
            $term = get_term_by('slug', $collection_id, 'dress_collections');
            if (!$term) { 
                $term = get_term_by('name', $collection_id, 'dress_collections'); 
            }
        }
        if ($term && !is_wp_error($term)) { 
            $collections = [$term]; 
        }
    } else {
        $collections = get_terms(array(
            'taxonomy' => 'dress_collections',
            'hide_empty' => false,
        ));
    }

    if (empty($collections)) {
        WP_CLI::error('No collections found for the specified filter.');
        return;
    }

    // Use the first collection as the primary one for creating missing dresses
    $primary_collection = !empty($collections) ? $collections[0] : null;
    $total_processed = 0;
    $total_photos_imported = 0;
    $total_errors = 0;
    $total_skipped = 0;

    // Query to list all folders within the parent directory
    $query = sprintf(
        "'%s' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
        $directory_id
    );

    $parameters = array(
        'q' => $query,
        'fields' => 'files(id, name)'
    );

    try {
        $folders = $driveService->files->listFiles($parameters);
    } catch (Exception $e) {
        WP_CLI::error("Error listing folders: " . $e->getMessage());
        return;
    }

    if (empty($folders->getFiles())) {
        WP_CLI::warning("No subfolders found in the directory.");
        return;
    }

    $folder_files = $folders->getFiles();
    $total_folders = count($folder_files);
    WP_CLI::log("Found {$total_folders} folders to process");

    // Process folders in batches
    for ($i = 0; $i < $total_folders; $i += $batch_size) {
        $batch = array_slice($folder_files, $i, $batch_size);
        $batch_num = floor($i / $batch_size) + 1;
        $total_batches = ceil($total_folders / $batch_size);
        
        WP_CLI::log("Processing batch {$batch_num}/{$total_batches}");

        foreach ($batch as $folder) {
            $folder_name = $folder->getName();
            $folder_id = $folder->getId();

            // Skip system folders
            if (in_array($folder_name, ["Video Cam", "Video Phone", "Image"])) {
                WP_CLI::log("Skipping system folder: {$folder_name}");
                continue;
            }

            WP_CLI::log("Processing folder: {$folder_name}");

            // Find matching dress post
            $dress_post = null;
            foreach ($collections as $collection) {
                // Try to find by folder name as SKU
                $args = array(
                    'post_type' => 'dresses',
                    'meta_query' => array(
                        array(
                            'key' => 'sku',
                            'value' => $folder_name,
                            'compare' => '='
                        )
                    ),
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'dress_collections',
                            'field' => 'id',
                            'terms' => $collection->term_id,
                        ),
                    ),
                    'posts_per_page' => 1,
                );

                $query = new WP_Query($args);
                if ($query->have_posts()) {
                    $dress_post = $query->posts[0];
                    break;
                }
            }

            // If not found and create-missing is enabled, create a new dress post for this folder
            if (!$dress_post && $create_missing && $primary_collection && !$dry_run) {
                WP_CLI::log("No dress post found for folder: {$folder_name}. Creating new dress...");
                $new_post_id = wp_insert_post(array(
                    'post_title' => $folder_name,
                    'post_content' => '',
                    'post_type' => 'dresses',
                    'post_status' => 'publish',
                ));

                if (!is_wp_error($new_post_id)) {
                    // Attach to the primary collection and set SKU
                    wp_set_object_terms($new_post_id, array($primary_collection->term_id), 'dress_collections');
                    update_field('sku', $folder_name, $new_post_id);
                    $dress_post = get_post($new_post_id);
                    WP_CLI::success("Created dress '{$folder_name}' (ID: {$new_post_id}) for folder {$folder_name}");
                } else {
                    WP_CLI::warning("Failed to create dress for folder {$folder_name}: " . $new_post_id->get_error_message());
                }
            }

            if (!$dress_post) {
                WP_CLI::warning("No dress post found for folder: {$folder_name}");
                $total_skipped++;
                continue;
            }

            if ($skip_update_existing && !$overwrite_existing && !$purge_existing && get_field('dress_images', $dress_post->ID)) {
                WP_CLI::log("Skipping {$folder_name} - already has images");
                $total_skipped++;
                continue;
            }
            if ($purge_existing) {
                // Delete all existing attached images from the media library
                $existing_images = get_field('dress_images', $dress_post->ID);
                if (!empty($existing_images)) {
                    foreach ($existing_images as $img_id) {
                        wp_delete_attachment($img_id, true);
                    }
                    WP_CLI::log("Purged " . count($existing_images) . " existing images for {$folder_name}");
                }
                delete_post_thumbnail($dress_post->ID);
                update_field('dress_images', array(), $dress_post->ID);
            } elseif ($overwrite_existing && get_field('dress_images', $dress_post->ID)) {
                delete_post_thumbnail($dress_post->ID);
                update_field('dress_images', array(), $dress_post->ID);
            }

            // List photos in the folder
            $photo_query = sprintf(
                "'%s' in parents and mimeType contains 'image/' and trashed = false",
                $folder_id
            );

            $photo_params = array(
                'q' => $photo_query,
                'fields' => 'files(id, name, size)'
            );

            try {
                $photos = $driveService->files->listFiles($photo_params);
                $photo_files = $photos->getFiles();
            } catch (Exception $e) {
                WP_CLI::warning("Error listing photos in folder '{$folder_name}': " . $e->getMessage());
                $total_errors++;
                continue;
            }

            if (empty($photo_files)) {
                WP_CLI::warning("No photos found in folder '{$folder_name}'.");
                $total_skipped++;
                continue;
            }

            WP_CLI::log("Found " . count($photo_files) . " photos in {$folder_name}");

            if ($dry_run) {
                WP_CLI::log("DRY RUN: Would import " . count($photo_files) . " photos for dress: " . $dress_post->post_title);
                $total_photos_imported += count($photo_files);
                $total_processed++;
                continue;
            }

            // Process photos
            $dress_images = [];
            include_once dirname(__DIR__) . "/inc/vendor/autoload.php";

            foreach ($photo_files as $index => $photo) {
                try {
                    $photo_id = $photo->getId();
                    $photo_name = sanitize_file_name_cyr($photo->getName());
                    $photo_name = preg_replace('/[^\x20-\x7E]/', '', $photo_name);
                    $photo_name = str_replace(' ', '', $photo_name);
                    $file_path = '/tmp/' . $photo_name;

                    // Download photo
                    $content = $driveService->files->get($photo_id, array('alt' => 'media'))->getBody()->getContents();
                    file_put_contents($file_path, $content);

                    // Convert HEIC to JPG before importing
                    if (preg_match('/\.heic$/i', $photo_name)) {
                        try {
                            $jpg_name = preg_replace('/\.heic$/i', '.jpg', $photo_name);
                            $jpg_path = '/tmp/' . $jpg_name;
                            $imagick = new \Imagick($file_path);
                            $imagick->setImageFormat('jpeg');
                            $imagick->setImageCompressionQuality(90);
                            $imagick->writeImage($jpg_path);
                            $imagick->destroy();
                            unlink($file_path);
                            $file_path = $jpg_path;
                            $photo_name = $jpg_name;
                            WP_CLI::log("Converted HEIC to JPG: {$jpg_name}");
                        } catch (\Exception $e) {
                            WP_CLI::warning("Failed to convert HEIC image {$photo_name}: " . $e->getMessage());
                        }
                    }

                    $file_size = filesize($file_path) / (1024 * 1024); // Size in MB

                    // Resize if needed
                    if ($file_size > $resize_threshold_mb) {
                        try {
                            Spatie\Image\Image::load($file_path)
                                ->width($max_width)
                                ->optimize()
                                ->save();
                            WP_CLI::log("Resized photo: {$photo_name} (was {$file_size}MB)");
                        } catch (\Exception $e) {
                            WP_CLI::warning("Failed to resize image {$photo_name}: " . $e->getMessage());
                        }
                    }

                    // Upload to WordPress
                    $attachment_id = media_handle_sideload(array('tmp_name' => $file_path, 'name' => $photo_name), $dress_post->ID);
                    if (is_wp_error($attachment_id)) {
                        WP_CLI::warning("Failed to attach photo {$photo_name}: " . $attachment_id->get_error_message());
                        $total_errors++;
                    } else {
                        $dress_images[] = $attachment_id;
                        if ($index == 0) {
                            set_post_thumbnail($dress_post->ID, $attachment_id);
                        }
                        $total_photos_imported++;
                    }

                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                } catch (Exception $e) {
                    WP_CLI::warning("Error processing photo {$photo->getName()}: " . $e->getMessage());
                    $total_errors++;
                }
            }

            // Update dress images field
            if (!empty($dress_images)) {
                update_field('dress_images', $dress_images, $dress_post->ID);
                WP_CLI::success("Updated {$folder_name} with " . count($dress_images) . " photos");
            }

            $total_processed++;
        }
    }

    // Summary
    WP_CLI::log("=== PHOTOS SYNC SUMMARY ===");
    WP_CLI::log("Total folders processed: {$total_processed}");
    WP_CLI::log("Total photos imported: {$total_photos_imported}");
    WP_CLI::log("Total errors: {$total_errors}");
    WP_CLI::log("Total skipped: {$total_skipped}");
    
    if ($dry_run) {
        WP_CLI::success("Dry run completed successfully. Use --force-update to perform actual sync.");
    } else {
        WP_CLI::success("Photos sync completed successfully.");
    }
}

function list_sheets_command($args, $assoc_args)
{
    $spreadsheet_id = $args[0] ?? null;
    
    if (empty($spreadsheet_id)) {
        WP_CLI::error("Please provide a spreadsheet ID as the first argument.");
        return;
    }
    
    WP_CLI::log("Getting sheets for spreadsheet: {$spreadsheet_id}");
    
    $sheets = get_spreadsheet_sheets($spreadsheet_id);
    
    if (empty($sheets)) {
        WP_CLI::warning("No sheets found in the spreadsheet.");
        return;
    }
    
    WP_CLI::log("Available sheets:");
    foreach ($sheets as $index => $sheet_name) {
        $marker = $index === 0 ? " (FIRST - will be used by default)" : "";
        WP_CLI::log("  " . ($index + 1) . ". {$sheet_name}{$marker}");
    }
    
    WP_CLI::success("Found " . count($sheets) . " sheet(s) in the spreadsheet.");
}

function dealers_import($args, $assoc_args)
{
    // Check if we should clean first
    $clean_first = isset($assoc_args['clean']) || isset($assoc_args['fresh']);
    
    if ($clean_first) {
        WP_CLI::log("Cleaning all existing dealers first...");
        $dealers = get_posts([
            'post_type' => 'dealer',
            'posts_per_page' => -1,
            'post_status' => 'any',
            'fields' => 'ids',
        ]);
        
        $deleted = 0;
        foreach ($dealers as $dealer_id) {
            $result = wp_delete_post($dealer_id, true);
            if ($result) {
                $deleted++;
            }
        }
        WP_CLI::success("Cleaned {$deleted} existing dealers.");
    }
    
    // Get sheet name from ACF option field (like footer.php uses get_field('field_name', 'option'))
    $sheet_field = get_field('dealers_sheet_name', 'option');
    $spreadsheet_id = "11ES3Jus44I8UJpEtexm-Q8DzXa_b4Enjit7-1y1aako"; // Default
    $sheet_name = 'YL'; // Default
    
    // If field contains a URL, extract spreadsheet ID and try to get sheet name
    if (!empty($sheet_field)) {
        if (preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9_-]+)/', $sheet_field, $matches)) {
            $spreadsheet_id = $matches[1];
            WP_CLI::log("Extracted spreadsheet ID from URL: {$spreadsheet_id}");
        }
        // If it's not a URL, treat it as sheet name
        if (!filter_var($sheet_field, FILTER_VALIDATE_URL)) {
            $sheet_name = $sheet_field;
        }
    }
    
    // Allow override from command argument
    if (!empty($args[0])) {
        $sheet_name = $args[0];
    }
    
    WP_CLI::log("Using spreadsheet: {$spreadsheet_id}, sheet: {$sheet_name}");
    
    import_dealers_from_google_sheet_update($spreadsheet_id, $sheet_name);
}

function clean_all_dealers($args, $assoc_args)
{
    WP_CLI::confirm("Are you sure you want to delete ALL dealers? This cannot be undone!", $assoc_args);
    
    $dealers = get_posts([
        'post_type' => 'dealer',
        'posts_per_page' => -1,
        'post_status' => 'any',
        'fields' => 'ids',
    ]);
    
    $deleted = 0;
    foreach ($dealers as $dealer_id) {
        $result = wp_delete_post($dealer_id, true); // true = force delete
        if ($result) {
            $deleted++;
        }
    }
    
    WP_CLI::success("Deleted {$deleted} dealers.");
}

if (defined('WP_CLI') && WP_CLI) {
    function drive_import_videos($args, $assoc_args)
    {
        // Check if the directory ID is provided
        if (empty($args[0])) {
            WP_CLI::error("Please provide the Google Drive directory ID as an argument.");
            return;
        }

        // Retrieve the directory ID from the arguments
        $parent_directory_id = $args[0];

        // Initialize Google Client and Drive Service
        $client = setup_google_client();
        $driveService = new Google_Service_Drive($client);

        // Verify if the provided directory ID exists and is a folder
        try {
            $parent_folder = $driveService->files->get($parent_directory_id, ['fields' => 'id, name, mimeType']);
            if ($parent_folder->getMimeType() !== 'application/vnd.google-apps.folder') {
                WP_CLI::error("The provided ID '{$parent_directory_id}' is not a folder.");
                return;
            }
        } catch (Exception $e) {
            WP_CLI::error("Failed to retrieve the directory: " . $e->getMessage());
            return;
        }

        WP_CLI::log("Processing directory: " . $parent_folder->getName());

        // Query to list all folders within the parent directory
        $query = sprintf(
            "'%s' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            $parent_directory_id
        );

        $parameters = array(
            'q' => $query,
            'fields' => 'files(id, name)'
        );

        try {
            $folders = $driveService->files->listFiles($parameters);
        } catch (Exception $e) {
            WP_CLI::error("Error listing folders: " . $e->getMessage());
            return;
        }

        if (empty($folders->getFiles())) {
            WP_CLI::warning("No subfolders found in the directory '{$parent_folder->getName()}'.");
            return;
        }

        foreach ($folders->getFiles() as $folder) {
            $folder_name = $folder->getName();

            // Assuming folder name format: "YL 26-014 Meliora"
            if (preg_match('/^(YL\s*\d+-\d+)\s+(.+)$/', $folder_name, $matches)) {
                $sku = trim($matches[1]); // e.g., "YL 26-014"
                $title = trim($matches[2]); // e.g., "Meliora"

                WP_CLI::log("Processing folder: {$folder_name} (SKU: {$sku}, Title: {$title})");
                // Find the corresponding 'dresses' post by title
                $post = get_page_by_title($title, OBJECT, 'dresses');

                if (!$post) {
                    WP_CLI::warning("No post found for title '{$title}'. Skipping folder '{$folder_name}'.");
                    continue;
                }

                // Verify SKU matches if necessary
                $post_sku = get_post_meta($post->ID, 'sku', true);
                if ($post_sku !== $sku) {
                    WP_CLI::warning("SKU mismatch for post '{$title}'. Expected '{$sku}', found '{$post_sku}'. Skipping.");
                    continue;
                }

                // List MP4 files in the folder
                $video_query = sprintf(
                    "'%s' in parents and mimeType = 'video/mp4' and trashed = false",
                    $folder->getId()
                );

                $video_params = array(
                    'q' => $video_query,
                    'fields' => 'files(id, name, size)'
                );

                try {
                    $videos = $driveService->files->listFiles($video_params);
                    $video_files = $videos->getFiles();
                } catch (Exception $e) {
                    WP_CLI::warning("Error listing videos in folder '{$folder_name}': " . $e->getMessage());
                    continue;
                }

                if (empty($video_files)) {
                    WP_CLI::warning("No MP4 videos found in folder '{$folder_name}'.");
                    continue;
                }

                // Select the smallest video if multiple exist
                usort($video_files, function ($a, $b) {
                    return intval($a->getSize()) - intval($b->getSize());
                });

                $selected_video = $video_files[0];
                $video_id = $selected_video->getId();
                $video_name = sanitize_file_name($selected_video->getName());

                WP_CLI::log("Selected video: {$video_name} (Size: " . round($selected_video->getSize() / (1024 * 1024), 2) . " MB)");

                // Define temporary paths
                $temp_dir = sys_get_temp_dir();
                $original_video_path = "{$temp_dir}/{$video_name}";
                $compressed_video_name = pathinfo($video_name, PATHINFO_FILENAME) . '_720p.mp4';
                $compressed_video_path = "{$temp_dir}/{$compressed_video_name}";

                // Download the video
                try {
                    $response = $driveService->files->get($video_id, array('alt' => 'media'));
                    $video_content = $response->getBody()->getContents();
                    file_put_contents($original_video_path, $video_content);
                    WP_CLI::log("Downloaded video to '{$original_video_path}'.");
                } catch (Exception $e) {
                    WP_CLI::warning("Failed to download video '{$video_name}': " . $e->getMessage());
                    continue;
                }

                // Check if ffmpeg is installed
                $ffmpeg_path = trim(shell_exec('which ffmpeg'));
                if (empty($ffmpeg_path)) {
                    WP_CLI::error("FFmpeg is not installed on the server. Please install it to proceed.");
                    // Cleanup
                    unlink($original_video_path);
                    continue;
                }

                // Compress the video: reduce to 720p and remove audio
                $ffmpeg_command = sprintf(
                    'ffmpeg -i %s -vf scale=-2:720 -an -c:v libx264 -preset fast -crf 23 %s 2>&1',
                    escapeshellarg($original_video_path),
                    escapeshellarg($compressed_video_path)
                );

                WP_CLI::log("Compressing video using FFmpeg...");
                exec($ffmpeg_command, $output, $return_var);

                if ($return_var !== 0) {
                    WP_CLI::warning("FFmpeg failed to compress video '{$video_name}': " . implode("\n", $output));
                    // Cleanup
                    unlink($original_video_path);
                    continue;
                }

                WP_CLI::log("Compressed video saved to '{$compressed_video_path}'.");

                // Upload the compressed video to WordPress
                $file_array = array(
                    'name' => $compressed_video_name,
                    'tmp_name' => $compressed_video_path,
                );

                // Use WordPress functions to handle the upload
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                require_once(ABSPATH . 'wp-admin/includes/media.php');
                require_once(ABSPATH . 'wp-admin/includes/image.php');

                // Handle the upload
                $attachment_id = media_handle_sideload($file_array, $post->ID, "Video for {$title}");

                if (is_wp_error($attachment_id)) {
                    WP_CLI::warning("Failed to attach video '{$compressed_video_name}' to post '{$title}': " . $attachment_id->get_error_message());
                    // Cleanup
                    unlink($original_video_path);
                    unlink($compressed_video_path);
                    continue;
                }

                // Optionally, set as featured video or update a custom field
                // Example: Update a custom field 'dress_video'
                update_post_meta($post->ID, 'dress_video', $attachment_id);

                WP_CLI::success("Successfully attached video '{$compressed_video_name}' to post '{$title}'.");

                // Cleanup temporary files
                unlink($original_video_path);
                unlink($compressed_video_path);
            }

            WP_CLI::success("Video import process completed.");
        }
    }


    WP_CLI::add_command('ricca drive_import_videos', 'drive_import_videos');
    function import_dealers_from_google_sheet_update($spreadsheet_id, $range)
    {
        require_once(dirname(__DIR__) . "/inc/vendor/autoload.php");

        // Setup Google Client
        $client = setup_google_client();
        $service = new Google_Service_Sheets($client);
        // Fetch data from Google Sheets - if range is just sheet name, limit to first 12 rows
        if (strpos($range, '!') === false) {
            $range = $range . '!A1:G12'; // Limit to 12 rows (header + 11 dealers max)
        }
        WP_CLI::log("Fetching data from range: {$range}");
        $response = $service->spreadsheets_values->get($spreadsheet_id, $range);
        $values = $response->getValues();
        if (empty($values)) {
            WP_CLI::error("No data found in the spreadsheet.");
            return;
        }

        // Define your Google Maps API Key
        define('GOOGLE_API_KEY', 'AIzaSyD8vq7kUHUR3CDtIPk0AVvar0c2IxHFWos');

        // Skip header row and process each row
        foreach ($values as $row_index => $row) {
            if ($row_index === 0) {
                continue; // Skip the header row
            }

            $dealer = [
                'Country' => trim($row[0] ?? ''),
                'CITY/STATE' => trim($row[1] ?? ''),
                'Adress' => trim($row[2] ?? ''),
                'COMPANY NAME' => trim($row[3] ?? ''),
                'PHONE' => trim($row[4] ?? ''),
                'Website' => trim($row[5] ?? ''),
                'Instagram' => trim($row[6] ?? '')
            ];
            
            // Skip empty rows - if COMPANY NAME is empty, skip this row
            if (empty($dealer['COMPANY NAME'])) {
                continue;
            }

            $location = !empty($dealer['Adress']) ? $dealer['Adress'] . ', ' . $dealer['CITY/STATE'] . ', ' . $dealer['Country'] : $dealer['CITY/STATE'] . ', ' . $dealer['Country'];
            $existing_post = get_page_by_title($dealer['COMPANY NAME'], OBJECT, 'dealer');
            
            // Check if existing post has coordinates - FIX: check null first
            if ($existing_post !== null) {
                $lat_exist = get_field('latitude', $existing_post->ID);
                $lon_exist = get_field('longitude', $existing_post->ID);
                if (!empty($lon_exist)) {
                    continue;
                }
            }
            
            $response = wp_remote_get('https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($location) . '&key=' . GOOGLE_API_KEY, array('sslverify' => FALSE));

            $data = json_decode(wp_remote_retrieve_body($response), true);

            if ($data['status'] !== 'OK') {
                continue; // or handle the error
            }

            $address_components = $data['results'][0]['address_components'];
            $lat = $data['results'][0]['geometry']['location']['lat'];
            $long = $data['results'][0]['geometry']['location']['lng'];
            $formatted_address = $data['results'][0]['formatted_address'];
            $postcode = '';
            $country_name = '';
            $country_short = '';
            
            // Get country code from geocoding for the country field
            foreach ($address_components as $component) {
                if (in_array('postal_code', $component['types'])) {
                    $postcode = $component['long_name'];
                }
                if (in_array('country', $component['types'])) {
                    $country_short = $component['short_name'];
                }
            }
            
            // Use the Country column from the sheet as the primary source for country name
            // This ensures we use "USA" instead of "United States", etc.
            $country_name = !empty($dealer['Country']) ? trim($dealer['Country']) : '';
            
            // If sheet doesn't have country, try to get from geocoding
            if (empty($country_name)) {
                foreach ($address_components as $component) {
                    if (in_array('country', $component['types'])) {
                        $country_name = $component['long_name'];
                        break;
                    }
                }
            }
            
            // Validate country_name - must not be empty and not be the dealer name
            if (empty($country_name) || $country_name === $dealer['COMPANY NAME'] || strlen(trim($country_name)) < 2) {
                WP_CLI::warning("Skipping dealer '{$dealer['COMPANY NAME']}' - invalid country: '{$country_name}'");
                continue;
            }
            
            // Check term existence and get term id
            $term = term_exists($country_name, 'country');

            if ($term !== 0 && $term !== null) {
                $term_id = $term['term_id'];
            } else {
                $term_info = wp_insert_term($country_name, 'country');
                if (is_wp_error($term_info)) {
                    WP_CLI::warning("Failed to create country term '{$country_name}': " . $term_info->get_error_message());
                    continue;
                }
                $term_id = $term_info['term_id'];
            }
            $term_id = intval($term_id);

            if ($existing_post === null) {
                $post_id = wp_insert_post([
                    'post_title' => wp_strip_all_tags($dealer['COMPANY NAME']),
                    'post_status' => 'publish',
                    'post_type' => 'dealer',
                ]);
                
                // Set country taxonomy term - MUST be done after post creation
                wp_set_post_terms($post_id, [$term_id], 'country', false);
                
                // Set fields for new post
                update_field('latitude', $lat, $post_id);
                update_field('longitude', $long, $post_id);
                update_field('address', $formatted_address, $post_id);
                update_field('postcode', $postcode, $post_id);
                update_field('dealer_city', $dealer['CITY/STATE'], $post_id);
                update_field('phone_number', $dealer['PHONE'], $post_id);
                update_field('country', $country_short, $post_id);
                update_field('raw_address', $dealer['Adress'], $post_id);
                update_field('company_name', $dealer['COMPANY NAME'], $post_id);
                if (!empty($dealer['Website'])) {
                    update_field('website_url', $dealer['Website'], $post_id);
                }
                if (!empty($dealer['Instagram'])) {
                    update_field('instagram_url', $dealer['Instagram'], $post_id);
                }
            } else {
                $post_id = $existing_post->ID;
                // Set country taxonomy term
                wp_set_post_terms($existing_post->ID, [$term_id], 'country', false);

                update_field('latitude', $lat, $post_id);
                update_field('longitude', $long, $post_id);
                update_field('address', $formatted_address, $post_id);
                update_field('postcode', $postcode, $post_id);
                update_field('dealer_city', $dealer['CITY/STATE'], $post_id);
                update_field('phone_number', $dealer['PHONE'], $post_id);
                update_field('country', $country_short, $post_id);
                update_field('raw_address', $dealer['Adress'], $post_id);
                update_field('company_name', $dealer['COMPANY NAME'], $post_id);
                if (!empty($dealer['Website'])) {
                    update_field('website_url', $dealer['Website'], $post_id);
                }
                if (!empty($dealer['Instagram'])) {
                    update_field('instagram_url', $dealer['Instagram'], $post_id);
                }
            }
        }
        WP_CLI::success("DONE");
    }

    function import_dealers_from_google_sheet($spreadsheet_id, $range)
    {
        require_once(dirname(__DIR__) . "/inc/vendor/autoload.php");

        // Setup Google Client
        $client = setup_google_client();  // Assuming you have a setup_google_client function to create and configure the Google_Client
        $service = new Google_Service_Sheets($client);

        // Fetch data from Google Sheets
        $response = $service->spreadsheets_values->get($spreadsheet_id, $range);
        $values = $response->getValues();
        if (empty($values)) {
            WP_CLI::error("No data found in the spreadsheet.");
            return;
        }

        // Define your Google Maps API Key
        define('GOOGLE_API_KEY', 'AIzaSyD8vq7kUHUR3CDtIPk0AVvar0c2IxHFWos');

        // Skip header row and process each row
        foreach ($values as $row_index => $row) {
            if ($row_index === 0) {
                continue; // Skip the header row
            }

            $dealer = [
                'Country' => $row[0] ?? '',
                'CITY/STATE' => $row[1] ?? '',
                'Adress' => $row[2] ?? '',
                'COMPANY NAME' => $row[3] ?? '',
                'PHONE' => $row[4] ?? ''
            ];

            $location = !empty($dealer['Adress']) ? $dealer['Adress'] . ', ' . $dealer['CITY/STATE'] . ', ' . $dealer['Country'] : $dealer['CITY/STATE'] . ', ' . $dealer['Country'];
            $existing_post = get_page_by_title($dealer['COMPANY NAME'], OBJECT, 'dealer');
            if (!empty($existing_post)) {
                continue;
            }
            $options = array(
                'verify' => false,
            );
            $response = wp_remote_get('https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($location) . '&key=' . GOOGLE_API_KEY, array('sslverify' => FALSE));
            // $response = Requests::get('https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($location) . '&key=' . GOOGLE_API_KEY,$options);

            $data = json_decode(wp_remote_retrieve_body($response), true);

            if ($data['status'] !== 'OK') {
                continue; // or handle the error
            }

            $address_components = $data['results'][0]['address_components'];
            $lat = $data['results'][0]['geometry']['location']['lat'];
            $long = $data['results'][0]['geometry']['location']['lng'];
            $formatted_address = $data['results'][0]['formatted_address'];
            $postcode = '';
            $country_name = '';
            $country_short = '';

            foreach ($address_components as $component) {
                if (in_array('postal_code', $component['types'])) {
                    $postcode = $component['long_name'];
                }
                if (in_array('country', $component['types'])) {
                    $country_name = $component['long_name'];
                    $country_short = $component['short_name'];
                }
            }
            // Check term existence and get term id
            $term = term_exists($country_name, 'country');

            if ($term !== 0 && $term !== null) {
                $term_id = $term['term_id'];
            } else {
                $term_info = wp_insert_term($country_name, 'country');
                $term_id = $term_info['term_id'];
            }
            $term_id = intval($term_id);

            // Check for post existence by name and insert if not exists
            $existing_post = get_page_by_title($dealer['COMPANY NAME'], OBJECT, 'dealer');

            if ($existing_post === null) {

                $post_id = wp_insert_post([
                    'post_title' => wp_strip_all_tags($dealer['COMPANY NAME']),
                    'post_status' => 'publish',
                    'post_type' => 'dealer',
                    'tax_input' => [
                        'country' => [$term_id],
                    ],
                ]);

                if (!is_wp_error($post_id)) {
                    // Update custom fields
                    update_field('latitude', $lat, $post_id);
                    update_field('longitude', $long, $post_id);
                    update_field('address', $formatted_address, $post_id);
                    update_field('postcode', $postcode, $post_id);
                    update_field('dealer_city', $dealer['CITY/STATE'], $post_id);
                    update_field('phone_number', $dealer['PHONE'], $post_id);
                    update_field('country', $country_short, $post_id);
                    update_field('raw_address', $dealer['Adress'], $post_id); // This stores the original raw address
                    update_field('company_name', $dealer['COMPANY NAME'], $post_id); // Storing the company name as a separate field
                }

            }

        }
        WP_CLI::success("DONE");
    }
    function update_dress_post_sheet_fields($post_id, $row)
    {
        // Ricca-style row indices (same as extract_dress_data_from_row_corrected in RiccaSposaSite).
        $dress_data = [
            'name' => trim((string) ($row[0] ?? '')),
            'model' => trim((string) ($row[1] ?? '')),
            'color' => '',
            'price_usd' => $row[3] ?? '',
            'accessories_price_usd' => clean_price_list_field($row[4] ?? ''),
            'accessories_usd' => normalize_slash_list($row[5] ?? ''),
            'price_eur' => $row[6] ?? '',
            'accessories_price_euro' => clean_price_list_field($row[7] ?? ''),
            'accessories_eur' => normalize_slash_list($row[8] ?? ''),
            'price_gbp' => $row[9] ?? '',
            'accessories_price_gbp' => clean_price_list_field($row[10] ?? ''),
            'accessories_gbp' => normalize_slash_list($row[11] ?? ''),
            'price_cad' => $row[12] ?? '',
            'accessories_price_cad' => clean_price_list_field($row[13] ?? ''),
            'accessories_cad' => normalize_slash_list($row[14] ?? ''),
        ];
        $accessoriesData = parse_accessories_enhanced_format($dress_data);
        $price_usd = clean_price_field($dress_data['price_usd']) ?? 0;
        $price_eur = clean_price_field($dress_data['price_eur']) ?? 0;
        $price_gbp = clean_price_field($dress_data['price_gbp']) ?? 0;
        $price_cad = clean_price_field($dress_data['price_cad']) ?? 0;
        $json_data = [
            'modelName' => $dress_data['name'],
            'model' => $dress_data['model'],
            'color' => '',
            'price' => [
                'usd' => $price_usd,
                'eur' => $price_eur,
                'gbp' => $price_gbp,
                'cad' => $price_cad,
            ],
            'accessories' => $accessoriesData,
        ];
        update_field('accessories_data', json_encode($accessoriesData), $post_id);
        update_field('price_usd', $price_usd, $post_id);
        update_field('price_euro', $price_eur, $post_id);
        update_field('price_gbp', $price_gbp, $post_id);
        update_field('price_cad', $price_cad, $post_id);
        update_field('accessories', $dress_data['accessories_usd'], $post_id);
        update_field('accessories_price_usd', $dress_data['accessories_price_usd'], $post_id);
        update_field('accessories_price_euro', $dress_data['accessories_price_euro'], $post_id);
        update_field('accessories_price_gbp', $dress_data['accessories_price_gbp'], $post_id);
        update_field('accessories_price_cad', $dress_data['accessories_price_cad'], $post_id);
        update_field('price_json_data', json_encode($json_data), $post_id);
    }

    function update_dresses_price_lists_data_from_collections_google_sheets() {
        require_once get_stylesheet_directory() . '/inc/vendor/autoload.php';

        $collections = get_terms(array(
            'taxonomy' => 'dress_collections',
            'hide_empty' => false,
        ));

        if (empty($collections)) {
            WP_CLI::error('No collections found.');
            return;
        }

        $column_mapping = [
            'name' => 0,
            'model' => 1,
            'photo' => 2,
            'price_usd' => 3,
            'accessories_price_usd' => 4,
            'accessories_usd' => 5,
            'price_eur' => 6,
            'accessories_price_euro' => 7,
            'accessories_eur' => 8,
            'price_gbp' => 9,
            'accessories_price_gbp' => 10,
            'accessories_gbp' => 11,
            'price_cad' => 12,
            'accessories_price_cad' => 13,
            'accessories_cad' => 14,
            'description' => 15,
            'fabric' => 16,
            'color' => 17,
            'silhouette' => 18,
        ];
        foreach ($collections as $collection) {
            $price_list_link = get_field('price_list_link', $collection);

            if (empty($price_list_link)) {
                continue;
            }

            $spreadsheetId = extract_spreadsheet_id_from_url($price_list_link);

            try {
                // Use our existing parse_dress_sheet_data function
                $dress_data = parse_dress_sheet_data($spreadsheetId, $column_mapping, 2);
                if (empty($dress_data)) {
                    WP_CLI::warning("No data found in spreadsheet for collection: {$collection->name}");
                    continue;
                }

                foreach ($dress_data as $model => $row_data) {
                    if (empty($model) || (is_string($model) && strpos($model, 'row-') === 0)) {
                        continue;
                    }
                    $original_model = isset($row_data['_original_model']) ? $row_data['_original_model'] : null;
                    unset($row_data['_original_model']);

                    // Find dress posts with this model number in this collection
                    $args = array(
                        'post_type' => 'dresses',
                        'post_status' => 'any',
                        'posts_per_page' => -1,
                        'meta_query' => array(
                            array(
                                'key' => 'sku',
                                'value' => $model,
                                'compare' => '='
                            )
                        ),
                        'tax_query' => array(
                            array(
                                'taxonomy' => 'dress_collections',
                                'field' => 'id',
                                'terms' => $collection->term_id,
                            ),
                        ),
                        'fields' => 'ids',
                    );

                    $query = new WP_Query($args);
                    // If not found and we had corrected model from row index (1, 8), try find by original wrong SKU and fix it
                    if (!$query->have_posts() && $original_model !== null) {
                        $args['meta_query'][0]['value'] = $original_model;
                        $query = new WP_Query($args);
                        if ($query->have_posts()) {
                            foreach ($query->posts as $post_id) {
                                update_field('sku', $model, $post_id);
                            }
                        }
                    }

                    // Get title with fallback to model if name is empty
                    $dress_title = !empty($row_data['name']) ? trim($row_data['name']) : $model;
                    
                    if ($query->have_posts()) {
                        // Update existing dresses
                        foreach ($query->posts as $post_id) {
                            // Update post title if it's different
                            $current_post = get_post($post_id);
                            if ($current_post && $current_post->post_title !== $dress_title) {
                                wp_update_post(array(
                                    'ID' => $post_id,
                                    'post_title' => $dress_title
                                ));
                            }
                            
                            update_dress_taxonomies_and_fields($post_id, $row_data);
                        }
                    } else {
                        // Create new dress post
                        $post_id = wp_insert_post(array(
                            'post_title' => $dress_title,
                            'post_content' => !empty($row_data['description']) ? $row_data['description'] : '',
                            'post_type' => 'dresses',
                            'post_status' => 'publish',
                        ));

                        if (!is_wp_error($post_id)) {
                            // Set the collection term
                            wp_set_object_terms($post_id, array($collection->term_id), 'dress_collections');

                            // Set SKU
                            update_field('sku', $model, $post_id);

                            // Update the rest of the data
                            update_dress_taxonomies_and_fields($post_id, $row_data);
                        }
                    }
                }

                WP_CLI::success("Updated collection: {$collection->name}");

            } catch (Exception $e) {
                WP_CLI::error("Error processing collection {$collection->name}: " . $e->getMessage());
            }
        }
        ricca_cli_refresh_dress_order_after_price_sync();
    }
    WP_CLI::add_command('ricca price_list_sync', 'price_list_sync_command');
    WP_CLI::add_command('ricca update_dresses_order', 'ricca_update_dresses_order_command');
    WP_CLI::add_command('ricca photos_sync', 'photos_sync_command');
    WP_CLI::add_command('ricca list_sheets', 'list_sheets_command');
    WP_CLI::add_command('ricca drive_import_dresses', 'drive_google_import_dresses');
    function cleanup_invalid_countries($args, $assoc_args)
    {
        // Get all country terms
        $terms = get_terms([
            'taxonomy' => 'country',
            'hide_empty' => false,
        ]);
        
        if (is_wp_error($terms)) {
            WP_CLI::error("Failed to get country terms: " . $terms->get_error_message());
            return;
        }
        
        // Get valid country names from all dealers (countries that have valid geocoded data)
        $valid_countries = [];
        $dealers = get_posts([
            'post_type' => 'dealer',
            'posts_per_page' => -1,
            'post_status' => 'any',
        ]);
        
        foreach ($dealers as $dealer) {
            $country_short = get_field('country', $dealer->ID);
            $country_terms = get_the_terms($dealer->ID, 'country');
            if ($country_terms && !is_wp_error($country_terms)) {
                foreach ($country_terms as $term) {
                    // Only consider countries that have valid ISO codes (2-3 characters)
                    if ($country_short && strlen($country_short) >= 2 && strlen($country_short) <= 3) {
                        $valid_countries[$term->name] = true;
                    }
                }
            }
        }
        
        $removed_count = 0;
        $kept_count = 0;
        
        foreach ($terms as $term) {
            $term_name = $term->name;
            
            // Check if it's a valid country name
            // Valid countries should:
            // 1. Be at least 2 characters
            // 2. Not be a dealer name (check if it matches any dealer post title)
            // 3. Have proper country format (not too long, not containing special dealer-like patterns)
            
            $is_invalid = false;
            
            // Check length
            if (strlen(trim($term_name)) < 2 || strlen(trim($term_name)) > 50) {
                $is_invalid = true;
            }
            
            // Check if it matches a dealer name
            $dealer_check = get_page_by_title($term_name, OBJECT, 'dealer');
            if ($dealer_check) {
                $is_invalid = true;
            }
            
            // Check if it's in our valid countries list (if we have dealers)
            if (!empty($valid_countries) && !isset($valid_countries[$term_name])) {
                // If we have dealers but this country isn't associated with any valid dealer, it might be invalid
                // But be careful - only remove if it has no dealers assigned
                $term_dealers = get_posts([
                    'post_type' => 'dealer',
                    'posts_per_page' => -1,
                    'tax_query' => [
                        [
                            'taxonomy' => 'country',
                            'field' => 'term_id',
                            'terms' => $term->term_id,
                        ],
                    ],
                ]);
                
                // If term has no dealers and isn't in valid list, it's likely invalid
                if (empty($term_dealers) && !isset($valid_countries[$term_name])) {
                    $is_invalid = true;
                }
            }
            
            if ($is_invalid) {
                WP_CLI::line("Removing invalid country: '{$term_name}' (ID: {$term->term_id})");
                $result = wp_delete_term($term->term_id, 'country');
                if (is_wp_error($result)) {
                    WP_CLI::warning("Failed to delete term '{$term_name}': " . $result->get_error_message());
                } else {
                    $removed_count++;
                }
            } else {
                $kept_count++;
            }
        }
        
        WP_CLI::success("Cleanup complete. Removed {$removed_count} invalid countries, kept {$kept_count} valid countries.");
    }
    
    WP_CLI::add_command('ricca dealers_import', 'dealers_import');
    WP_CLI::add_command('ricca dealers_clean', 'clean_all_dealers');
    WP_CLI::add_command('ricca cleanup_countries', 'cleanup_invalid_countries');
    
    function sync_dealers_from_excel($args)
    {
        $path = $args[0];
        include(dirname(__DIR__) . "/inc/vendor/autoload.php");

        // Load the Excel file
        $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $worksheet = $spreadsheet->getSheet(0);

        $rows = [];
        foreach ($worksheet->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);

            $data = [];
            foreach ($cells as $cell) {
                $data[] = $cell->getValue();
            }
            // Skip header
            if ($row->getRowIndex() === 1) {
                continue;
            }
            $rows[] = [
                'Country' => $data[0] ?? '',
                'CITY_STATE' => $data[1] ?? '',
                'Adress' => $data[2] ?? '',
                'COMPANY_NAME' => $data[3] ?? '',
                'PHONE' => $data[4] ?? '',
                'WEBSITE' => $data[5] ?? '',
                'INSTAGRAM' => $data[6] ?? '',
            ];
        }

        // Prepare Google Maps API
        $apiKey = getenv('GOOGLE_MAPS_API_KEY');
        if (empty($apiKey)) {
            // Fallback to hardcoded key if env var not set
            $apiKey = 'AIzaSyD8vq7kUHUR3CDtIPk0AVvar0c2IxHFWos';
        }
        $client = new \GuzzleHttp\Client();

        // Build map of existing dealers by raw address and company name
        $existing_map = [];
        $existing_by_company = [];
        $existing_posts = get_posts([
            'post_type' => 'dealer',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);
        foreach ($existing_posts as $pid) {
            $raw = get_field('raw_address', $pid);
            $company = get_field('company_name', $pid);
            $post_title = get_the_title($pid);
            
            // Normalize addresses for matching (remove extra spaces, lowercase)
            if ($raw) {
                $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $raw)));
                $existing_map[$normalized] = $pid;
            }
            
            // Also index by company name
            $company_key = !empty($company) ? strtolower(trim($company)) : strtolower(trim($post_title));
            if ($company_key) {
                $existing_by_company[$company_key] = $pid;
            }
        }

        // Track which raw addresses we've processed
        $processed = [];

        foreach ($rows as $dealer) {
            // Skip empty rows
            if (empty($dealer['COMPANY_NAME']) && empty($dealer['Adress'])) {
                continue;
            }
            
            $raw_address = trim($dealer['Adress']);
            $city_state = trim($dealer['CITY_STATE']);
            $company_name = trim($dealer['COMPANY_NAME']);
            $phone = trim($dealer['PHONE']);
            $website = trim($dealer['WEBSITE']);
            $instagram = trim($dealer['INSTAGRAM']);
            
            // Clean up address - remove extra whitespace and newlines
            $raw_address = preg_replace('/\s+/', ' ', $raw_address);
            
            // Normalize address for matching
            $normalized_address = strtolower(trim($raw_address));
            
            // Use full address for geocoding, fallback to city/state if address is empty
            $location = !empty($raw_address) ? $raw_address : $city_state;
            
            // If we have both, combine them for better geocoding
            if (!empty($raw_address) && !empty($city_state)) {
                $location = $raw_address . ', ' . $city_state;
            }

            // Geocode
            try {
                $response = $client->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'query' => ['address' => $location, 'key' => $apiKey]
                ]);
                $data = json_decode($response->getBody(), true);
                if ($data['status'] !== 'OK') {
                    continue;
                }
                $result = $data['results'][0];
                $lat = $result['geometry']['location']['lat'];
                $lng = $result['geometry']['location']['lng'];
                $fmt = $result['formatted_address'];
                $postcode = '';
                $country_name = '';
                $country_short = '';
                foreach ($result['address_components'] as $comp) {
                    if (in_array('postal_code', $comp['types'])) {
                        $postcode = $comp['long_name'];
                    }
                    if (in_array('country', $comp['types'])) {
                        $country_name = $comp['long_name'];
                        $country_short = $comp['short_name'];
                    }
                }

            } catch (\GuzzleHttp\Exception\RequestException $e) {
                continue;
            }

            // Validate country_name before creating term - skip if empty or invalid
            if (empty($country_name) || strlen(trim($country_name)) < 2) {
                WP_CLI::warning("Skipping dealer '{$company_name}' - invalid country name from geocoding");
                continue;
            }

            // Country taxonomy term
            $term = term_exists($country_name, 'country');
            if (!$term) {
                $term_info = wp_insert_term($country_name, 'country');
                if (is_wp_error($term_info)) {
                    WP_CLI::warning("Failed to create country term '{$country_name}': " . $term_info->get_error_message());
                    continue;
                }
                $term_id = $term_info['term_id'];
            } else {
                $term_id = intval($term['term_id']);
            }

            // Try to find existing dealer by normalized address first, then by company name
            $post_id = null;
            if (!empty($normalized_address) && isset($existing_map[$normalized_address])) {
                $post_id = $existing_map[$normalized_address];
            } elseif (!empty($company_name)) {
                $company_key = strtolower(trim($company_name));
                if (isset($existing_by_company[$company_key])) {
                    $post_id = $existing_by_company[$company_key];
                }
            }
            
            if (!$post_id) {
                // Insert new
                $post_id = wp_insert_post([
                    'post_title' => wp_strip_all_tags($company_name),
                    'post_status' => 'publish',
                    'post_type' => 'dealer',
                ]);
            }

            if (is_wp_error($post_id) || !$post_id) {
                continue;
            }

            // Update fields
            update_field('latitude', $lat, $post_id);
            update_field('longitude', $lng, $post_id);
            update_field('address', $fmt, $post_id);
            update_field('postcode', $postcode, $post_id);
            update_field('dealer_city', $city_state, $post_id);
            update_field('phone_number', $phone, $post_id);
            update_field('country', $country_short, $post_id);
            update_field('raw_address', $raw_address, $post_id);
            update_field('company_name', $company_name, $post_id);
            
            // Update website and instagram if provided
            if (!empty($website)) {
                update_field('website', $website, $post_id);
            }
            if (!empty($instagram)) {
                update_field('instagram', $instagram, $post_id);
            }
            
            wp_set_post_terms($post_id, [$term_id], 'country');

            // Track processed dealers by normalized address or company name
            if (!empty($normalized_address)) {
                $processed[] = $normalized_address;
            } elseif (!empty($company_name)) {
                $processed[] = strtolower(trim($company_name));
            }
        }

        // Remove dealers no longer in Excel
        // Check both by address and by company name
        foreach ($existing_map as $normalized => $pid) {
            if (!in_array($normalized, $processed, true)) {
                // Also check by company name before deleting
                $company = get_field('company_name', $pid);
                $post_title = get_the_title($pid);
                $company_key = !empty($company) ? strtolower(trim($company)) : strtolower(trim($post_title));
                
                if (!in_array($company_key, $processed, true)) {
                    wp_trash_post($pid);
                }
            }
        }

        WP_CLI::success("Synchronization complete. Processed " . count($processed) . " dealers.");
    }
    
    WP_CLI::add_command('ricca dealer_replace', 'sync_dealers_from_excel');

    require_once get_stylesheet_directory() . '/logic/commands/ricca-interactive-menu.php';
}
