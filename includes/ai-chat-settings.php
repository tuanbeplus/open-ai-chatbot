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
    <div class="wrap" style="max-width: 1000px;">
        <h1>OpenAI Chatbot Settings</h1>
        <style>
            .ai-settings-status-card {
                background: #f8fafc;
                border: 1px solid #e0e7ef;
                border-radius: 8px;
                padding: 20px 24px 16px 24px;
                margin: 32px 0;
                display: flex;
                flex-wrap: wrap;
                flex-direction: column;
                gap: 24px;
            }
            .ai-status-block {
                min-width: 220px;
            }
            .ai-status-block strong {
                font-size: 15px;
            }
            .ai-status-id-row {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 6px;
            }
            .ai-settings-sections {
                display: flex;
                flex-wrap: wrap;
                gap: 32px;
            }
            .ai-settings-card {
                background: #fff;
                border: 1px solid #e5e5e5;
                border-radius: 8px;
                padding: 24px 20px 18px 20px;
                width: 100%;
                min-width: 350px;
                box-sizing: border-box;
            }
            .ai-settings-card h2 {
                margin-top: 0;
                font-size: 20px;
                margin-bottom: 10px;
            }
            .ai-settings-card .description {
                color: #666;
                font-size: 13px;
                margin-bottom: 16px;
            }
            .ai-settings-fields {
                display: grid;
                grid-template-columns: 1fr 4fr;
                gap: 18px 24px;
                align-items: center;
            }
            .ai-settings-fields label {
                font-weight: 500;
                margin-bottom: 0;
                text-align: right;
                padding-right: 10px;
            }
            .ai-settings-fields input[type="text"],
            .ai-settings-fields input[type="password"],
            .ai-settings-fields textarea {
                width: 100%;
            }
            .ai-settings-fields input[type="checkbox"] {
                margin-left: 0;
            }
            .ai-settings-fields .description {
                grid-column: 2 / 3;
                margin-top: -8px;
                margin-bottom: 10px;
                color: #888;
                font-size: 12px;
            }
            .ai-settings-advanced {
                display: none;
                margin-top: 12px;
            }
            .ai-settings-advanced.open {
                display: block;
            }
            .ai-advanced-toggle {
                color: #2271b1;
                cursor: pointer;
                font-size: 14px;
                margin-top: 10px;
                display: inline-block;
            }
            .ai-settings-sticky-bar {
                position: sticky;
                bottom: 0;
                background: #fff;
                border-top: 1px solid #e5e5e5;
                padding: 10px;
                z-index: 10;
                margin-top: 24px;
                text-align: right;
                border-radius: 8px;
            }
            @media (max-width: 900px) {
                .ai-settings-sections {
                    flex-direction: column;
                }
                .ai-settings-fields {
                    grid-template-columns: 1fr;
                }
                .ai-settings-fields label {
                    text-align: left;
                    padding-right: 0;
                    margin-bottom: 2px;
                }
            }
        </style>
        <!-- Status Card -->
        <div class="ai-settings-status-card">
            <div class="ai-status-block">
                <div class="ai-status-id-row">
                    <strong>Assistant:</strong>
                    <?php $assistant_id = get_option('open_ai_assistant_id'); ?>
                    <?php if ($assistant_id): ?>
                        <span><?php echo esc_html($assistant_id); ?></span>
                        <a href="https://platform.openai.com/assistants/<?php echo esc_attr($assistant_id); ?>" class="button" target="_blank">View</a>
                    <?php else: ?>
                        <span style="color:#b91c1c;">Not connected</span>
                    <?php endif; ?>
                </div>
                <div style="font-size:13px;color:#666;">The Assistant is the AI brain for your chatbot.</div>
            </div>
            <div class="ai-status-block">
                <div class="ai-status-id-row">
                    <strong>Vector Store:</strong>
                    <?php $vector_store_id = get_option('open_ai_vector_store_id'); ?>
                    <?php if ($assistant_id && $vector_store_id): ?>
                        <span><?php echo esc_html($vector_store_id); ?></span>
                        <a href="https://platform.openai.com/storage/vector_stores/<?php echo esc_attr($vector_store_id); ?>" class="button" target="_blank">View</a>
                    <?php else: ?>
                        <span style="color:#b91c1c;">Not connected</span>
                    <?php endif; ?>
                </div>
                <div style="font-size:13px;color:#666;">The Vector Store holds your uploaded documents for RAG.</div>
            </div>
            <div class="ai-status-block" style="min-width:160px;">
                <form method="post" style="display:none;margin-right:12px">
                    <?php wp_nonce_field('fs_ai_test_assistant_nonce'); ?>
                    <input type="submit" name="fs_ai_test_assistant" class="button button-secondary" value="Test Connection" />
                </form>
                <?php if (!$assistant_id): ?>
                    <form method="post" style="display:inline;;">
                        <?php wp_nonce_field('fs_ai_create_assistant_nonce'); ?>
                        <input type="submit" name="fs_ai_create_assistant" class="button button-primary" value="Create Assistant" />
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <!-- Settings Sections -->
        <form method="post" action="options.php">
            <?php settings_fields('open_ai_settings_group'); ?>
            <div class="ai-settings-sections">
                <!-- General Settings Card -->
                <div class="ai-settings-card">
                    <h2>General Settings</h2>
                    <div class="description">Connect your OpenAI account and core IDs here.</div>
                    <div class="ai-settings-fields">
                        <label for="open_ai_api_key">OpenAI API Key</label>
                        <input type="password" name="open_ai_api_key" id="open_ai_api_key" value="<?php echo esc_attr(get_option('open_ai_api_key')); ?>" autocomplete="off" />
                        <div></div>
                        <div class="description">Required for all API calls. <a href='https://platform.openai.com/api-keys' target='_blank'>Get your API key</a>.</div>
                        <label for="open_ai_assistant_id">Assistant ID</label>
                        <input type="text" name="open_ai_assistant_id" id="open_ai_assistant_id" value="<?php echo esc_attr(get_option('open_ai_assistant_id')); ?>" />
                        <div></div>
                        <div class="description">Paste your Assistant ID from the OpenAI dashboard or create a new one above.</div>
                        <label for="open_ai_vector_store_id">Vector Store ID</label>
                        <input type="text" name="open_ai_vector_store_id" id="open_ai_vector_store_id" value="<?php echo esc_attr(get_option('open_ai_vector_store_id')); ?>" />
                        <div></div>
                        <div class="description">Paste your Vector Store ID from the OpenAI dashboard.</div>
                    </div>
                </div>
                <!-- Assistant Settings Card -->
                <div class="ai-settings-card">
                    <h2>Assistant Configuration</h2>
                    <div class="description">Configure your AI Assistant's behavior and capabilities.</div>
                    <div class="ai-settings-fields">
                        <label for="open_ai_name">AI Name</label>
                        <input type="text" name="open_ai_name" id="open_ai_name" value="<?php echo esc_attr(get_option('open_ai_name', 'AI Assistant')); ?>" />
                        <div></div>
                        <div class="description">The display name for your chatbot.</div>
                        <label for="open_ai_first_mess">AI Welcome Message</label>
                        <input type="text" name="open_ai_first_mess" id="open_ai_first_mess" value="<?php echo esc_attr(get_option('open_ai_first_mess', 'Hi there! How can I assist you today?')); ?>" />
                        <div></div>
                        <div class="description">The first message users see from the AI.</div>
                        <label for="open_ai_placeholder">Input Placeholder</label>
                        <input type="text" name="open_ai_placeholder" id="open_ai_placeholder" value="<?php echo esc_attr(get_option('open_ai_placeholder', 'Type your message...')); ?>" />
                        <div></div>
                        <div class="description">Placeholder text in the chat input box.</div>
                    </div>
                </div>
                <!-- UI Settings Card -->
                <div class="ai-settings-card">
                    <h2>UI Settings</h2>
                    <div class="description">Customize the chat widget appearance and quick questions.</div>
                    <div class="ai-settings-fields">
                        <label for="open_ai_show_button">Show Chat Button</label>
                        <input type="checkbox" name="open_ai_show_button" id="open_ai_show_button" value="1" <?php checked(get_option('open_ai_show_button', '1'), '1'); ?> />
                        <div></div>
                        <div class="description">Show the floating chat button on your site.</div>
                        <label for="open_ai_suggested_questions">Suggested Questions</label>
                        <textarea name="open_ai_suggested_questions" id="open_ai_suggested_questions" rows="5"><?php echo esc_textarea(get_option('open_ai_suggested_questions', "What do I have in my cart?\nShow me the most popular products.")); ?></textarea>
                        <div></div>
                        <div class="description">Enter one question per line. These will be shown as quick-select buttons below the chat input.</div>
                    </div>
                </div>
            </div>
            <!-- Sticky Save Bar -->
            <div class="ai-settings-sticky-bar">
                <?php submit_button('Save Changes', 'primary', 'submit', false); ?>
                <button type="button" class="button" onclick="if(confirm('Are you sure you want to reset all settings?')){location.href=location.href+'&reset=1';}">Reset to Defaults</button>
            </div>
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
    register_setting('open_ai_settings_group', 'open_ai_vector_store_id');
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

    add_settings_field('open_ai_vector_store_id', 'Vector Store ID', function() {
        $value = esc_attr(get_option('open_ai_vector_store_id'));
        echo "<input type='text' name='open_ai_vector_store_id' value='$value' style='width: 500px;' />";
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
