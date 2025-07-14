<?php
/**
 * Shortcode Handler for Open AI Chatbot
 *
 * @package OpenAIChatbot
 */

defined('ABSPATH') or die('No script kiddies please!');

/**
 * Shortcode renderer for the AI chat widget
 */
function firstshot_ai_chatbot_shortcode() {
    // Get thread ID for logged-in users
    $thread_id = '';
    if (is_user_logged_in()) {
        $thread_id = get_user_meta(get_current_user_id(), 'ai_chatbot_thread_id', true);
    }
    $suggested_questions = get_option('open_ai_suggested_questions', '');
    $ajax_nonce = wp_create_nonce('open_ai_chatbot_load_messages');
    $assistant_id = get_option('open_ai_assistant_id');
    ob_start(); ?>
    <div id="ai-chat-container" data-thread-id="<?php echo esc_attr($thread_id); ?>" data-assistant-id="<?php echo esc_attr($assistant_id); ?>" data-nonce="<?php echo esc_attr($ajax_nonce); ?>">
        <div id="ai-chat-header">
            <img src="<?php echo AI_CHATBOT_PLUGIN_URL.'assets/imgs/chatbot-avatar.webp' ?>" alt="AI Chatbot Avatar">
            <h3 class="ai-chat-name">
                <span><?php echo esc_html(get_option('open_ai_name', 'AI Assistant')) ?></span>
                <span class="ai-status">Active</span>
            </h3>
        </div>
        <div id="ai-chat-messages"></div>
        <div id="ai-chat-input">
            <textarea id="ai-user-message"
                placeholder="<?php echo esc_attr(get_option('open_ai_placeholder', 'How can I assist you today?')); ?>"
                rows="1"></textarea>
            <button id="ai-send-button" title="Send message">
                <span class="button-icon"><i class="fa-solid fa-paper-plane"></i></span>
            </button>
        </div>
        <?php if (!empty($suggested_questions)): ?>
            <div id="ai-suggested-questions">
            <?php 
            $questions = explode("\n", $suggested_questions);
            foreach (array_filter($questions) as $question): ?>
                <button class="suggested-question"><?php echo esc_html(trim($question)); ?></button>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php return ob_get_clean();
} 
add_shortcode('ai_assistant_chat', 'firstshot_ai_chatbot_shortcode');
