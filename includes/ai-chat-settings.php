<?php
/**
 * Adds AI Chatbot settings page to WordPress admin menu
 */
function open_ai_chatbot_admin_menu() {
    add_menu_page(
        'AI Chatbot Settings', 
        'AI Chatbot', 
        'manage_options', 
        'open-ai-chatbot', 
        'open_ai_chatbot_settings_page',
        'dashicons-format-chat',
        99
    );
}
add_action('admin_menu', 'open_ai_chatbot_admin_menu');

/**
 * Renders the settings page HTML for AI Chatbot plugin
 */
function open_ai_chatbot_settings_page() {
    ?>
    <div class="wrap">
        <h1>OpenAI Chatbot Settings</h1>
        <h2>Assistant Setup</h2>
        <?php 
        $assistant_id = get_option('open_ai_assistant_id');
        if ($assistant_id): ?>
            <p><strong>Assistant ID:</strong> <?php echo esc_html($assistant_id); ?></p>
            <p>
                <a href="https://platform.openai.com/assistants/<?php echo esc_attr($assistant_id); ?>" class="button" target="_blank">
                    <svg style="position:relative;bottom:-4px;" xmlns="http://www.w3.org/2000/svg" width="18px" height="18px" viewBox="0 0 24 24" fill="none">
                        <g id="Interface / External_Link">
                        <path id="Vector" d="M10.0002 5H8.2002C7.08009 5 6.51962 5 6.0918 5.21799C5.71547 5.40973 5.40973 5.71547 5.21799 6.0918C5 6.51962 5 7.08009 5 8.2002V15.8002C5 16.9203 5 17.4801 5.21799 17.9079C5.40973 18.2842 5.71547 18.5905 6.0918 18.7822C6.5192 19 7.07899 19 8.19691 19H15.8031C16.921 19 17.48 19 17.9074 18.7822C18.2837 18.5905 18.5905 18.2839 18.7822 17.9076C19 17.4802 19 16.921 19 15.8031V14M20 9V4M20 4H15M20 4L13 11" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>
                    </svg>
                    View & Edit Assistant on OpenAI Platform
                </a>
            </p>
        <?php else: ?>
            <form method="post">
                <?php wp_nonce_field('fs_ai_create_assistant_nonce'); ?>
                <input type="submit" name="fs_ai_create_assistant" class="button" value="Create an Assistant" />
            </form>
            <!-- Test create assistant function -->
            <form method="post" style="margin-top:20px;display:none;">
                <?php wp_nonce_field('fs_ai_test_assistant_nonce'); ?>
                <input type="submit" name="fs_ai_test_assistant" class="button button-secondary" value="Test Create Assistant Function" />
            </form>
        <?php endif; ?>
        <hr style="margin-top:20px;">
        <form method="post" action="options.php">
            <?php
            settings_fields('open_ai_settings_group');
            do_settings_sections('open-ai-chatbot');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

/**
 * Initializes all settings, sections and fields for AI Chatbot
 */
function open_ai_chatbot_settings_init() {
    register_setting('open_ai_settings_group', 'open_ai_api_key');
    register_setting('open_ai_settings_group', 'open_ai_assistant_id');
    register_setting('open_ai_settings_group', 'open_ai_suggested_questions');
    register_setting('open_ai_settings_group', 'open_ai_name');
    register_setting('open_ai_settings_group', 'open_ai_first_mess');
    register_setting('open_ai_settings_group', 'open_ai_placeholder');
    register_setting('open_ai_settings_group', 'open_ai_show_button');

    // API Settings Section
    add_settings_section('open_ai_api_section', 'API Settings', null, 'open-ai-chatbot');

    add_settings_field('open_ai_api_key', 'OpenAI API Key', function() {
        $value = esc_attr(get_option('open_ai_api_key'));
        echo "<input type='password' name='open_ai_api_key' value='$value' style='width: 500px;' />";
    }, 'open-ai-chatbot', 'open_ai_api_section');

    add_settings_field('open_ai_assistant_id', 'Assistant ID', function() {
        $value = esc_attr(get_option('open_ai_assistant_id'));
        echo "<input type='text' name='open_ai_assistant_id' value='$value' style='width: 500px;' />";
    }, 'open-ai-chatbot', 'open_ai_api_section');

    // UI Settings Section
    add_settings_section('open_ai_ui_section', 'UI Settings', null, 'open-ai-chatbot');

    add_settings_field('open_ai_name', 'AI Name', function() {
        $value = esc_attr(get_option('open_ai_name', 'AI Assistant'));
        echo "<input type='text' name='open_ai_name' value='$value' style='width: 500px;' />";
    }, 'open-ai-chatbot', 'open_ai_ui_section');

    add_settings_field('open_ai_first_mess', 'AI First Message', function() {
        $value = esc_attr(get_option('open_ai_first_mess', 'Hi there! How can I assist you today?'));
        echo "<input type='text' name='open_ai_first_mess' value='$value' style='width: 500px;' />";
    }, 'open-ai-chatbot', 'open_ai_ui_section');

    add_settings_field('open_ai_placeholder', 'Input Placeholder', function() {
        $value = esc_attr(get_option('open_ai_placeholder', 'Type your message...'));
        echo "<input type='text' name='open_ai_placeholder' value='$value' style='width: 500px;' />";
    }, 'open-ai-chatbot', 'open_ai_ui_section');

    add_settings_field('open_ai_suggested_questions', 'Suggested Questions', function() {
        $value = esc_textarea(get_option('open_ai_suggested_questions', "What do I have in my cart?\nShow me the most popular products."));
        echo "<textarea name='open_ai_suggested_questions' rows='5' style='width: 500px;'>$value</textarea>";
        echo "<p class='description'>Enter one question per line. These will be shown as quick-select buttons below the chat input.</p>";
    }, 'open-ai-chatbot', 'open_ai_ui_section');

    // Button Settings Section
    add_settings_section('open_ai_button_section', 'Button Settings', null, 'open-ai-chatbot');

    add_settings_field('open_ai_show_button', 'Show Chat Button', function() {
        $value = esc_attr(get_option('open_ai_show_button', '1'));
        echo "<input type='checkbox' name='open_ai_show_button' value='1' " . checked($value, '1', false) . " />";
        echo "<p class='description' style='display: inline-block; position: relative; bottom: -1px; margin-left: 4px;'>Check this to show the floating chat button on your site.</p>";
    }, 'open-ai-chatbot', 'open_ai_button_section');
}
add_action('admin_init', 'open_ai_chatbot_settings_init');

add_action('admin_init', function () {
    if (isset($_POST['fs_ai_create_assistant']) && check_admin_referer('fs_ai_create_assistant_nonce')) {
        $api_key = get_option('open_ai_api_key');
        if (!$api_key) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>Please enter your OpenAI API Key first.</p></div>';
            });
            return;
        }
        
        $response = create_openai_assistant($api_key);

        if (is_wp_error($response)) {
            // Remove the vector store if assistant creation failed
            $vector_store_id = get_option('open_ai_vector_store_id');
            if ($vector_store_id) {
                // Call OpenAI API to delete the vector store
                $delete_response = wp_remote_request('https://api.openai.com/v1/vector_stores/' . $vector_store_id, array(
                    'method'    => 'DELETE',
                    'headers'   => array(
                        'Authorization' => 'Bearer ' . $api_key,
                        'OpenAI-Beta'   => 'assistants=v2',
                    ),
                    'timeout'   => 30,
                ));
                // Remove from WP options regardless of API result
                delete_option('open_ai_vector_store_id');
            }
            add_action('admin_notices', function () use ($response) {
                echo '<div class="notice notice-error"><p>Assistant creation failed: ' . esc_html($response->get_error_message()) . '</p></div>';
            });
            return;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            add_action('admin_notices', function () use ($response_code, $response_body) {
                echo '<div class="notice notice-error"><p>Assistant creation failed with HTTP code ' . $response_code . ': ' . esc_html($response_body) . '</p></div>';
            });
            return;
        }

        $data = json_decode($response_body, true);
        if (!empty($data['id'])) {
            update_option('open_ai_assistant_id', $data['id']);
            wp_redirect(admin_url('admin.php?page=open-ai-chatbot'));
            exit;
        } else {
            add_action('admin_notices', function () use ($data) {
                echo '<div class="notice notice-error"><p>Invalid response. Could not create assistant. Response: ' . esc_html(print_r($data, true)) . '</p></div>';
            });
        }
    }
});

