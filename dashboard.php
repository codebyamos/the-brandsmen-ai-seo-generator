<?php
/**
 * Dashboard Page
 */

if (!defined('ABSPATH')) {
    exit;
}

$scheduler = AI_SEO_Scheduler::get_instance();
$queue_items = $scheduler->get_queue(null, 10);

// Get statistics
global $wpdb;
$table_name = $wpdb->prefix . 'ai_seo_queue';

// Check if table exists
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") === $table_name;

if ($table_exists) {
    $stats = array(
        'total' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}"),
        'pending' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE status = 'pending'"),
        'processing' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE status = 'processing'"),
        'completed' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE status = 'completed'"),
        'failed' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE status = 'failed'"),
    );
} else {
    $stats = array(
        'total' => 0,
        'pending' => 0,
        'processing' => 0,
        'completed' => 0,
        'failed' => 0,
    );
}

// Get AI-generated article stats (all posts with _ai_seo_generated meta)
$article_stats = array(
    'total' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id WHERE pm.meta_key = '_ai_seo_generated' AND p.post_status IN ('publish', 'draft', 'pending', 'future')"),
    'published' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id WHERE pm.meta_key = '_ai_seo_generated' AND p.post_status = 'publish'"),
    'draft' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id WHERE pm.meta_key = '_ai_seo_generated' AND p.post_status = 'draft'"),
);

// Get recent generated posts (AI-generated articles)
$recent_posts = get_posts(array(
    'meta_key' => '_ai_seo_generated',
    'orderby' => 'date',
    'order' => 'DESC',
    'posts_per_page' => 10,
    'post_status' => array('publish', 'draft', 'pending'),
));
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="ai-seo-dashboard">
        <!-- Article Stats -->
        <div class="ai-seo-stats-grid">
            <div class="ai-seo-stat-card success">
                <div class="ai-seo-stat-icon">🤖</div>
                <div class="ai-seo-stat-content">
                    <div class="ai-seo-stat-value"><?php echo esc_html($article_stats['total']); ?></div>
                    <div class="ai-seo-stat-label"><?php _e('Total AI Articles', 'ai-seo-generator'); ?></div>
                </div>
            </div>
            
            <div class="ai-seo-stat-card">
                <div class="ai-seo-stat-icon">✓</div>
                <div class="ai-seo-stat-content">
                    <div class="ai-seo-stat-value"><?php echo esc_html($article_stats['published']); ?></div>
                    <div class="ai-seo-stat-label"><?php _e('Published', 'ai-seo-generator'); ?></div>
                </div>
            </div>
            
            <div class="ai-seo-stat-card pending">
                <div class="ai-seo-stat-icon">📝</div>
                <div class="ai-seo-stat-content">
                    <div class="ai-seo-stat-value"><?php echo esc_html($article_stats['draft']); ?></div>
                    <div class="ai-seo-stat-label"><?php _e('Drafts', 'ai-seo-generator'); ?></div>
                </div>
            </div>
            
            <div class="ai-seo-stat-card">
                <div class="ai-seo-stat-icon">⏳</div>
                <div class="ai-seo-stat-content">
                    <div class="ai-seo-stat-value"><?php echo esc_html($stats['pending']); ?></div>
                    <div class="ai-seo-stat-label"><?php _e('In Queue', 'ai-seo-generator'); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="ai-seo-card">
            <h2><?php _e('Quick Actions', 'ai-seo-generator'); ?></h2>
            <div class="ai-seo-actions">
                <a href="#" id="ai-seo-generate-now" class="button button-primary button-large">
                    <span class="dashicons dashicons-edit"></span>
                    <?php _e('Generate Article Now', 'ai-seo-generator'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-seo-generator-queue'); ?>" class="button button-large">
                    <span class="dashicons dashicons-list-view"></span>
                    <?php _e('View Queue', 'ai-seo-generator'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-seo-generator-settings'); ?>" class="button button-large">
                    <span class="dashicons dashicons-admin-settings"></span>
                    <?php _e('Settings', 'ai-seo-generator'); ?>
                </a>
            </div>
        </div>
        
        <!-- Recently Generated Articles -->
        <div class="ai-seo-card">
            <h2><?php _e('Recently Generated Articles', 'ai-seo-generator'); ?> 🤖</h2>
            <?php if (!empty($recent_posts)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Title', 'ai-seo-generator'); ?></th>
                            <th><?php _e('Status', 'ai-seo-generator'); ?></th>
                            <th><?php _e('Created', 'ai-seo-generator'); ?></th>
                            <th><?php _e('Actions', 'ai-seo-generator'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_posts as $post): 
                            // Convert 'publish' status to 'Published' for display
                            $status_display = ($post->post_status === 'publish') ? 'Published' : ucfirst($post->post_status);
                            $status_class = ($post->post_status === 'publish') ? 'published' : $post->post_status;
                        ?>
                            <tr>
                                <td><strong><?php echo esc_html($post->post_title); ?></strong></td>
                                <td>
                                    <span class="ai-seo-status ai-seo-status-<?php echo esc_attr($status_class); ?>">
                                        <?php echo esc_html($status_display); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($post->post_date))); ?></td>
                                <td>
                                    <a href="<?php echo get_edit_post_link($post->ID); ?>" class="button button-small"><?php _e('Edit', 'ai-seo-generator'); ?></a>
                                    <a href="<?php echo get_permalink($post->ID); ?>" target="_blank" class="button button-small"><?php _e('View', 'ai-seo-generator'); ?></a>
                                    <button type="button" class="button button-small ai-seo-delete-post" data-post-id="<?php echo esc_attr($post->ID); ?>" title="<?php _e('Move to Trash', 'ai-seo-generator'); ?>"><?php _e('Delete', 'ai-seo-generator'); ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="ai-seo-view-all">
                    <a href="<?php echo admin_url('edit.php?meta_key=_ai_seo_generated'); ?>">
                        <?php _e('View all AI-generated posts →', 'ai-seo-generator'); ?>
                    </a>
                </p>
            <?php else: ?>
                <p><?php _e('No articles generated yet. Use "Generate Article Now" to create your first AI article!', 'ai-seo-generator'); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Generate Modal -->
<div id="ai-seo-generate-modal" class="ai-seo-modal" style="display: none;">
    <div class="ai-seo-modal-content">
        <span class="ai-seo-modal-close">&times;</span>
        <h2><?php _e('Generate Article', 'ai-seo-generator'); ?></h2>
        <form id="ai-seo-generate-form">
            <p>
                <label for="ai-seo-keywords">
                    <strong><?php _e('Keywords / Topic', 'ai-seo-generator'); ?></strong>
                </label>
                <input type="text" id="ai-seo-keywords" name="keywords" class="regular-text" required>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="generate_now" value="1" checked>
                    <?php _e('Generate immediately', 'ai-seo-generator'); ?>
                </label>
            </p>
            <p>
                <button type="submit" class="button button-primary"><?php _e('Generate', 'ai-seo-generator'); ?></button>
                <button type="button" class="button ai-seo-modal-cancel"><?php _e('Cancel', 'ai-seo-generator'); ?></button>
            </p>
            <div id="ai-seo-generate-status" class="ai-seo-status-message" style="display: none;"></div>
        </form>
    </div>
</div>
