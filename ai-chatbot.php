<?php
/**
 * Plugin Name: OpenAI Chatbot
 * Description: A WordPress plugin that adds an OpenAI Assistant chatbot using a shortcode with vector store support and AI-powered WooCommerce assistant features (cart, order, and product management via chat).
 * Version: 1.0.0
 * Author: Tuan Nguyen
 * Text Domain: open-ai-chatbot
 * Domain Path: /languages
 *
 * @package OpenAIChatbot
 */

defined('ABSPATH') or die('No script kiddies please!');

// Define plugin constants
define('AI_CHATBOT_VERSION', time());
define('AI_CHATBOT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_CHATBOT_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once AI_CHATBOT_PLUGIN_DIR . 'includes/ai-chat-settings.php';
require_once AI_CHATBOT_PLUGIN_DIR . 'includes/ai-chat-woocommerce.php';
require_once AI_CHATBOT_PLUGIN_DIR . 'includes/ai-chat-api.php';
require_once AI_CHATBOT_PLUGIN_DIR . 'includes/ai-chat-shortcode.php';
require_once AI_CHATBOT_PLUGIN_DIR . 'includes/ai-chat-ajax.php';

// Enqueue scripts and styles
function open_ai_chatbot_enqueue_scripts() {
    wp_enqueue_style('ai-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');
    wp_enqueue_style('ai-chat-style', plugin_dir_url(__FILE__) . 'assets/css/chat.css', array(), AI_CHATBOT_VERSION);
    wp_enqueue_script('ai-chat-script', plugin_dir_url(__FILE__) . 'assets/js/chat.js', array('jquery'), AI_CHATBOT_VERSION, true);

    wp_localize_script('ai-chat-script', 'OpenAIChat', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('open_ai_chat_nonce'),
    ));
}
add_action('wp_enqueue_scripts', 'open_ai_chatbot_enqueue_scripts', 50);

// Add chatbox button to footer
function open_ai_chatbox_button() {
    $is_show_button = get_option('open_ai_show_button', '1');
    
    if ($is_show_button == '1') {
        echo '<div id="ai-chatbox-button" class="ai-chatbox-button">
            <img src='.AI_CHATBOT_PLUGIN_URL.'assets/imgs/chatbot-avatar.webp'.' alt="AI Chatbot Avatar">
            <span class="close-icon"><i class="fa-solid fa-xmark"></i></span>
            <div class="ai-chatbox-button-mess">Hi there! How can I help you?</div>
        </div>';
        echo do_shortcode( '[ai_assistant_chat]' );
    }
}
add_action('wp_footer', 'open_ai_chatbox_button');
