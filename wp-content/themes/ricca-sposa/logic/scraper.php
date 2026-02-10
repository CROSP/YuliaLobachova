<?php
/**
 * Enhanced WP-CLI Command for Publications Management with Cloudflare Bypass Service
 * Uses local bypass service running on port 8000
 */

/**
 * Cloudflare Bypass Service Client
 * Communicates with the bypass service running on localhost:8000
 */
class CloudflareBypasService {

    private $service_url;
    private $timeout;

    public function __construct($service_url = 'http://localhost:8000', $timeout = 60) {
        $this->service_url = rtrim($service_url, '/');
        $this->timeout = $timeout;
    }

    /**
     * Check if bypass service is available
     */
    public function isAvailable() {
        $response = wp_remote_get($this->service_url . '/health', [
            'timeout' => 5,
            'httpversion' => '1.1'
        ]);

        return !empty($response);
    }

    /**
     * Get HTML content through bypass service
     */
    public function getHtml($url, $retries = 3, $proxy = null) {
        $endpoint = $this->service_url . '/html';
        $params = [
            'url' => $url,
            'retries' => $retries
        ];

        if ($proxy) {
            $params['proxy'] = $proxy;
        }

        $request_url = $endpoint . '?' . http_build_query($params);

        WP_CLI::log("Fetching HTML via bypass service: $url");

        $response = wp_remote_get($request_url, [
            'timeout' => $this->timeout,
            'user-agent' => 'WordPress Publications Importer'
        ]);

        if (is_wp_error($response)) {
            WP_CLI::warning("Bypass service request failed: " . $response->get_error_message());
            return false;
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            WP_CLI::warning("Bypass service returned HTTP $http_code for URL: $url");
            return false;
        }

        $html = wp_remote_retrieve_body($response);

        if (empty($html)) {
            WP_CLI::warning("Bypass service returned empty content for URL: $url");
            return false;
        }

        WP_CLI::log("Successfully fetched " . strlen($html) . " bytes via bypass service");
        return $html;
    }

