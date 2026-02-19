<?php
/**
 * Google Sheets Integration
 * 
 * Dynamic column detection - looks for headers:
 * - "Keyword" column for keywords
 * - "Used in URL?" or "Used" column for marking as used
 * - "URL" column for the article URL
 */

class AI_SEO_Google_Sheets {
    
    private static $instance = null;
    private $sheets_id;
    private $service;
    private $column_map = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->sheets_id = get_option('AI_SEO_google_sheets_id', '');
        $this->init_service();
    }
    
    /**
     * Initialize Google Sheets service
     */
    private function init_service() {
        if (!class_exists('Google_Client')) {
            return;
        }
        
        if (!class_exists('Google_Service_Sheets')) {
            return;
        }
        
        $credentials_path = get_option('AI_SEO_google_credentials_path', '');
        if (empty($credentials_path) || !file_exists($credentials_path)) {
            return;
        }
        
        try {
            $client = new Google_Client();
            $client->setApplicationName('AI SEO Generator');
            $client->setScopes(['https://www.googleapis.com/auth/spreadsheets']);
            $client->setAuthConfig($credentials_path);
            $client->setAccessType('offline');
            
            $this->service = new Google_Service_Sheets($client);
        } catch (Exception $e) {
            error_log('Google Sheets initialization error: ' . $e->getMessage());
        }
    }
    
    /**
     * Detect column positions from header row
     * Returns array with 'keyword', 'used', 'url' column letters
     */
    private function detect_columns() {
        if ($this->column_map !== null) {
            return $this->column_map;
        }
        
        if (!$this->service || empty($this->sheets_id)) {
            return false;
        }
        
        try {
            // Fetch first row to detect headers (get columns A through Z)
            $response = $this->service->spreadsheets_values->get($this->sheets_id, 'A1:Z1');
            $headers = $response->getValues();
            
            if (empty($headers) || empty($headers[0])) {
                return false;
            }
            
            $this->column_map = array(
                'keyword_col' => null,
                'keyword_index' => null,
                'used_col' => null,
                'used_index' => null,
                'url_col' => null,
                'url_index' => null,
                'total_columns' => count($headers[0])
            );
            
            foreach ($headers[0] as $index => $header) {
                $header_lower = strtolower(trim($header));
                $col_letter = $this->index_to_column($index);
                
                // Detect Keyword column
                if ($header_lower === 'keyword' || $header_lower === 'keywords') {
                    $this->column_map['keyword_col'] = $col_letter;
                    $this->column_map['keyword_index'] = $index;
                }
                
                // Detect Used column (various possible names)
                if (strpos($header_lower, 'used') !== false || $header_lower === 'status') {
                    $this->column_map['used_col'] = $col_letter;
                    $this->column_map['used_index'] = $index;
                }
                
                // Detect URL column
                if ($header_lower === 'url' || $header_lower === 'article url' || $header_lower === 'post url' || $header_lower === 'link') {
                    $this->column_map['url_col'] = $col_letter;
                    $this->column_map['url_index'] = $index;
                }
            }
            
            return $this->column_map;
            
        } catch (Exception $e) {
            error_log('Google Sheets column detection error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Convert column index to letter (0 = A, 1 = B, etc.)
     */
    private function index_to_column($index) {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index = floor($index / 26) - 1;
        }
        return $letter;
    }
    
    /**
     * Fetch keywords from Google Sheets (only unused ones)
     * Returns array with keyword and row number for updating later
     */
    public function fetch_keywords($only_unused = true, $limit = 10) {
        if (!$this->service || empty($this->sheets_id)) {
            return new WP_Error('sheets_not_configured', __('Google Sheets not properly configured', 'ai-seo-generator'));
        }
        
        // Detect columns first
        $columns = $this->detect_columns();
        if (!$columns || $columns['keyword_index'] === null) {
            return new WP_Error('no_keyword_column', __('Could not find "Keyword" column in the sheet header row', 'ai-seo-generator'));
        }
        
        try {
            // Fetch all data starting from row 2 (after headers)
            $last_col = $this->index_to_column($columns['total_columns'] - 1);
            $range = 'A2:' . $last_col;
            $response = $this->service->spreadsheets_values->get($this->sheets_id, $range);
            $values = $response->getValues();
            
            if (empty($values)) {
                return array();
            }
            
            $keywords = array();
            $seen_keywords = array();
            $row_number = 2; // Starting from row 2 (after header)
            
            foreach ($values as $row) {
                $keyword = isset($row[$columns['keyword_index']]) ? trim($row[$columns['keyword_index']]) : '';
                
                // Check "used" column if it exists
                $used = '';
                if ($columns['used_index'] !== null && isset($row[$columns['used_index']])) {
                    $used = strtolower(trim($row[$columns['used_index']]));
                }
                
                // Skip empty keywords
                if (empty($keyword)) {
                    $row_number++;
                    continue;
                }
                
                // If only_unused is true, skip rows where Used column contains "yes"
                if ($only_unused && strpos($used, 'yes') !== false) {
                    $row_number++;
                    continue;
                }
                
                // Skip duplicate keywords within the same fetch (case-insensitive)
                $keyword_lower = strtolower($keyword);
                if (in_array($keyword_lower, $seen_keywords)) {
                    $row_number++;
                    continue;
                }
                $seen_keywords[] = $keyword_lower;
                
                $keywords[] = array(
                    'keyword' => $keyword,
                    'row' => $row_number
                );
                
                // Apply limit
                if (count($keywords) >= $limit) {
                    break;
                }
                
                $row_number++;
            }
            
            return $keywords;
        } catch (Exception $e) {
            return new WP_Error('sheets_fetch_error', $e->getMessage());
        }
    }
    
    /**
     * Mark keyword as used and add the article URL
     * Dynamically finds the correct columns
     */
    public function mark_as_used($row, $post_url) {
        if (!$this->service || empty($this->sheets_id)) {
            return false;
        }
        
        // Detect columns
        $columns = $this->detect_columns();
        if (!$columns) {
            error_log('Google Sheets: Could not detect columns');
            return false;
        }
        
        try {
            // Update "Used" column if it exists
            if ($columns['used_col'] !== null) {
                $used_range = $columns['used_col'] . $row;
                $used_body = new Google_Service_Sheets_ValueRange(array(
                    'values' => array(array('Yes'))
                ));
                $this->service->spreadsheets_values->update(
                    $this->sheets_id,
                    $used_range,
                    $used_body,
                    array('valueInputOption' => 'RAW')
                );
            }
            
            // Update "URL" column if it exists
            if ($columns['url_col'] !== null) {
                $url_range = $columns['url_col'] . $row;
                $url_body = new Google_Service_Sheets_ValueRange(array(
                    'values' => array(array($post_url))
                ));
                $this->service->spreadsheets_values->update(
                    $this->sheets_id,
                    $url_range,
                    $url_body,
                    array('valueInputOption' => 'RAW')
                );
            }
            
            // Set background color to #b6d7a8 (light green)
            $this->set_row_color($row, 0.714, 0.843, 0.659, $columns['total_columns']);
            
            return true;
        } catch (Exception $e) {
            error_log('Google Sheets update error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Set background color for a row
     */
    private function set_row_color($row, $red, $green, $blue, $num_columns = 10) {
        if (!$this->service || empty($this->sheets_id)) {
            return false;
        }
        
        try {
            // Get sheet ID (first sheet)
            $spreadsheet = $this->service->spreadsheets->get($this->sheets_id);
            $sheets = $spreadsheet->getSheets();
            $sheet_id = $sheets[0]->getProperties()->getSheetId();
            
            $requests = array(
                new Google_Service_Sheets_Request(array(
                    'repeatCell' => array(
                        'range' => array(
                            'sheetId' => $sheet_id,
                            'startRowIndex' => $row - 1, // 0-indexed
                            'endRowIndex' => $row,
                            'startColumnIndex' => 0,
                            'endColumnIndex' => $num_columns
                        ),
                        'cell' => array(
                            'userEnteredFormat' => array(
                                'backgroundColor' => array(
                                    'red' => $red,
                                    'green' => $green,
                                    'blue' => $blue
                                )
                            )
                        ),
                        'fields' => 'userEnteredFormat.backgroundColor'
                    )
                ))
            );
            
            $batchUpdateRequest = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(array(
                'requests' => $requests
            ));
            
            $this->service->spreadsheets->batchUpdate($this->sheets_id, $batchUpdateRequest);
            
            return true;
        } catch (Exception $e) {
            error_log('Google Sheets color update error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Legacy method - Update status in Google Sheets
     * Kept for backward compatibility
     */
    public function update_status($row, $status, $post_url = '') {
        if ($status === 'completed' || $status === 'yes') {
            return $this->mark_as_used($row, $post_url);
        }
        return false;
    }
    
    /**
     * Test connection to Google Sheets
     */
    public function test_connection() {
        $debug = array();
        
        // Check if Google Client library exists
        if (!class_exists('Google_Client')) {
            return array(
                'success' => false,
                'message' => __('Google Client library not installed. Run: composer require google/apiclient', 'ai-seo-generator'),
                'debug' => 'Google_Client class not found'
            );
        }
        $debug[] = 'Google_Client class exists';
        
        // Check credentials path
        $credentials_path = get_option('AI_SEO_google_credentials_path', '');
        $debug[] = 'Credentials path from settings: ' . $credentials_path;
        
        if (empty($credentials_path)) {
            return array(
                'success' => false,
                'message' => __('Credentials file path is empty', 'ai-seo-generator'),
                'debug' => implode("\n", $debug)
            );
        }
        
        // Check if it's a URL (not allowed)
        if (filter_var($credentials_path, FILTER_VALIDATE_URL)) {
            return array(
                'success' => false,
                'message' => __('Credentials must be a server file path, not a URL. Download the JSON file and upload it to your server.', 'ai-seo-generator'),
                'debug' => implode("\n", $debug)
            );
        }
        
        // Check if file exists
        if (!file_exists($credentials_path)) {
            return array(
                'success' => false,
                'message' => sprintf(__('Credentials file not found at: %s', 'ai-seo-generator'), $credentials_path),
                'debug' => implode("\n", $debug)
            );
        }
        $debug[] = 'Credentials file exists';
        
        // Check if file is readable
        if (!is_readable($credentials_path)) {
            return array(
                'success' => false,
                'message' => __('Credentials file exists but is not readable. Check file permissions.', 'ai-seo-generator'),
                'debug' => implode("\n", $debug)
            );
        }
        $debug[] = 'Credentials file is readable';
        
        // Check if it's valid JSON
        $json_content = file_get_contents($credentials_path);
        $json_data = json_decode($json_content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'message' => __('Credentials file is not valid JSON: ', 'ai-seo-generator') . json_last_error_msg(),
                'debug' => implode("\n", $debug)
            );
        }
        $debug[] = 'Credentials file is valid JSON';
        
        // Check for required fields in the JSON
        if (!isset($json_data['client_email'])) {
            return array(
                'success' => false,
                'message' => __('Credentials file missing client_email field. Make sure this is a service account JSON file.', 'ai-seo-generator'),
                'debug' => implode("\n", $debug)
            );
        }
        $debug[] = 'Service account email: ' . $json_data['client_email'];
        
        // Check sheets ID
        $sheets_id = get_option('AI_SEO_google_sheets_id', '');
        $debug[] = 'Sheets ID from settings: ' . $sheets_id;
        
        if (empty($sheets_id)) {
            return array(
                'success' => false,
                'message' => __('Spreadsheet ID is empty', 'ai-seo-generator'),
                'debug' => implode("\n", $debug)
            );
        }
        
        // Extract ID if full URL was provided
        if (strpos($sheets_id, 'docs.google.com') !== false) {
            preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $sheets_id, $matches);
            if (isset($matches[1])) {
                $sheets_id = $matches[1];
                $debug[] = 'Extracted Sheets ID from URL: ' . $sheets_id;
            } else {
                return array(
                    'success' => false,
                    'message' => __('Could not extract Spreadsheet ID from URL. Please enter just the ID.', 'ai-seo-generator'),
                    'debug' => implode("\n", $debug)
                );
            }
        }
        
        // Try to initialize the client
        try {
            $client = new Google_Client();
            $client->setApplicationName('AI SEO Generator');
            $client->setScopes(['https://www.googleapis.com/auth/spreadsheets']);
            $client->setAuthConfig($credentials_path);
            $client->setAccessType('offline');
            $debug[] = 'Google Client initialized';
            
            $service = new Google_Service_Sheets($client);
            $debug[] = 'Google Sheets service created';
            
            // Try to access the spreadsheet
            $response = $service->spreadsheets->get($sheets_id);
            $title = $response->getProperties()->getTitle();
            $debug[] = 'Successfully connected to spreadsheet: ' . $title;
            
            // Detect columns and show them in debug
            $this->sheets_id = $sheets_id;
            $this->service = $service;
            $columns = $this->detect_columns();
            if ($columns) {
                $debug[] = 'Detected columns:';
                $debug[] = '  - Keyword column: ' . ($columns['keyword_col'] ?? 'NOT FOUND');
                $debug[] = '  - Used column: ' . ($columns['used_col'] ?? 'NOT FOUND');
                $debug[] = '  - URL column: ' . ($columns['url_col'] ?? 'NOT FOUND');
            }
            
            return array(
                'success' => true,
                'message' => sprintf(__('✓ Connected to: %s', 'ai-seo-generator'), $title),
                'title' => $title,
                'debug' => implode("\n", $debug),
                'service_account' => $json_data['client_email']
            );
            
        } catch (Exception $e) {
            $debug[] = 'Exception: ' . $e->getMessage();
            return array(
                'success' => false,
                'message' => $e->getMessage(),
                'debug' => implode("\n", $debug)
            );
        }
    }
    
    /**
     * Get keywords preview without marking as used
     */
    public function preview_keywords($only_unused = true, $limit = 10) {
        return $this->fetch_keywords($only_unused, $limit);
    }
    
    /**
     * Test marking a row - marks a specific row as used with test URL
     * Used for testing the sheet update functionality
     */
    public function test_mark_row($row_number = null) {
        if (!$this->service || empty($this->sheets_id)) {
            return array(
                'success' => false,
                'message' => __('Google Sheets not configured', 'ai-seo-generator')
            );
        }
        
        // Detect columns first
        $columns = $this->detect_columns();
        
        // If no row specified, find the first unused row
        if ($row_number === null) {
            $keywords = $this->fetch_keywords(true, 1);
            if (is_wp_error($keywords)) {
                return array(
                    'success' => false,
                    'message' => $keywords->get_error_message()
                );
            }
            if (empty($keywords)) {
                return array(
                    'success' => false,
                    'message' => __('No unused keywords found in the sheet', 'ai-seo-generator')
                );
            }
            $row_number = $keywords[0]['row'];
            $keyword = $keywords[0]['keyword'];
        } else {
            $keyword = 'Row ' . $row_number;
        }
        
        // Test URL
        $test_url = home_url('/test-article-' . time() . '/');
        
        // Try to mark the row
        $result = $this->mark_as_used($row_number, $test_url);
        
        if ($result) {
            $used_col = $columns['used_col'] ?? 'Used';
            $url_col = $columns['url_col'] ?? 'URL';
            return array(
                'success' => true,
                'message' => sprintf(
                    __('✓ Successfully updated row %d ("%s"). Check your Google Sheet - the row should now be green with "Yes" in column %s and a test URL in column %s.', 'ai-seo-generator'),
                    $row_number,
                    $keyword,
                    $used_col,
                    $url_col
                ),
                'row' => $row_number,
                'keyword' => $keyword,
                'test_url' => $test_url
            );
        } else {
            return array(
                'success' => false,
                'message' => __('Failed to update the row. Check error logs for details.', 'ai-seo-generator')
            );
        }
    }
}
