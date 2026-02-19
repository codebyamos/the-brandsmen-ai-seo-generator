<?php
/**
 * Gems Integration - Connects to Client Gems app
 * Fetches gem data and messages for business context
 */

class AI_SEO_Gems_Integration {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Hook for scheduled sync
        add_action('ai_seo_sync_gems', array($this, 'sync_gems'));
    }
    
    /**
     * Get gems from the gems app API
     */
    public function get_gems() {
        $gems_url = get_option('AI_SEO_gems_url');
        $user_email = get_option('AI_SEO_gems_email');
        
        if (!$gems_url || !$user_email) {
            return new WP_Error('gems_not_configured', 'Gems app not configured');
        }
        
        $response = wp_remote_get(
            trailingslashit($gems_url) . 'api/gems.php',
            array(
                'headers' => array(
                    'X-User-Email' => $user_email,
                ),
                'timeout' => 30,
            )
        );
        
        if (is_wp_error($response)) {
            error_log('AI SEO Gems API Error: ' . $response->get_error_message());
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $gems = json_decode($body, true);
        
        if (!is_array($gems)) {
            return new WP_Error('gems_invalid_response', 'Invalid response from gems app');
        }
        
        return $gems;
    }
    
    /**
     * Get messages for a specific gem
     */
    public function get_gem_messages($gem_id, $folder_id = null) {
        $gems_url = get_option('AI_SEO_gems_url');
        $user_email = get_option('AI_SEO_gems_email');
        
        if (!$gems_url || !$user_email) {
            return new WP_Error('gems_not_configured', 'Gems app not configured');
        }
        
        $url = trailingslashit($gems_url) . 'api/messages.php?gemId=' . urlencode($gem_id);
        if ($folder_id) {
            $url .= '&folderId=' . urlencode($folder_id);
        }
        
        $response = wp_remote_get(
            $url,
            array(
                'headers' => array(
                    'X-User-Email' => $user_email,
                ),
                'timeout' => 30,
            )
        );
        
        if (is_wp_error($response)) {
            error_log('AI SEO Gems Messages API Error: ' . $response->get_error_message());
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $messages = json_decode($body, true);
        
        if (!is_array($messages)) {
            return new WP_Error('gems_invalid_response', 'Invalid response from gems app');
        }
        
        return $messages;
    }
    
    /**
     * Find a gem by name
     */
    public function find_gem_by_name($gem_name) {
        $gems = $this->get_gems();
        
        if (is_wp_error($gems)) {
            return $gems;
        }
        
        foreach ($gems as $gem) {
            if ($gem['name'] === $gem_name) {
                return $gem;
            }
        }
        
        return new WP_Error('gem_not_found', 'Gem not found: ' . $gem_name);
    }
    
    /**
     * Find a folder within a gem
     */
    public function find_folder_by_name($gem, $folder_name) {
        if (!isset($gem['folders']) || !is_array($gem['folders'])) {
            return new WP_Error('no_folders', 'No folders in gem');
        }
        
        foreach ($gem['folders'] as $folder) {
            if ($folder['name'] === $folder_name) {
                return $folder;
            }
        }
        
        return new WP_Error('folder_not_found', 'Folder not found: ' . $folder_name);
    }
    
    /**
     * Get client intake messages (most recent first)
     */
    public function get_client_intake_messages($gem_id) {
        // Find Client Intake folder
        $gems = $this->get_gems();
        if (is_wp_error($gems)) {
            return $gems;
        }
        
        $gem = null;
        foreach ($gems as $g) {
            if ($g['id'] === $gem_id) {
                $gem = $g;
                break;
            }
        }
        
        if (!$gem) {
            return new WP_Error('gem_not_found', 'Gem not found');
        }
        
        // Find Client Intake folder
        $client_intake_folder = null;
        foreach ($gem['folders'] as $folder) {
            if (strtolower($folder['name']) === 'client intake') {
                $client_intake_folder = $folder;
                break;
            }
        }
        
        if (!$client_intake_folder) {
            return new WP_Error('client_intake_not_found', 'Client Intake folder not found in gem');
        }
        
        // Get messages from Client Intake folder
        $messages = $this->get_gem_messages($gem_id, $client_intake_folder['id']);
        
        if (is_wp_error($messages)) {
            return $messages;
        }
        
        // Sort by timestamp descending (most recent first)
        usort($messages, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });
        
        return array(
            'gem' => $gem,
            'folder' => $client_intake_folder,
            'messages' => $messages,
        );
    }
    
    /**
     * Sync gems and extract context
     */
    public function sync_gems() {
        $selected_gem_id = get_option('AI_SEO_selected_gem_id');
        
        if (!$selected_gem_id) {
            error_log('AI SEO: No gem selected for syncing');
            return new WP_Error('no_gem_selected', 'No gem selected for syncing');
        }
        
        // Get Client Intake messages
        $result = $this->get_client_intake_messages($selected_gem_id);
        
        if (is_wp_error($result)) {
            error_log('AI SEO Gems Sync Error: ' . $result->get_error_message());
            return $result;
        }
        
        // Extract context using Gemini
        $context_extractor = AI_SEO_Gems_Context::get_instance();
        $context = $context_extractor->extract_context($result);
        
        if (is_wp_error($context)) {
            error_log('AI SEO Context Extraction Error: ' . $context->get_error_message());
            return $context;
        }
        
        // Store context
        update_option('AI_SEO_gem_context_' . $selected_gem_id, array(
            'summary' => $context,
            'last_synced' => current_time('mysql'),
            'gem_id' => $selected_gem_id,
            'gem_name' => $result['gem']['name'],
        ));
        
        error_log('AI SEO: Successfully synced gem context for ' . $result['gem']['name']);
        return true;
    }
    
    /**
     * Test connection to gems app
     */
    public function test_connection() {
        $gems_url = get_option('AI_SEO_gems_url');
        $user_email = get_option('AI_SEO_gems_email');
        
        if (!$gems_url || !$user_email) {
            return array(
                'success' => false,
                'message' => 'Gems app URL and email required',
            );
        }
        
        $response = wp_remote_get(
            trailingslashit($gems_url) . 'api/gems.php',
            array(
                'headers' => array(
                    'X-User-Email' => $user_email,
                ),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $gems = json_decode($body, true);
        
        if (!is_array($gems)) {
            return array(
                'success' => false,
                'message' => 'Invalid response from gems app',
            );
        }
        
        return array(
            'success' => true,
            'message' => 'Connected! Found ' . count($gems) . ' gem(s)',
            'gems' => $gems,
        );
    }
}