    /**
     * Get cookies through bypass service
     */
    public function getCookies($url, $retries = 3, $proxy = null) {
        $endpoint = $this->service_url . '/cookies';
        $params = [
            'url' => $url,
            'retries' => $retries
        ];

        if ($proxy) {
            $params['proxy'] = $proxy;
        }

        $request_url = $endpoint . '?' . http_build_query($params);

        $response = wp_remote_get($request_url, [
            'timeout' => $this->timeout,
            'user-agent' => 'WordPress Publications Importer'
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        return $data ? $data : false;
    }
}


if (defined('WP_CLI') && WP_CLI) {

    /**
     * Create publications from Google Sheets links with Bypass Service
     *
     * ## OPTIONS
     *
     * [--dry-run]
     * : Preview what would be imported without making changes
     *
     * [--sheet-range=<range>]
     * : Google Sheets range to read (default: A:A)
     *
     * [--sheet-name=<name>]
     * : Specific sheet/tab name to read from (defaults to the first sheet)
     *
     * [--title-column=<index>]
     * : Zero-based column index containing publication titles (default: 0)
     *
     * [--url-column=<index>]
     * : Zero-based column index containing publication URLs (default: 2)
     *
     * [--force-update]
     * : Update existing publications if they already exist
     *
     * [--delete-publications]
     * : Delete all existing publications before import
     *
     * [--delete-publishers]
     * : Delete all existing publishers before import
     *
     * [--bypass-service=<url>]
     * : Bypass service URL (default: http://localhost:8000)
     *
     * [--no-bypass]
     * : Skip bypass service and use standard HTTP requests
     *
     * [--retries=<number>]
     * : Number of retries for bypass service (default: 3)
     *
     * ## EXAMPLES
     *
     *     wp publications import --dry-run
     *     wp publications import --sheet-range=B:B
     *     wp publications import --sheet-name="Press Releases"
     *     wp publications import --title-column=0 --url-column=2
     *     wp publications import --force-update
     *     wp publications import --delete-publications --delete-publishers
     *     wp publications import --bypass-service=http://localhost:8000
     *     wp publications import --no-bypass
     *     wp publications import --retries=5
     *
     * @when after_wp_load
     */
    function import_publications_with_bypass_service($args, $assoc_args)
    {
        require_once get_stylesheet_directory() . '/inc/vendor/autoload.php';

        $dry_run = isset($assoc_args['dry-run']);
        $force_update = isset($assoc_args['force-update']);
        $delete_publications = isset($assoc_args['delete-publications']);
        $delete_publishers = isset($assoc_args['delete-publishers']);
        $no_bypass = isset($assoc_args['no-bypass']);
        $sheet_range = $assoc_args['sheet-range'] ?? 'A:C';
        $sheet_name = $assoc_args['sheet-name'] ?? '';
        $title_column = isset($assoc_args['title-column']) ? intval($assoc_args['title-column']) : 0;
        $url_column = isset($assoc_args['url-column']) ? intval($assoc_args['url-column']) : 2;
        $bypass_service_url = $assoc_args['bypass-service'] ?? 'http://localhost:8000';
        $retries = intval($assoc_args['retries'] ?? 3);

        WP_CLI::log('Starting enhanced publications import with bypass service...');

        // Initialize bypass service
        $bypass_service = null;
        if (!$no_bypass) {
            $bypass_service = new CloudflareBypasService($bypass_service_url);

            if ($bypass_service->isAvailable()) {
                WP_CLI::success("Bypass service is available at: $bypass_service_url");
            } else {
                WP_CLI::warning("Bypass service is not available at: $bypass_service_url");
                WP_CLI::log("Falling back to standard HTTP requests");
                $bypass_service = null;
            }
        } else {
            WP_CLI::log("Bypass service disabled, using standard HTTP requests");
        }

        // Handle deletions first
        if ($delete_publications && !$dry_run) {
            delete_all_publications_v2();
        }

        if ($delete_publishers && !$dry_run) {
            delete_all_publishers_v2();
        }

        // Get Google Sheets configuration
        $sheet_link = get_field('publications_sheets_link', 'option');
        if (empty($sheet_link)) {
            WP_CLI::error('No publications_sheets_link found in options. Please configure it first.');
        }

        $spreadsheet_id = extract_spreadsheet_id_from_url($sheet_link);
        if (empty($spreadsheet_id)) {
            WP_CLI::error("Could not extract spreadsheet ID from: $sheet_link");
        }

        // Setup Google Sheets client
        $client = setup_google_client();
        $service = new Google_Service_Sheets($client);

        // Fetch data from Google Sheets
        try {
            $range = $sheet_range;
            if (!empty($sheet_name)) {
                // Escape single quotes in sheet name
                $safe_sheet_name = str_replace("'", "''", $sheet_name);
                // Always wrap sheet name in quotes for Google Sheets API
                $safe_sheet_name = "'" . $safe_sheet_name . "'";
                $range = $safe_sheet_name . '!' . $sheet_range;
            }
            $response = $service->spreadsheets_values->get($spreadsheet_id, $range);
            $values = $response->getValues();
        } catch (Exception $e) {
            WP_CLI::error("Error fetching data from Google Sheets: " . $e->getMessage());
        }

        if (empty($values)) {
            WP_CLI::error("No data found in the spreadsheet range: $range");
        }

        $processed = 0;
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($values as $row) {
            $title = isset($row[$title_column]) ? trim($row[$title_column]) : '';
            $url = isset($row[$url_column]) ? trim($row[$url_column]) : '';

            if (empty($url)) {
                continue;
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                WP_CLI::warning("Invalid URL: $url");
                $errors++;
                continue;
            }

            if (!empty($title)) {
                WP_CLI::log("Processing: {$title} -> {$url}");
            } else {
                WP_CLI::log("Processing: $url");
            }

            try {
                // Check if publication already exists
                if (!$force_update && publication_exists_v2($url)) {
                    WP_CLI::log("Publication already exists: $url");
                    $skipped++;
                    continue;
                }

                $result = process_publication_with_bypass_service($url, $dry_run, $force_update, $bypass_service, $retries, $title);

                if ($result['created']) {
                    $created++;
                    WP_CLI::success("Created publication: " . $result['title']);
                } elseif ($result['updated']) {
                    $updated++;
                    WP_CLI::success("Updated publication: " . $result['title']);
                } else {
                    WP_CLI::log("Skipped (already exists): " . $result['title']);
                    $skipped++;
                }

                $processed++;

            } catch (Exception $e) {
                WP_CLI::warning("Error processing $url: " . $e->getMessage());
                $errors++;
            }

            // Small delay to be respectful to external sites and bypass service
            sleep(2);
        }

        WP_CLI::success("Import complete! Processed: $processed, Created: $created, Updated: $updated, Skipped: $skipped, Errors: $errors");
    }

    /**
     * Check if publication already exists
     */
    function publication_exists_v2($url)
    {
        $existing_publication = get_posts([
            'post_type' => 'publication',
            'meta_query' => [
                [
                    'key' => 'publication_link',
                    'value' => $url,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => 1
        ]);

        return !empty($existing_publication);
    }

    /**
     * Check if publisher already exists
     */
    function publisher_exists_v2($domain)
    {
        $existing_publisher = get_terms([
            'taxonomy' => 'publisher',
            'meta_query' => [
                [
                    'key' => 'publisher_link',
                    'value' => $domain,
                    'compare' => 'LIKE'
                ]
            ],
            'hide_empty' => false,
            'number' => 1
        ]);

        return !empty($existing_publisher);
    }

    /**
     * Delete all existing publications
     */
    function delete_all_publications_v2()
    {
        WP_CLI::log('Deleting all existing publications...');

        $publications = get_posts([
            'post_type' => 'publication',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ]);

        $deleted_count = 0;
        foreach ($publications as $publication) {
            if (wp_delete_post($publication->ID, true)) {
                $deleted_count++;
            }
        }

        WP_CLI::success("Deleted $deleted_count publications.");
    }

    /**
     * Delete all existing publishers
     */
    function delete_all_publishers_v2()
    {
        WP_CLI::log('Deleting all existing publishers...');

        $publishers = get_terms([
            'taxonomy' => 'publisher',
            'hide_empty' => false
        ]);

        $deleted_count = 0;
        foreach ($publishers as $publisher) {
            if (wp_delete_term($publisher->term_id, 'publisher')) {
                $deleted_count++;
            }
        }

        WP_CLI::success("Deleted $deleted_count publishers.");
    }

    /**
     * Process a single publication URL with bypass service
     */
    function process_publication_with_bypass_service($url, $dry_run = false, $force_update = false, $bypass_service = null, $retries = 3, $sheet_title = null)
    {
        $parsed_url = parse_url($url);
        $domain = $parsed_url['host'];

        // Check if publication already exists
        $existing_publication = get_posts([
            'post_type' => 'publication',
            'meta_query' => [
                [
                    'key' => 'publication_link',
                    'value' => $url,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => 1
        ]);

        if (!empty($existing_publication) && !$force_update) {
            return [
                'created' => false,
                'updated' => false,
                'title' => $existing_publication[0]->post_title
            ];
        }

        // Scrape article data with bypass service
        $article_data = scrape_article_with_bypass_service($url, $bypass_service, $retries);

        if (!$article_data) {
            throw new Exception("Could not scrape article data from $url");
        }

        // Use title from Google Sheet if provided, otherwise use scraped title
        if (!empty($sheet_title)) {
            $article_data['title'] = $sheet_title;
        }

        // Find or create publisher
        $publisher_id = find_or_create_publisher_with_bypass_service($domain, $url, $dry_run, $bypass_service, $retries);

        if ($dry_run) {
            WP_CLI::log("DRY RUN: Would create/update publication: " . $article_data['title']);
            return [
                'created' => true,
                'updated' => false,
                'title' => $article_data['title']
            ];
        }

        // Create or update publication
        $post_data = [
            'post_title' => $article_data['title'],
            'post_content' => $article_data['excerpt'] ?? '',
            'post_type' => 'publication',
            'post_status' => 'publish'
        ];

        if (!empty($existing_publication)) {
            $post_data['ID'] = $existing_publication[0]->ID;
            $post_id = wp_update_post($post_data);
            $updated = true;
        } else {
            $post_id = wp_insert_post($post_data);
            $updated = false;
        }

        if (is_wp_error($post_id)) {
            throw new Exception($post_id->get_error_message());
        }

        // Update custom fields
        update_field('publication_link', $url, $post_id);

        if (!empty($article_data['author'])) {
            update_field('author', $article_data['author'], $post_id);
        }

        if (!empty($article_data['publish_date'])) {
            update_field('publish_date', $article_data['publish_date'], $post_id);
        }

        // Set featured image if available
        if (!empty($article_data['image_url'])) {
            $attachment_id = download_and_attach_image_v2($article_data['image_url'], $post_id);
            if ($attachment_id) {
                set_post_thumbnail($post_id, $attachment_id);
            }
        }

        // Assign publisher taxonomy
        if ($publisher_id) {
            wp_set_post_terms($post_id, [$publisher_id], 'publisher');
        }

        return [
            'created' => !$updated,
            'updated' => $updated,
            'title' => $article_data['title']
        ];
    }

    /**
     * Scrape article data using bypass service
     */
    function scrape_article_with_bypass_service($url, $bypass_service = null, $retries = 3)
    {
        $html = '';

        // Try bypass service first if available
        if ($bypass_service) {
            $html = $bypass_service->getHtml($url, $retries);
        }

        // Fallback to standard WordPress HTTP request
        if (empty($html)) {
            WP_CLI::log("Fallback to standard HTTP request for: $url");
            $response = wp_remote_get($url, [
                'timeout' => 30,
                'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'headers' => [
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.5',
                    'Accept-Encoding' => 'gzip, deflate',
                    'Connection' => 'keep-alive',
                    'Upgrade-Insecure-Requests' => '1',
                ]
            ]);

            if (is_wp_error($response)) {
                WP_CLI::warning("Standard HTTP request failed: " . $response->get_error_message());
                return false;
            }

            $html = wp_remote_retrieve_body($response);
        }

        if (empty($html)) {
            return false;
        }

        // Parse HTML content
        return parse_article_html($html, $url);
    }

    /**
     * Find or create publisher with bypass service
     */
    function find_or_create_publisher_with_bypass_service($domain, $url, $dry_run = false, $bypass_service = null, $retries = 3)
    {
        // Check if publisher already exists
        $existing_publisher = get_terms([
            'taxonomy' => 'publisher',
            'meta_query' => [
                [
                    'key' => 'publisher_link',
                    'value' => $domain,
                    'compare' => 'LIKE'
                ]
            ],
            'hide_empty' => false,
            'number' => 1
        ]);

        if (!empty($existing_publisher)) {
            return $existing_publisher[0]->term_id;
        }

        if ($dry_run) {
            WP_CLI::log("DRY RUN: Would create publisher for domain: $domain");
            return null;
        }

        // Create new publisher
        $publisher_name = ucwords(str_replace(['www.', '.com', '.org', '.net'], '', $domain));

        $term = wp_insert_term($publisher_name, 'publisher');
        if (is_wp_error($term)) {
            WP_CLI::warning("Could not create publisher: " . $term->get_error_message());
            return null;
        }

        $term_id = $term['term_id'];

        // Update publisher meta fields with bypass service
        $publisher_data = scrape_publisher_with_bypass_service($url, $domain, $bypass_service, $retries);

        update_field('title', $publisher_data['title'], 'publisher_' . $term_id);
        update_field('description', $publisher_data['description'], 'publisher_' . $term_id);
        update_field('publisher_link', $publisher_data['link'], 'publisher_' . $term_id);

        // Download and attach favicon
        if (!empty($publisher_data['favicon_url'])) {
            $attachment_id = download_and_attach_image_v2($publisher_data['favicon_url'], 0, 'favicon-' . $domain);
            if ($attachment_id) {
                update_field('image', $attachment_id, 'publisher_' . $term_id);
            }
        }

        WP_CLI::log("Created publisher: $publisher_name");

        return $term_id;
    }

    /**
     * Scrape publisher data with bypass service
     */
    function scrape_publisher_with_bypass_service($url, $domain, $bypass_service = null, $retries = 3)
    {
        $parsed_url = parse_url($url);
        $base_url = $parsed_url['scheme'] . '://' . $domain;

        $data = [
            'title' => ucwords(str_replace(['www.', '.com', '.org', '.net'], '', $domain)),
            'description' => '',
            'link' => $base_url,
            'favicon_url' => ''
        ];

        $html = '';

        // Try bypass service first if available
        if ($bypass_service) {
            $html = $bypass_service->getHtml($base_url, $retries);
        }

        // Fallback to standard request
        if (empty($html)) {
            $response = wp_remote_get($base_url, [
                'timeout' => 30,
                'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]);

            if (is_wp_error($response)) {
                return $data;
            }

            $html = wp_remote_retrieve_body($response);
        }

        if (empty($html)) {
            return $data;
        }

        // Parse publisher HTML
        return parse_publisher_html($html, $data, $base_url, $parsed_url);
    }

    /**
     * Convert relative URL to absolute URL
     */
    function make_absolute_url($url, $base_url)
    {
        // If already absolute, return as is
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        // Parse base URL
        $parsed_base = parse_url($base_url);
        $scheme = $parsed_base['scheme'] ?? 'https';
        $host = $parsed_base['host'] ?? '';
        $path = $parsed_base['path'] ?? '/';

        // Remove filename from base path if present
        $path = dirname($path);
        if ($path === '.') {
            $path = '/';
        }

        // Handle protocol-relative URLs (//example.com/image.jpg)
        if (strpos($url, '//') === 0) {
            return $scheme . ':' . $url;
        }

        // Handle absolute paths (/image.jpg)
        if (strpos($url, '/') === 0) {
            return $scheme . '://' . $host . $url;
        }

        // Handle relative paths (image.jpg or ../image.jpg)
        $url = ltrim($url, './');
        $full_path = rtrim($path, '/') . '/' . $url;
        // Normalize path (remove .. and .)
        $full_path = str_replace(['/./', '//'], '/', $full_path);
        while (preg_match('/\/(?!\.\.)[^\/]+\/\.\.\//', $full_path)) {
            $full_path = preg_replace('/\/(?!\.\.)[^\/]+\/\.\.\//', '/', $full_path);
        }

        return $scheme . '://' . $host . $full_path;
    }

    /**
     * Parse article HTML content
     */
    function parse_article_html($html, $base_url = '')
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $data = [
            'title' => '',
            'image_url' => '',
            'excerpt' => '',
            'author' => '',
            'publish_date' => ''
        ];

        // Enhanced title extraction
        $title_selectors = [
            '//meta[@property="og:title"]/@content',
            '//meta[@name="twitter:title"]/@content',
            '//title/text()',
            '//h1[@class="entry-title"]/text()',
            '//h1[@class="post-title"]/text()',
            '//h1[@class="article-title"]/text()',
            '//h1/text()'
        ];

        foreach ($title_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $title = trim($nodes->item(0)->nodeValue);
                if (!empty($title)) {
                    $data['title'] = html_entity_decode($title, ENT_QUOTES, 'UTF-8');
                    break;
                }
            }
        }

        // Enhanced image extraction - try specific meta tags first
        $image_selectors = [
            '//meta[@property="og:image"]/@content',
            '//meta[@name="twitter:image"]/@content',
            '//meta[@name="twitter:image:src"]/@content',
            '//link[@rel="image_src"]/@href',
            '//img[@class="featured-image"]/@src',
            '//img[@class="wp-post-image"]/@src'
        ];

        foreach ($image_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $image_url = trim($nodes->item(0)->nodeValue);
                // Convert relative URLs to absolute
                if (!empty($base_url)) {
                    $image_url = make_absolute_url($image_url, $base_url);
                }
                if (filter_var($image_url, FILTER_VALIDATE_URL)) {
                    $data['image_url'] = $image_url;
                    break;
                }
            }
        }

        // If no image found from meta tags, try to find images in article content
        if (empty($data['image_url'])) {
            // Try to find images in article/main content areas
            $article_image_selectors = [
                '//article//img/@src',
                '//main//img/@src',
                '//div[@class="article-content"]//img/@src',
                '//div[@class="post-content"]//img/@src',
                '//div[@class="entry-content"]//img/@src'
            ];

            foreach ($article_image_selectors as $selector) {
                $nodes = $xpath->query($selector);
                if ($nodes->length > 0) {
                    // Get the first image that's not too small (likely not a logo/icon)
                    foreach ($nodes as $node) {
                        $image_url = trim($node->nodeValue);
                        // Convert relative URLs to absolute
                        if (!empty($base_url)) {
                            $image_url = make_absolute_url($image_url, $base_url);
                        }
                        // Check if it's a valid URL and not a data URI
                        if (filter_var($image_url, FILTER_VALIDATE_URL) && strpos($image_url, 'data:') !== 0) {
                            // Skip common logo/favicon patterns
                            $skip_patterns = ['logo', 'icon', 'favicon', 'avatar', 'thumbnail', 'thumb'];
                            $should_skip = false;
                            foreach ($skip_patterns as $pattern) {
                                if (stripos($image_url, $pattern) !== false) {
                                    $should_skip = true;
                                    break;
                                }
                            }
                            if (!$should_skip) {
                                $data['image_url'] = $image_url;
                                break 2; // Break out of both loops
                            }
                        }
                    }
                }
            }
        }

        // Last resort: find any image on the page (excluding logos/icons)
        if (empty($data['image_url'])) {
            $all_images = $xpath->query('//img/@src');
            foreach ($all_images as $img_node) {
                $image_url = trim($img_node->nodeValue);
                // Convert relative URLs to absolute
                if (!empty($base_url)) {
                    $image_url = make_absolute_url($image_url, $base_url);
                }
                if (filter_var($image_url, FILTER_VALIDATE_URL) && strpos($image_url, 'data:') !== 0) {
                    // Skip common logo/favicon patterns
                    $skip_patterns = ['logo', 'icon', 'favicon', 'avatar', 'thumbnail', 'thumb', 'sprite'];
                    $should_skip = false;
                    foreach ($skip_patterns as $pattern) {
                        if (stripos($image_url, $pattern) !== false) {
                            $should_skip = true;
                            break;
                        }
                    }
                    if (!$should_skip) {
                        // Prefer larger images (check width/height attributes if available)
                        $img_element = $img_node->parentNode;
                        if ($img_element && $img_element->hasAttribute('width')) {
                            $width = intval($img_element->getAttribute('width'));
                            if ($width >= 300) { // Prefer images at least 300px wide
                                $data['image_url'] = $image_url;
                                break;
                            }
                        } else {
                            // If no size info, just use it as fallback
                            if (empty($data['image_url'])) {
                                $data['image_url'] = $image_url;
                            }
                        }
                    }
                }
            }
        }

        // Extract excerpt/description
        $excerpt_selectors = [
            '//meta[@property="og:description"]/@content',
            '//meta[@name="description"]/@content',
            '//meta[@name="twitter:description"]/@content'
        ];

        foreach ($excerpt_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $excerpt = trim($nodes->item(0)->nodeValue);
                if (!empty($excerpt)) {
                    $data['excerpt'] = html_entity_decode($excerpt, ENT_QUOTES, 'UTF-8');
                    break;
                }
            }
        }

        // Extract author information
        $author_selectors = [
            '//meta[@name="author"]/@content',
            '//meta[@property="article:author"]/@content',
            '//span[@class="author"]/text()',
            '//span[@class="by-author"]/text()',
            '//div[@class="author-name"]/text()'
        ];

        foreach ($author_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $author = trim($nodes->item(0)->nodeValue);
                if (!empty($author)) {
                    $data['author'] = html_entity_decode($author, ENT_QUOTES, 'UTF-8');
                    break;
                }
            }
        }

        // Extract publish date
        $date_selectors = [
            '//meta[@property="article:published_time"]/@content',
            '//meta[@name="pubdate"]/@content',
            '//time[@class="published"]/@datetime',
            '//time[@class="entry-date"]/@datetime',
            '//span[@class="published"]/text()'
        ];

        foreach ($date_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $date = trim($nodes->item(0)->nodeValue);
                if (!empty($date)) {
                    $data['publish_date'] = $date;
                    break;
                }
            }
        }

        return !empty($data['title']) ? $data : false;
    }

    /**
     * Parse publisher HTML content
     */
    function parse_publisher_html($html, $data, $base_url, $parsed_url)
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // Enhanced title extraction
        $title_selectors = [
            '//meta[@property="og:site_name"]/@content',
            '//meta[@name="application-name"]/@content',
            '//meta[@property="og:title"]/@content',
            '//title/text()'
        ];

        foreach ($title_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $title = trim($nodes->item(0)->nodeValue);
                if (!empty($title) && strlen($title) < 100) {
                    $data['title'] = html_entity_decode($title, ENT_QUOTES, 'UTF-8');
                    break;
                }
            }
        }

