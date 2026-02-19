<?php
/**
 * Gems Context Extractor - Processes gem data to extract business context
 * Uses Gemini AI to summarize conversations and documents
 */

class AI_SEO_Gems_Context {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {}
    
    /**
     * Extract business context from gem messages
     */
    public function extract_context($gem_data) {
        if (!is_array($gem_data)) {
            return new WP_Error('invalid_gem_data', 'Invalid gem data format');
        }
        
        $messages = isset($gem_data['messages']) ? $gem_data['messages'] : array();
        $gem_name = isset($gem_data['gem']['name']) ? $gem_data['gem']['name'] : 'Unknown Gem';
        
        if (empty($messages)) {
            return new WP_Error('no_messages', 'No messages found in Client Intake folder for ' . $gem_name);
        }
        
        // Build conversation text
        $conversation = $this->build_conversation_text($messages);
        
        if (empty($conversation)) {
            return new WP_Error('empty_conversation', 'Conversation text is empty');
        }
        
        // Build prompt for Gemini
        $prompt = $this->build_extraction_prompt($gem_name, $conversation);
        
        // Use Gemini to extract context
        $gemini = AI_SEO_Gemini_API::get_instance();
        if (!$gemini) {
            return new WP_Error('gemini_error', 'Failed to initialize Gemini API');
        }
        
        $response = $gemini->send_message($prompt);
        
        if (is_wp_error($response)) {
            error_log('Gemini send_message error: ' . $response->get_error_message());
            return $response;
        }
        
        if (empty($response)) {
            return new WP_Error('empty_response', 'Gemini API returned empty response');
        }
        
        return $response;
    }
    
    /**
     * Build conversation text from messages
     */
    private function build_conversation_text($messages) {
        $text = '';
        
        foreach ($messages as $msg) {
            $role = strtoupper($msg['role']);
            $content = $msg['text'] ?? '';
            
            // Add attachments info if available
            if (!empty($msg['attachments'])) {
                $content .= "\n[Attachments: " . implode(', ', array_map(function($a) {
                    return $a['name'] ?? 'Document';
                }, $msg['attachments'])) . "]";
            }
            
            $text .= "$role: $content\n\n";
        }
        
        return $text;
    }
    
    /**
     * Build extraction prompt for Gemini
     */
    private function build_extraction_prompt($gem_name, $conversation) {
        return <<<PROMPT
You are a business analyst. Below is a client intake conversation for "$gem_name". 

Extract a concise business summary (2-3 paragraphs maximum) that includes:
1. Business type and industry
2. Main services/products offered
3. Target audience/customer base
4. Unique value proposition or competitive advantage
5. Key pain points the business solves
6. Any specific specialties or unique details mentioned

The summary should be clear, professional, and suitable for a blog writer to use when creating content for this business.

CLIENT INTAKE CONVERSATION:
---
$conversation
---

Provide ONLY the summary, no additional commentary.
PROMPT;
    }
}
