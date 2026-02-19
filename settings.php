<?php
/**
 * Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Save settings
if (isset($_POST['ai_seo_save_settings']) && wp_verify_nonce($_POST['_wpnonce'], 'ai_seo_settings')) {
    // API Keys
    update_option('AI_SEO_gemini_api_key', sanitize_text_field(isset($_POST['gemini_api_key']) ? $_POST['gemini_api_key'] : ''));
    update_option('AI_SEO_wordpress_api_key', sanitize_text_field(isset($_POST['wordpress_api_key']) ? $_POST['wordpress_api_key'] : ''));
    update_option('AI_SEO_openai_api_key', sanitize_text_field(isset($_POST['openai_api_key']) ? $_POST['openai_api_key'] : ''));
    update_option('AI_SEO_anthropic_api_key', sanitize_text_field(isset($_POST['anthropic_api_key']) ? $_POST['anthropic_api_key'] : ''));
    
    // Integrations
    update_option('AI_SEO_google_sheets_enabled', isset($_POST['google_sheets_enabled']));
    update_option('AI_SEO_google_sheets_id', sanitize_text_field(isset($_POST['google_sheets_id']) ? $_POST['google_sheets_id'] : ''));
    update_option('AI_SEO_google_credentials_path', sanitize_text_field(isset($_POST['google_credentials_path']) ? $_POST['google_credentials_path'] : ''));
    
    // Notifications
    update_option('AI_SEO_email_notifications', isset($_POST['email_notifications']));
    update_option('AI_SEO_notification_email', sanitize_email(isset($_POST['notification_email']) ? $_POST['notification_email'] : ''));
    
    // Content Settings
    update_option('AI_SEO_default_post_status', sanitize_text_field(isset($_POST['default_post_status']) ? $_POST['default_post_status'] : 'draft'));
    update_option('AI_SEO_include_tables', isset($_POST['include_tables']));
    update_option('AI_SEO_internal_links', absint(isset($_POST['internal_links']) ? $_POST['internal_links'] : 2));
    update_option('AI_SEO_external_links', absint(isset($_POST['external_links']) ? $_POST['external_links'] : 2));
    
    // Gems Integration
    update_option('AI_SEO_gems_url', esc_url_raw(isset($_POST['gems_url']) ? $_POST['gems_url'] : ''));
    update_option('AI_SEO_gems_email', sanitize_email(isset($_POST['gems_email']) ? $_POST['gems_email'] : ''));
    update_option('AI_SEO_selected_gem_id', sanitize_text_field(isset($_POST['selected_gem_id']) ? $_POST['selected_gem_id'] : ''));
    update_option('AI_SEO_gems_sync_frequency', sanitize_text_field(isset($_POST['gems_sync_frequency']) ? $_POST['gems_sync_frequency'] : 'weekly'));
    
    add_settings_error('ai_seo', 'settings_saved', __('Settings saved successfully', 'ai-seo-generator'), 'success');
}

$settings = AI_SEO_Settings::get_instance()->get_all_settings();
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <?php settings_errors('ai_seo'); ?>
    
    <h2 class="nav-tab-wrapper">
        <a href="#api-keys" class="nav-tab nav-tab-active"><?php _e('API Keys', 'ai-seo-generator'); ?></a>
        <a href="#integrations" class="nav-tab"><?php _e('Integrations', 'ai-seo-generator'); ?></a>
        <a href="#gems" class="nav-tab"><?php _e('Client Gems', 'ai-seo-generator'); ?></a>
        <a href="#content" class="nav-tab"><?php _e('Content Settings', 'ai-seo-generator'); ?></a>
        <a href="#notifications" class="nav-tab"><?php _e('Notifications', 'ai-seo-generator'); ?></a>
    </h2>
    
    <form method="post" action="">
        <?php wp_nonce_field('ai_seo_settings'); ?>
        
        <div class="ai-seo-settings-grid">
            <!-- API Keys Section -->
            <div id="api-keys-section" class="ai-seo-settings-section">
                <div class="ai-seo-card">
                    <h2><?php _e('API Keys & Credentials', 'ai-seo-generator'); ?></h2>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php _e('Configure all API keys and authentication credentials needed for the plugin to function.', 'ai-seo-generator'); ?>
                    </p>
                    
                    <table class="form-table">
                        <!-- Gemini API Key -->
                        <tr>
                            <th scope="row">
                                <label for="gemini_api_key">
                                    <?php _e('Google Gemini API Key', 'ai-seo-generator'); ?>
                                    <span class="required" style="color: #dc3232;">*</span>
                                </label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="gemini_api_key" 
                                       name="gemini_api_key" 
                                       value="<?php echo esc_attr($settings['gemini_api_key']); ?>" 
                                       class="large-text"
                                       placeholder="AIzaSy...">
                                <p class="description">
                                    <?php _e('Required for content and image generation.', 'ai-seo-generator'); ?>
                                    <a href="https://aistudio.google.com/app/apikey" target="_blank"><?php _e('Get API Key →', 'ai-seo-generator'); ?></a>
                                </p>
                                <p>
                                    <button type="button" id="test-gemini" class="button"><?php _e('Test Connection', 'ai-seo-generator'); ?></button>
                                    <span id="gemini-test-result"></span>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <td colspan="2"><hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;"></td>
                        </tr>
                        
                        <!-- WordPress API (if needed for external access) -->
                        <tr>
                            <th scope="row">
                                <label for="wordpress_api_key"><?php _e('WordPress API Key', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="wordpress_api_key" 
                                       name="wordpress_api_key" 
                                       value="<?php echo esc_attr(get_option('AI_SEO_wordpress_api_key', '')); ?>" 
                                       class="large-text"
                                       placeholder="Optional - for external API access">
                                <p class="description">
                                    <?php _e('Optional: Use this for external API access to trigger content generation.', 'ai-seo-generator'); ?>
                                </p>
                                <p>
                                    <button type="button" id="generate-api-key" class="button"><?php _e('Generate New Key', 'ai-seo-generator'); ?></button>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <td colspan="2"><hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;"></td>
                        </tr>
                        
                        <!-- OpenAI API Key (for future expansion) -->
                        <tr>
                            <th scope="row">
                                <label for="openai_api_key"><?php _e('OpenAI API Key', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="openai_api_key" 
                                       name="openai_api_key" 
                                       value="<?php echo esc_attr(get_option('AI_SEO_openai_api_key', '')); ?>" 
                                       class="large-text"
                                       placeholder="sk-...">
                                <p class="description">
                                    <?php _e('Optional: Alternative AI provider for content generation.', 'ai-seo-generator'); ?>
                                    <a href="https://platform.openai.com/api-keys" target="_blank"><?php _e('Get API Key →', 'ai-seo-generator'); ?></a>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <td colspan="2"><hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;"></td>
                        </tr>
                        
                        <!-- Anthropic API Key (for future expansion) -->
                        <tr>
                            <th scope="row">
                                <label for="anthropic_api_key"><?php _e('Anthropic API Key', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="anthropic_api_key" 
                                       name="anthropic_api_key" 
                                       value="<?php echo esc_attr(get_option('AI_SEO_anthropic_api_key', '')); ?>" 
                                       class="large-text"
                                       placeholder="sk-ant-...">
                                <p class="description">
                                    <?php _e('Optional: Use Claude for content generation.', 'ai-seo-generator'); ?>
                                    <a href="https://console.anthropic.com/settings/keys" target="_blank"><?php _e('Get API Key →', 'ai-seo-generator'); ?></a>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <div class="notice notice-info inline" style="margin-top: 20px;">
                        <p>
                            <strong><?php _e('API Key Security:', 'ai-seo-generator'); ?></strong>
                            <?php _e('All API keys are stored securely in your WordPress database. Never share these keys publicly.', 'ai-seo-generator'); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Integrations Section -->
            <div id="integrations-section" class="ai-seo-settings-section" style="display: none;">
            
                <!-- Google Sheets Settings -->
                <div class="ai-seo-card">
                    <h2><?php _e('Google Sheets Integration', 'ai-seo-generator'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="google_sheets_enabled"><?php _e('Enable Google Sheets', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       id="google_sheets_enabled" 
                                       name="google_sheets_enabled" 
                                       value="1" 
                                       <?php checked($settings['google_sheets_enabled']); ?>>
                                <?php _e('Enable Google Sheets integration', 'ai-seo-generator'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="google_sheets_id"><?php _e('Spreadsheet ID', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="google_sheets_id" 
                                   name="google_sheets_id" 
                                   value="<?php echo esc_attr($settings['google_sheets_id']); ?>" 
                                   class="regular-text">
                            <p class="description">
                                <?php _e('Found in the spreadsheet URL: docs.google.com/spreadsheets/d/[SPREADSHEET_ID]', 'ai-seo-generator'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="google_credentials_path">
                                <?php _e('Credentials File Path', 'ai-seo-generator'); ?>
                                <button type="button" id="show-credentials-help" class="button button-link" style="margin-left: 5px; text-decoration: none;" title="<?php _e('How to get credentials', 'ai-seo-generator'); ?>">
                                    <span class="dashicons dashicons-editor-help" style="font-size: 18px;"></span>
                                </button>
                            </label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="google_credentials_path" 
                                   name="google_credentials_path" 
                                   value="<?php echo esc_attr($settings['google_credentials_path']); ?>" 
                                   class="regular-text"
                                   placeholder="/home/username/credentials.json">
                            <p class="description">
                                <?php _e('Full server path to your Google service account JSON file', 'ai-seo-generator'); ?>
                            </p>
                            <div class="notice notice-info inline" style="margin: 10px 0; padding: 10px;">
                                <strong><?php _e('Important:', 'ai-seo-generator'); ?></strong>
                                <?php _e('You must share your Google Sheet with the service account email: <code>the-brandsmen-website@the-brandsmen-website.iam.gserviceaccount.com</code> — Give it "Editor" access.', 'ai-seo-generator'); ?>
                            </div>
                            <p>
                                <button type="button" id="test-sheets" class="button"><?php _e('Test Connection', 'ai-seo-generator'); ?></button>
                                <button type="button" id="test-sheet-update" class="button" style="margin-left: 10px;"><?php _e('Test Sheet Update', 'ai-seo-generator'); ?></button>
                                <span id="sheets-test-result"></span>
                            </p>
                            <p class="description" style="margin-top: 5px;">
                                <?php _e('<strong>Test Sheet Update</strong> will mark the first unused keyword row with "Yes" and a test URL, and color it green (#b6d7a8).', 'ai-seo-generator'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                </div>
                
                <!-- Credentials Help Modal -->
                <div id="credentials-help-modal" style="display: none;">
                    <div class="ai-seo-modal-overlay"></div>
                    <div class="ai-seo-modal-content">
                        <button type="button" class="ai-seo-modal-close">&times;</button>
                        <h2><?php _e('How to Get Google Service Account Credentials', 'ai-seo-generator'); ?></h2>
                        
                        <div class="ai-seo-modal-body">
                            <h3><?php _e('Step 1: Create a Google Cloud Project', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('Go to <a href="https://console.cloud.google.com/" target="_blank">Google Cloud Console</a>', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Click "Select a project" → "New Project"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Enter a project name and click "Create"', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <h3><?php _e('Step 2: Enable Google Sheets API', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('In your project, go to "APIs & Services" → "Library"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Search for "Google Sheets API"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Click on it and press "Enable"', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <h3><?php _e('Step 3: Create Service Account', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('Go to "APIs & Services" → "Credentials"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Click "Create Credentials" → "Service Account"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Enter a name (e.g., "AI SEO Generator") and click "Create"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Skip the optional steps and click "Done"', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <h3><?php _e('Step 4: Download Credentials JSON', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('Click on your newly created service account', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Go to the "Keys" tab', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Click "Add Key" → "Create new key"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Select "JSON" and click "Create"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('The JSON file will download automatically', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <h3><?php _e('Step 5: Upload to Server', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('Upload the JSON file to your server (preferably outside the public_html folder for security)', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Enter the full server path in the field above (e.g., <code>/home/username/credentials.json</code>)', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <h3 style="color: #d63638;"><?php _e('Step 6: Share Your Google Sheet (Required!)', 'ai-seo-generator'); ?></h3>
                            <ol>
                                <li><?php _e('Open your downloaded JSON file and find the <code>client_email</code> field', 'ai-seo-generator'); ?></li>
                                <li><?php _e('It looks like: <code>your-service@your-project.iam.gserviceaccount.com</code>', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Open your Google Sheet and click "Share"', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Paste the service account email and give it <strong>Editor</strong> access', 'ai-seo-generator'); ?></li>
                                <li><?php _e('Click "Send" (ignore the warning about sharing outside organization)', 'ai-seo-generator'); ?></li>
                            </ol>
                            
                            <div class="notice notice-warning inline" style="margin-top: 15px;">
                                <p><strong><?php _e('Without sharing the sheet, the connection will fail!', 'ai-seo-generator'); ?></strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Client Gems Integration Section -->
            <div id="gems-section" class="ai-seo-settings-section" style="display: none;">
                <div class="ai-seo-card">
                    <h2><?php _e('Client Gems Connection', 'ai-seo-generator'); ?></h2>
                    <p class="description"><?php _e('Connect to your Client Gems app to automatically sync business context for article generation.', 'ai-seo-generator'); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="gems_url"><?php _e('Gems App URL', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <input type="url" 
                                       id="gems_url" 
                                       name="gems_url" 
                                       value="<?php echo esc_url(get_option('AI_SEO_gems_url')); ?>" 
                                       placeholder="https://example.com/gems" 
                                       class="regular-text">
                                <p class="description"><?php _e('Enter the full URL to your Client Gems app', 'ai-seo-generator'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="gems_email"><?php _e('User Email', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <input type="email" 
                                       id="gems_email" 
                                       name="gems_email" 
                                       value="<?php echo esc_attr(get_option('AI_SEO_gems_email')); ?>" 
                                       placeholder="user@example.com" 
                                       class="regular-text">
                                <p class="description"><?php _e('Email associated with your Gems app account', 'ai-seo-generator'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Connection Status', 'ai-seo-generator'); ?>
                            </th>
                            <td>
                                <button type="button" id="test-gems-connection" class="button">
                                    <?php _e('Test Connection', 'ai-seo-generator'); ?>
                                </button>
                                <div id="gems-test-result" style="margin-top: 10px;"></div>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="ai-seo-card">
                    <h2><?php _e('Select Gem', 'ai-seo-generator'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="selected_gem_id"><?php _e('Gem for Article Context', 'ai-seo-generator'); ?></label>
                            </th>
                            <td>
                                <select id="selected_gem_id" name="selected_gem_id" class="regular-text">
                                    <option value=""><?php _e('-- Select a Gem --', 'ai-seo-generator'); ?></option>
                                    <?php 
                                    $selected_gem_id = get_option('AI_SEO_selected_gem_id');
                                    $gems_integration = AI_SEO_Gems_Integration::get_instance();
                                    $gems = $gems_integration->get_gems();
                                    
                                    if (!is_wp_error($gems)) {
                                        foreach ($gems as $gem) {
                                            echo '<option value="' . esc_attr($gem['id']) . '" ' . selected($selected_gem_id, $gem['id']) . '>' . esc_html($gem['name']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                                <p class="description"><?php _e('The plugin will read the "Client Intake" folder from this gem and use it to generate article context.', 'ai-seo-generator'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php _e('Sync Frequency', 'ai-seo-generator'); ?>
                            </th>
                            <td>
                                <select id="gems_sync_frequency" name="gems_sync_frequency" class="regular-text">
                                    <option value="weekly" <?php selected(get_option('AI_SEO_gems_sync_frequency'), 'weekly'); ?>><?php _e('Weekly', 'ai-seo-generator'); ?></option>
                                    <option value="monthly" <?php selected(get_option('AI_SEO_gems_sync_frequency'), 'monthly'); ?>><?php _e('Monthly', 'ai-seo-generator'); ?></option>
                                </select>
                                <p class="description"><?php _e('How often to sync your gem context', 'ai-seo-generator'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="ai-seo-card">
                    <h2><?php _e('Current Context', 'ai-seo-generator'); ?></h2>
                    <?php 
                    $gem_context = get_option('AI_SEO_gem_context_' . get_option('AI_SEO_selected_gem_id'));
                    if ($gem_context) {
                        echo '<p><strong>' . esc_html($gem_context['gem_name']) . '</strong></p>';
                        echo '<p class="description">' . sprintf(__('Last synced: %s', 'ai-seo-generator'), esc_html($gem_context['last_synced'])) . '</p>';
                        echo '<div style="background: #f5f5f5; padding: 15px; border-radius: 4px; margin-top: 10px;">';
                        echo '<p>' . wp_kses_post(wpautop($gem_context['summary'])) . '</p>';
                        echo '</div>';
                    } else {
                        echo '<p class="description">' . _e('No context synced yet. Save your settings and click "Sync Now" to fetch context from your gem.', 'ai-seo-generator') . '</p>';
                    }
                    ?>
                    <p style="margin-top: 15px;">
                        <button type="button" id="sync-gems-now" class="button button-secondary">
                            <?php _e('Sync Now', 'ai-seo-generator'); ?>
                        </button>
                        <span id="sync-gems-result" style="margin-left: 10px; display: none;"></span>
                    </p>
                </div>
            </div>
            
            <!-- Notifications Section -->
            <div id="notifications-section" class="ai-seo-settings-section" style="display: none;">
                <!-- Email Settings -->
                <div class="ai-seo-card">
                <h2><?php _e('Email Notifications', 'ai-seo-generator'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="email_notifications"><?php _e('Enable Notifications', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       id="email_notifications" 
                                       name="email_notifications" 
                                       value="1" 
                                       <?php checked($settings['email_notifications']); ?>>
                                <?php _e('Send email notifications', 'ai-seo-generator'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="notification_email"><?php _e('Notification Email', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <input type="email" 
                                   id="notification_email" 
                                   name="notification_email" 
                                   value="<?php echo esc_attr($settings['notification_email']); ?>" 
                                   class="regular-text">
                            <p class="description"><?php _e('Email address where notifications will be sent.', 'ai-seo-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label><?php _e('Test Email', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <button type="button" id="test-email-btn" class="button">
                                <span class="dashicons dashicons-email" style="vertical-align: middle;"></span>
                                <?php _e('Send Test Email', 'ai-seo-generator'); ?>
                            </button>
                            <span id="test-email-result" style="margin-left: 10px;"></span>
                            <p class="description"><?php _e('Send a test email to verify your email configuration is working correctly.', 'ai-seo-generator'); ?></p>
                        </td>
                    </tr>
                </table>
                </div>
            </div>
            
            <!-- Content Section -->
            <div id="content-section" class="ai-seo-settings-section" style="display: none;">
                <!-- Content Settings -->
                <div class="ai-seo-card">
            
            <!-- Content Settings -->
            <div class="ai-seo-card">
                <h2><?php _e('Content Generation Settings', 'ai-seo-generator'); ?></h2>
                <p class="description" style="margin-bottom: 20px;">
                    <?php _e('Business context is now automatically pulled from your Client Gems integration. See the "Client Gems" tab to manage your gem context.', 'ai-seo-generator'); ?>
                </p>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="default_post_status"><?php _e('Default Post Status', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <select id="default_post_status" name="default_post_status">
                                <option value="draft" <?php selected($settings['default_post_status'], 'draft'); ?>><?php _e('Draft', 'ai-seo-generator'); ?></option>
                                <option value="pending" <?php selected($settings['default_post_status'], 'pending'); ?>><?php _e('Pending Review', 'ai-seo-generator'); ?></option>
                                <option value="publish" <?php selected($settings['default_post_status'], 'publish'); ?>><?php _e('Published', 'ai-seo-generator'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="include_tables"><?php _e('Include Tables', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       id="include_tables" 
                                       name="include_tables" 
                                       value="1" 
                                       <?php checked($settings['include_tables']); ?>>
                                <?php _e('Include HTML tables in generated content', 'ai-seo-generator'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="internal_links"><?php _e('Internal Links', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <input type="number" 
                                   id="internal_links" 
                                   name="internal_links" 
                                   value="<?php echo esc_attr($settings['internal_links']); ?>" 
                                   min="0" 
                                   max="10" 
                                   class="small-text">
                            <p class="description"><?php _e('Number of internal links to add', 'ai-seo-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="external_links"><?php _e('External Links', 'ai-seo-generator'); ?></label>
                        </th>
                        <td>
                            <input type="number" 
                                   id="external_links" 
                                   name="external_links" 
                                   value="<?php echo esc_attr($settings['external_links']); ?>" 
                                   min="0" 
                                   max="10" 
                                   class="small-text">
                            <p class="description"><?php _e('Number of external links to authoritative sources', 'ai-seo-generator'); ?></p>
                        </td>
                    </tr>
                </table>
                </div>
            </div>
        </div>
        
        <p class="submit">
            <input type="submit" name="ai_seo_save_settings" class="button button-primary" value="<?php esc_attr_e('Save Settings', 'ai-seo-generator'); ?>">
        </p>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Initialize tab from URL hash on page load
    function initializeTabFromHash() {
        var hash = window.location.hash || '#api-keys';
        var target = hash.replace('#', '');
        
        // Update active tab
        $('.nav-tab').removeClass('nav-tab-active');
        $('a[href="' + hash + '"]').addClass('nav-tab-active');
        
        // Show corresponding section
        $('.ai-seo-settings-section').hide();
        $('#' + target + '-section').show();
    }
    
    // Initialize on page load
    initializeTabFromHash();
    
    // Tab switching
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        
        // Update active tab
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // Show corresponding section
        var target = $(this).attr('href');
        $('.ai-seo-settings-section').hide();
        $(target + '-section').show();
    });
    
    // Generate WordPress API key
    $('#generate-api-key').on('click', function() {
        var newKey = 'plx_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        $('#wordpress_api_key').val(newKey);
    });
    
    // Test Sheet Update button
    $('#test-sheet-update').on('click', function() {
        var $button = $(this);
        var $result = $('#sheets-test-result');
        
        if (!confirm('This will mark the first unused keyword row in your Google Sheet as "Yes" with a test URL and color it green (#b6d7a8). Continue?')) {
            return;
        }
        
        $button.prop('disabled', true).text('Testing...');
        $result.html('<span class="spinner is-active" style="float:none;"></span> Updating sheet...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ai_seo_test_sheet_update',
                nonce: '<?php echo wp_create_nonce('ai_seo_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var msg = response.data.message;
                    if (response.data.keyword) {
                        msg += '<br><small>Keyword: "' + response.data.keyword + '" (Row ' + response.data.row + ')</small>';
                    }
                    $result.html(msg).css('color', 'green');
                } else {
                    $result.html('✗ ' + response.data.message).css('color', 'red');
                }
                $button.prop('disabled', false).text('Test Sheet Update');
            },
            error: function(xhr, status, error) {
                $result.html('✗ Request failed: ' + error).css('color', 'red');
                $button.prop('disabled', false).text('Test Sheet Update');
            }
        });
    });
    
    // Test Gems Connection button
    $('#test-gems-connection').on('click', function() {
        var $button = $(this);
        var $result = $('#gems-test-result');
        
        var gemsUrl = $('#gems_url').val();
        var gemsEmail = $('#gems_email').val();
        
        if (!gemsUrl || !gemsEmail) {
            $result.html('<span style="color: red;">✗ Please enter both Gems URL and Email</span>');
            return;
        }
        
        $button.prop('disabled', true).text('Testing...');
        $result.html('<span class="spinner is-active" style="float:none;"></span> Connecting...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ai_seo_test_gems_connection',
                nonce: '<?php echo wp_create_nonce('ai_seo_nonce'); ?>',
                gems_url: gemsUrl,
                gems_email: gemsEmail
            },
            success: function(response) {
                if (response.success) {
                    $result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                    $button.prop('disabled', false).text('Test Connection');
                    // Navigate to Client Gems tab to refresh gems dropdown
                    setTimeout(function() {
                        window.location.href = (typeof aiSeo !== 'undefined' ? aiSeo.pluginUrl : '<?php echo admin_url(); ?>') + 'admin.php?page=ai-seo-generator-settings#gems';
                    }, 1000);
                } else {
                    $result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                    $button.prop('disabled', false).text('Test Connection');
                }
                $button.prop('disabled', false).text('Test Connection');
            },
            error: function(xhr, status, error) {
                $result.html('<span style="color: red;">✗ Request failed: ' + error + '</span>');
                $button.prop('disabled', false).text('Test Connection');
            }
        });
    });
    
    // Sync Gems Now button
    $('#sync-gems-now').on('click', function() {
        var $button = $(this);
        var $result = $('#sync-gems-result');
        var selectedGemId = $('#selected_gem_id').val();
        
        if (!selectedGemId) {
            alert('<?php _e('Please select a gem first', 'ai-seo-generator'); ?>');
            return;
        }
        
        if (!confirm('<?php _e('This will fetch and process the Client Intake folder from your selected gem. Continue?', 'ai-seo-generator'); ?>')) {
            return;
        }
        
        $button.prop('disabled', true).html('<span class="spinner is-active" style="float:none; margin-right: 5px;"></span> Syncing...');
        $result.hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ai_seo_sync_gems_now',
                nonce: '<?php echo wp_create_nonce('ai_seo_nonce'); ?>',
                gem_id: selectedGemId
            },
            success: function(response) {
                if (response.success) {
                    // Show success message next to button
                    $result.html('<span style="color: green;">✓ ' + 'Context synced successfully! Reloading...' + '</span>').show();
                    // Reload the page - the initialization code will restore the correct tab
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                    $button.prop('disabled', false).html('<?php _e('Sync Now', 'ai-seo-generator'); ?>');
                } else {
                    var errorMsg = response.data && response.data.message ? response.data.message : 'Unknown error';
                    $result.html('<span style="color: red;">✗ ' + errorMsg + '</span>').show();
                    $button.prop('disabled', false).html('<?php _e('Sync Now', 'ai-seo-generator'); ?>');
                }
            },
            error: function(xhr, status, error) {
                var errorMessage = 'Request failed: ' + error;
                var responseText = '';
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.data && response.data.message) {
                        errorMessage = response.data.message;
                    }
                } catch(e) {
                    responseText = xhr.responseText || 'No response from server';
                }
                console.error('Sync Gems AJAX Error:', {status: status, error: error, xhr: xhr, response: responseText});
                $result.html('<span style="color: red;">✗ ' + errorMessage + '</span>').show();
                $button.prop('disabled', false).html('<?php _e('Sync Now', 'ai-seo-generator'); ?>');
            }
        });
    });
    
});
</script>