        // Enhanced description extraction
        $desc_selectors = [
            '//meta[@name="description"]/@content',
            '//meta[@property="og:description"]/@content',
            '//meta[@name="twitter:description"]/@content'
        ];

        foreach ($desc_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $description = trim($nodes->item(0)->nodeValue);
                if (!empty($description)) {
                    $data['description'] = html_entity_decode($description, ENT_QUOTES, 'UTF-8');
                    break;
                }
            }
        }

        // Enhanced favicon extraction
        $favicon_selectors = [
            '//link[@rel="icon"]/@href',
            '//link[@rel="shortcut icon"]/@href',
            '//link[@rel="apple-touch-icon"]/@href',
            '//link[@rel="apple-touch-icon-precomposed"]/@href'
        ];

        foreach ($favicon_selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes->length > 0) {
                $favicon_url = trim($nodes->item(0)->nodeValue);

                // Make relative URLs absolute
                if (strpos($favicon_url, '//') === 0) {
                    $favicon_url = $parsed_url['scheme'] . ':' . $favicon_url;
                } elseif (strpos($favicon_url, '/') === 0) {
                    $favicon_url = $base_url . $favicon_url;
                } elseif (!filter_var($favicon_url, FILTER_VALIDATE_URL)) {
                    $favicon_url = $base_url . '/' . ltrim($favicon_url, '/');
                }

                if (filter_var($favicon_url, FILTER_VALIDATE_URL)) {
                    $data['favicon_url'] = $favicon_url;
                    break;
                }
            }
        }

        // Fallback to common favicon location
        if (empty($data['favicon_url'])) {
            $data['favicon_url'] = $base_url . '/favicon.ico';
        }

        return $data;
    }

    /**
     * Download and attach image to WordPress media library
     */
    function download_and_attach_image_v2($image_url, $post_id = 0, $filename_prefix = '')
    {
        if (!filter_var($image_url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $response = wp_remote_get($image_url, [
            'timeout' => 30,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $image_data = wp_remote_retrieve_body($response);
        $content_type = wp_remote_retrieve_header($response, 'content-type');

        if (empty($image_data)) {
            return false;
        }

        // Get file extension from content type or URL
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg'
        ];

        $extension = $extensions[$content_type] ?? pathinfo(parse_url($image_url, PHP_URL_PATH), PATHINFO_EXTENSION);
        if (empty($extension)) {
            $extension = 'jpg'; // fallback
        }

        // Generate filename
        $filename = $filename_prefix . uniqid() . '.' . $extension;

        // Use WordPress upload functions
        $upload = wp_upload_bits($filename, null, $image_data);

        if ($upload['error']) {
            return false;
        }

        // Create attachment
        $attachment = [
            'post_mime_type' => $content_type ?: 'image/' . $extension,
            'post_title' => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit'
        ];

        $attachment_id = wp_insert_attachment($attachment, $upload['file'], $post_id);

        if (is_wp_error($attachment_id)) {
            return false;
        }

        // Generate metadata
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $metadata = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $metadata);

        return $attachment_id;
    }

    // Register WP-CLI command
    WP_CLI::add_command('publications import', 'import_publications_with_bypass_service');

    /**
     * Test bypass service connectivity
     *
     * ## OPTIONS
     *
     * [--service-url=<url>]
     * : Bypass service URL to test (default: http://localhost:8000)
     *
     * [--test-url=<url>]
     * : URL to test scraping with (default: https://example.com)
     *
     * ## EXAMPLES
     *
     *     wp publications test-bypass
     *     wp publications test-bypass --service-url=http://localhost:8000
     *     wp publications test-bypass --test-url=https://www.thebridalcouncil.com
     *
     * @when after_wp_load
     */
    function test_bypass_service($args, $assoc_args)
    {
        $service_url = $assoc_args['service-url'] ?? 'http://localhost:8000';
        $test_url = $assoc_args['test-url'] ?? 'https://example.com';

        WP_CLI::log("Testing bypass service at: $service_url");

        $bypass_service = new CloudflareBypasService($service_url);

        // Test service availability
        WP_CLI::log("Checking service availability...");
        if ($bypass_service->isAvailable()) {
            WP_CLI::success("✅ Bypass service is available and responding");
        } else {
            WP_CLI::error("❌ Bypass service is not available. Make sure it's running on $service_url");
        }

        // Test HTML fetching
        WP_CLI::log("Testing HTML fetching with: $test_url");
        $html = $bypass_service->getHtml($test_url, 2);

        if ($html) {
            WP_CLI::success("✅ Successfully fetched " . strlen($html) . " bytes of HTML");

            // Try to parse the content
            $article_data = parse_article_html($html);
            if ($article_data && !empty($article_data['title'])) {
                WP_CLI::success("✅ Successfully parsed title: " . $article_data['title']);
            } else {
                WP_CLI::warning("⚠️  HTML fetched but could not extract title");
            }
        } else {
            WP_CLI::error("❌ Failed to fetch HTML content");
        }

        // Test cookies fetching
        WP_CLI::log("Testing cookies fetching with: $test_url");
        $cookies_data = $bypass_service->getCookies($test_url, 2);

        if ($cookies_data) {
            WP_CLI::success("✅ Successfully fetched cookies");
            if (isset($cookies_data['cookies'])) {
                WP_CLI::log("Cookies found: " . count($cookies_data['cookies']));
            }
            if (isset($cookies_data['user_agent'])) {
                WP_CLI::log("User agent: " . $cookies_data['user_agent']);
            }
        } else {
            WP_CLI::warning("⚠️  Could not fetch cookies (this may be normal for some sites)");
        }

        WP_CLI::success("Bypass service test completed!");
    }

    // Register test command
    WP_CLI::add_command('publications test-bypass', 'test_bypass_service');

    /**
     * Check service status and configuration
     *
     * ## EXAMPLES
     *
     *     wp publications status
     *
     * @when after_wp_load
     */
    function check_publications_status($args, $assoc_args)
    {
        WP_CLI::log("Publications Import System Status");
        WP_CLI::log("=====================================");

        // Check Google Sheets configuration
        $sheet_link = get_field('publications_sheets_link', 'option');
        if (!empty($sheet_link)) {
            WP_CLI::success("✅ Google Sheets link configured");
            WP_CLI::log("   Sheet URL: $sheet_link");
        } else {
            WP_CLI::warning("⚠️  Google Sheets link not configured in ACF options");
        }

        // Check bypass service
        $bypass_service = new CloudflareBypasService('http://localhost:8000');
        if ($bypass_service->isAvailable()) {
            WP_CLI::success("✅ Bypass service available at http://localhost:8000");
        } else {
            WP_CLI::warning("⚠️  Bypass service not available at http://localhost:8000");
            WP_CLI::log("   Start it with: docker run -p 8000:8000 ghcr.io/sarperavci/cloudflarebypassforscraping:latest");
        }

        // Check existing publications
        $publications = get_posts([
            'post_type' => 'publication',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ]);
        WP_CLI::log("📄 Existing publications: " . count($publications));

        // Check existing publishers
        $publishers = get_terms([
            'taxonomy' => 'publisher',
            'hide_empty' => false
        ]);
        WP_CLI::log("🏢 Existing publishers: " . count($publishers));

        // Check required functions
        $required_functions = [
            'setup_google_client',
            'extract_spreadsheet_id_from_url'
        ];

        foreach ($required_functions as $func) {
            if (function_exists($func)) {
                WP_CLI::success("✅ Function $func exists");
            } else {
                WP_CLI::error("❌ Function $func missing");
            }
        }

        WP_CLI::log("=====================================");
        WP_CLI::success("Status check completed!");
    }

    // Register status command
    WP_CLI::add_command('publications status', 'check_publications_status');
}
?>