<?php

/**
 * Handle chat messages and API interactions
 */
function open_ai_handle_chat() {    
    check_ajax_referer('open_ai_chat_nonce', 'nonce');
    $api_key = get_option('open_ai_api_key');
    $assistant_id = get_option('open_ai_assistant_id');    
    $user_message = sanitize_text_field($_POST['message']);
    $thread_id = isset($_POST['thread_id']) ? sanitize_text_field($_POST['thread_id']) : null;
    
    // --- Assistant/Thread ID tracking logic ---
    $stored_assistant_id = null;
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        $stored_assistant_id = get_user_meta($user_id, 'ai_chatbot_thread_assistant_id', true);
        $stored_thread_id = get_user_meta($user_id, 'ai_chatbot_thread_id', true);
        // If thread_id is not provided, try to use stored one
        if (empty($thread_id) && !empty($stored_thread_id)) {
            $thread_id = $stored_thread_id;
        }
        // If assistant ID changed, create new thread and update both
        if (!empty($thread_id) && $stored_assistant_id && $stored_assistant_id !== $assistant_id) {
            $thread_id = open_ai_create_thread($api_key);
            if (!$thread_id) {
                return;
            }
            update_user_meta($user_id, 'ai_chatbot_thread_id', $thread_id);
            update_user_meta($user_id, 'ai_chatbot_thread_assistant_id', $assistant_id);
        }
    }
    // If no thread exists, create one and store both IDs for logged-in users
    if (empty($thread_id)) {
        $thread_id = open_ai_create_thread($api_key);
        if (!$thread_id) {
            // open_ai_create_thread already sent error response
            return;
        }
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            update_user_meta($user_id, 'ai_chatbot_thread_id', $thread_id);
            update_user_meta($user_id, 'ai_chatbot_thread_assistant_id', $assistant_id);
        }
    }

    // Add message to thread
    $message_created = open_ai_add_message_to_thread($api_key, $thread_id, $user_message);
    if (!$message_created) {
        // open_ai_add_message_to_thread already sent error response
        return;
    }

    // Create run
    $run_id = open_ai_create_run($api_key, $thread_id, $assistant_id);
    if (!$run_id) {
        // open_ai_create_run already sent error response
        return;
    }

    // Poll for completion
    $status = open_ai_poll_run_completion($api_key, $thread_id, $run_id);
    if ($status === false) {
        // open_ai_poll_run_completion already sent error response
        return;
    }

    // Get messages
    $messages_data = open_ai_get_thread_messages($api_key, $thread_id);
    if ($messages_data === false) {
        // open_ai_get_thread_messages already sent error response
        return;
    }

    $ai_reply = 'No reply';
    if (!empty($messages_data['data']) && !empty($run_id)) {
        foreach ($messages_data['data'] as $message) {
            // Save $messages_data to user meta for logged in users, or instruct client to save to local storage for guests
            if (is_user_logged_in()) {
                $user_id = get_current_user_id();
                update_user_meta($user_id, 'ai_chatbot_thread_messages', $messages_data['data']);
            } else {
                // For guests, send messages_data in the response for client-side localStorage
                // We'll add it to the AJAX response at the end
                $GLOBALS['ai_chatbot_guest_messages_data'] = $messages_data['data'];
            }
            if ($message['role'] === 'assistant' && $message['run_id'] === $run_id) {
                $ai_reply = $message['content'][0]['text']['value'] ?? 'No reply';
                break;
            }
        }
    }
    if (is_string($ai_reply)) {
        $ai_reply = preg_replace('/【\d+:\d+†.*?】/', '', $ai_reply);
        $ai_reply = trim($ai_reply);
    }
    
    wp_send_json_success(array(
        'thread_id' => $thread_id,
        'reply' => $ai_reply
    ));
}
add_action('wp_ajax_open_ai_send_message', 'open_ai_handle_chat');
add_action('wp_ajax_nopriv_open_ai_send_message', 'open_ai_handle_chat');

/**
 * AJAX handler to load previous chat messages for the AI Chatbot.
 *
 * @return void Outputs JSON response with HTML of chat messages.
 */
function open_ai_chatbot_load_messages_ajax() {
    check_ajax_referer('open_ai_chatbot_load_messages', 'nonce');
    $thread_messages = [];
    if (is_user_logged_in()) {
        $thread_messages = get_user_meta(get_current_user_id(), 'ai_chatbot_thread_messages', true);
        $thread_messages = !empty($thread_messages) ? array_reverse($thread_messages) : [];
    }
    ob_start();
    if (!empty($thread_messages)) {
        echo '<div class="chat-message ai-message"><div class="message-content">' . esc_html(get_option('open_ai_first_mess', 'Hi there! How can I assist you today?')) . '</div></div>';
        foreach ($thread_messages as $message) {
            $msg_type = ($message['role'] == 'assistant') ? 'ai-message' : 'user-message';
            $msg_content = $message['content'][0]['text']['value'] ?? '';
            // Auto-link URLs in the message content
            if (!empty($msg_content)) {
                $url_regex = '/(\b(https?:\/\/|www\.)[^\s<>()]+(?:\([^\s<>()]*\)[^\s<>()]*)*)/i';
                $msg_content = preg_replace_callback($url_regex, function($matches) {
                    $url = $matches[0];
                    $trailing = '';
                    while (preg_match('/[),.;!?]$/', $url)) {
                        $trailing = substr($url, -1) . $trailing;
                        $url = substr($url, 0, -1);
                    }
                    $href = $url;
                    if (!preg_match('/^https?:\/\//i', $href)) {
                        $href = 'http://' . $href;
                    }
                    return '<a href="' . esc_url($href) . '" target="_blank" rel="noopener noreferrer">' . esc_html($url) . '</a>' . esc_html($trailing);
                }, $msg_content);
                if (is_string($msg_content)) {
                    $msg_content = preg_replace('/【\d+:\d+†.*?】/', '', $msg_content);
                    $msg_content = trim($msg_content);
                }
            }
            echo '<div class="chat-message ' . esc_attr($msg_type) . '"><div class="message-content">' . $msg_content . '</div></div>';
        }
    } else {
        echo '<div class="chat-message ai-message first-message"><div class="message-content">' . esc_html(get_option('open_ai_first_mess', 'Hi there! How can I assist you today?')) . '</div></div>';
    }
    $html = ob_get_clean();
    wp_send_json_success(['html' => $html]);
}
add_action('wp_ajax_open_ai_load_messages', 'open_ai_chatbot_load_messages_ajax');
add_action('wp_ajax_nopriv_open_ai_load_messages', 'open_ai_chatbot_load_messages_ajax');