// Test create assistant function handler
add_action('admin_init', function () {
    if (isset($_POST['fs_ai_test_assistant']) && check_admin_referer('fs_ai_test_assistant_nonce')) {
        $api_key = get_option('open_ai_api_key');
        if (!$api_key) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>Please enter your OpenAI API Key first.</p></div>';
            });
            return;
        }

        error_log('=== TESTING CREATE ASSISTANT FUNCTION ===');
        
        // Test vector store creation
        $create_vs_result = create_openai_vector_store($api_key);
        error_log('Vector store test result: ' . print_r($create_vs_result, true));
        
        // Test assistant creation
        $response = create_openai_assistant($api_key);
        
        if (is_wp_error($response)) {
            error_log('Test assistant creation failed with WP_Error: ' . $response->get_error_message());
            add_action('admin_notices', function () use ($response) {
                echo '<div class="notice notice-error"><p>Test failed: ' . esc_html($response->get_error_message()) . '</p></div>';
            });
            return;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        error_log('Test assistant API response code: ' . $response_code);
        error_log('Test assistant API response body: ' . $response_body);
        
        add_action('admin_notices', function () use ($response_code, $response_body) {
            echo '<div class="notice notice-info"><p>Test completed. Response code: ' . $response_code . '</p>';
            echo '<p>Response body: <pre>' . esc_html($response_body) . '</pre></p></div>';
        });
    }
});
