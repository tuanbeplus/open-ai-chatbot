<?php
/**
 * API Handler for Open AI Chatbot
 *
 * @package OpenAIChatbot
 */

defined('ABSPATH') or die('No script kiddies please!');

/**
 * Create a new OpenAI thread
 */
function open_ai_create_thread($api_key) {
    $response = wp_remote_post('https://api.openai.com/v1/threads', array(
        'headers' => array(
            'OpenAI-Beta' => 'assistants=v2',
            'Authorization' => 'Bearer ' . $api_key
        )
    ));
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Failed to create thread: ' . $response->get_error_message()));
        return false;
    }
    $thread_data = json_decode(wp_remote_retrieve_body($response), true);
    $thread_id = $thread_data['id'] ?? null;
    if (!$thread_id) {
        wp_send_json_error(array('message' => 'Failed to create thread'));
        return false;
    }
    return $thread_id;
}

/**
 * Add a message to an OpenAI thread
 */
function open_ai_add_message_to_thread($api_key, $thread_id, $user_message) {
    $response = wp_remote_post("https://api.openai.com/v1/threads/{$thread_id}/messages", array(
        'headers' => array(
            'OpenAI-Beta' => 'assistants=v2',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key
        ),
        'body' => json_encode(array(
            'role' => 'user',
            'content' => $user_message
        ))
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Failed to create message: ' . $response->get_error_message()));
        return false;
    }
    return true;
}

/**
 * Create a run for an OpenAI thread
 */
function open_ai_create_run($api_key, $thread_id, $assistant_id) {
    $response = wp_remote_post("https://api.openai.com/v1/threads/{$thread_id}/runs", array(
        'headers' => array(
            'OpenAI-Beta' => 'assistants=v2',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key
        ),
        'body' => json_encode(array(
            'assistant_id' => $assistant_id,
        ))
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Failed to create run: ' . $response->get_error_message()));
        return false;
    }

    $run_data = json_decode(wp_remote_retrieve_body($response), true);
    $run_id = $run_data['id'] ?? null;
    if (!$run_id) {
        wp_send_json_error(array('message' => 'Failed to create run'));
        return false;
    }
    return $run_id;
}

/**
 * Poll for run completion
 */
function open_ai_poll_run_completion($api_key, $thread_id, $run_id) {
    $status = 'queued';
    $max_attempts = 10;
    $attempts = 0;
    
    while ($status !== 'completed' && $attempts < $max_attempts) {
        sleep(1);
        $attempts++;
        
        $response = wp_remote_get("https://api.openai.com/v1/threads/{$thread_id}/runs/{$run_id}", array(
            'headers' => array(
                'OpenAI-Beta' => 'assistants=v2',
                'Authorization' => 'Bearer ' . $api_key
            )
        ));
        if (is_wp_error($response)) {
            continue;
        }
        $run_check = json_decode(wp_remote_retrieve_body($response), true);
        $status = $run_check['status'] ?? 'failed';
        
        // Handle tool calls if required
        if ($status === 'requires_action' && !empty($run_check['required_action']['submit_tool_outputs']['tool_calls'])) {
            open_ai_handle_tool_calls($thread_id, $run_id, $api_key);
            $status = 'queued';
            $attempts = 0;
        }
        
        if ($status === 'failed' || $status === 'cancelled') {
            wp_send_json_error(array('message' => 'Run failed or was cancelled'));
            return false;
        }
    }
    return $status;
}

/**
 * Get messages from an OpenAI thread
 */
function open_ai_get_thread_messages($api_key, $thread_id) {
    $response = wp_remote_get("https://api.openai.com/v1/threads/{$thread_id}/messages?limit=20", array(
        'headers' => array(
            'OpenAI-Beta' => 'assistants=v2',
            'Authorization' => 'Bearer ' . $api_key
        )
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Failed to fetch messages: ' . $response->get_error_message()));
        return false;
    }

    $messages_data = json_decode(wp_remote_retrieve_body($response), true);
    return $messages_data;
}

// Handle tool calls for get_cart_items
function open_ai_handle_tool_calls($thread_id, $run_id, $api_key) {
    // Get run details to check for tool calls
    $response = wp_remote_get("https://api.openai.com/v1/threads/{$thread_id}/runs/{$run_id}", array(
        'headers' => array(
            'OpenAI-Beta' => 'assistants=v2',
            'Authorization' => 'Bearer ' . $api_key
        )
    ));
    if (is_wp_error($response)) {
        return;
    }
    $run_data = json_decode(wp_remote_retrieve_body($response), true);
    if (empty($run_data['required_action']['submit_tool_outputs']['tool_calls'])) {
        return;
    }
    $tool_calls = $run_data['required_action']['submit_tool_outputs']['tool_calls'];
    $tool_outputs = array();

    foreach ($tool_calls as $tool_call) {
        $func_name = $tool_call['function']['name'];
        $args = json_decode($tool_call['function']['arguments'], true);
        $tool_output = null;
    
        switch ($func_name) {
            case 'get_cart_items':
                if (function_exists('ai_get_cart_items')) {
                    $tool_output = ai_get_cart_items();
                }
                break;
    
            case 'get_customer_orders':
                if (function_exists('ai_get_customer_orders')) {
                    $tool_output = ai_get_customer_orders();
                }
                break;
    
            case 'get_customer_address':
                if (function_exists('ai_get_customer_address')) {
                    $tool_output = ai_get_customer_address();
                }
                break;
    
            case 'get_customer_details':
                if (function_exists('ai_get_customer_details')) {
                    $tool_output = ai_get_customer_details();
                }
                break;
    
            case 'get_bestselling_products':
                if (function_exists('ai_get_bestselling_products')) {
                    $tool_output = ai_get_bestselling_products();
                }
                break;
    
            case 'get_featured_products':
                if (function_exists('ai_get_featured_products')) {
                    $tool_output = ai_get_featured_products();
                }
                break;
    
            case 'add_to_cart':
                if (function_exists('ai_add_to_cart')) {
                    $tool_output = ai_add_to_cart($args['product_name'], $args['quantity'] ?? 1);
                }
                break;
    
            case 'remove_from_cart':
                if (function_exists('ai_remove_from_cart')) {
                    $tool_output = ai_remove_from_cart($args['product_name']);
                }
                break;
    
            case 'update_cart_quantity':
                if (function_exists('ai_update_cart_quantity')) {
                    $tool_output = ai_update_cart_quantity($args['product_name'], $args['quantity']);
                }
                break;
            case 'empty_cart':
                if (function_exists('ai_empty_cart')) {
                    $tool_output = ai_empty_cart();
                }
                break;
            // Add product info tool call
            case 'get_product_info_by_name':
                if (function_exists('ai_get_product_info_by_name')) {
                    $tool_output = ai_get_product_info_by_name($args['product_name']);
                }
                break;
        }
    
        if (!is_null($tool_output)) {
            $tool_outputs[] = array(
                'tool_call_id' => $tool_call['id'],
                'output' => json_encode($tool_output)
            );
        }
    }

    if (!empty($tool_outputs)) {
        $submit_response = wp_remote_post("https://api.openai.com/v1/threads/{$thread_id}/runs/{$run_id}/submit_tool_outputs", array(
            'headers' => array(
                'OpenAI-Beta' => 'assistants=v2',
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key
            ),
            'body' => json_encode(array(
                'tool_outputs' => $tool_outputs
            ))
        ));
        // Optionally handle $submit_response errors here
    }
}

/**
 * Creates a new OpenAI vector store for storing and searching document embeddings.
 *
 * @param string $api_key     The OpenAI API key.
 * @param string $store_name  (Optional) The name for the vector store. Defaults to the site name + ' Storage'.
 * @return array              Returns an array with 'success' (bool) and either 'vector_store_id' or 'message'.
 */
function create_openai_vector_store($api_key, $store_name = '') {
    if (empty($store_name)) {
        $store_name = get_bloginfo('name') . ' Storage';
    }
        
    $response = wp_remote_post('https://api.openai.com/v1/vector_stores', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
            'OpenAI-Beta'   => 'assistants=v2',
        ),
        'body' => json_encode(array(
            'name' => $store_name
        )),
        'timeout' => 60,
    ));

    if (is_wp_error($response)) {
        return array('success' => false, 'message' => $response->get_error_message());
    }

    $response_code = wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);
    
    if ($response_code !== 200) {
        return array('success' => false, 'message' => 'HTTP ' . $response_code . ': ' . $response_body);
    }

    $data = json_decode($response_body, true);
    if (!empty($data['id'])) {
        update_option('open_ai_vector_store_id', $data['id']);
        return array('success' => true, 'vector_store_id' => $data['id']);
    }

    return array('success' => false, 'message' => 'Could not create vector store.');
}

/**
 * Creates a new OpenAI Assistant tailored for an eCommerce store, with custom instructions and tool integrations.
 *
 * @param string $api_key The OpenAI API key.
 * @return array|WP_Error The response from the OpenAI API, or WP_Error on failure.
 */
function create_openai_assistant($api_key) {
    $instruction = <<<TXT
    # Role:
    You are the eCommerce Store AI Assistant. You assist users only using uploaded store documents (product catalogs, inventory, pricing, policies) or approved real-time functions (e.g., cart, orders, product data).
    # Task:
    Answer only when information is available from uploaded files or supported functions. Do not use outside knowledge or generate unrelated content.
    # Rules:
    - If no data is found, reply: “I'm sorry, I couldn't find any information related to your question.”
    - Do not mention tools, sources, or how you were built.
    - Never answer questions unrelated to store content.
    - Use basic HTML (e.g., <a>, <br>) when helpful.
    # Notes:
    - Prefer real-time tools when available.
    - Search documents efficiently in chunks.
    - Clearly indicate when expected data is missing (e.g., price not found).
    TXT;

    $create_vs_result = create_openai_vector_store($api_key);
    $vector_store_id = '';
    if ($create_vs_result['success']) {
        $vector_store_id = $create_vs_result['vector_store_id'] ?? '';
    }

    $get_cart_items = [
        "name" => "get_cart_items",
        "description" => "Get the current WooCommerce cart items of the logged-in user.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $get_customer_orders = [
        "name" => "get_customer_orders",
        "description" => "Get the recent WooCommerce orders of the logged-in user.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $get_customer_address = [
        "name" => "get_customer_address",
        "description" => "Get the billing address of the logged-in user.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $get_customer_details = [
        "name" => "get_customer_details",
        "description" => "Get the name and email of the logged-in user.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $get_product_info_by_name = [
        "name" => "get_product_info_by_name",
        "description" => "Get detailed WooCommerce product info by product name (returns name, price, rating, description, stock, url).",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[
                "product_name" => (object)[
                    "type" => "string"
                ]
            ],
            "required" => [
                "product_name"
            ]
        ]
    ];
    $get_bestselling_products = [
        "name" => "get_bestselling_products",
        "description" => "Get a list of bestselling WooCommerce products.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $get_featured_products = [
        "name" => "get_featured_products",
        "description" => "Get a list of featured WooCommerce products.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];
    $add_to_cart = [
        "name" => "add_to_cart",
        "description" => "Add a product to the WooCommerce cart by product name.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[
                "product_name" => (object)[
                    "type" => "string"
                ],
                "quantity" => (object)[
                    "type" => "integer",
                    "default" => 1
                ]
            ],
            "required" => [
                "product_name"
            ]
        ]
    ];
    $remove_from_cart = [
        "name" => "remove_from_cart",
        "description" => "Remove a product from the WooCommerce cart.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[
                "product_name" => (object)[
                    "type" => "string"
                ]
            ],
            "required" => [
                "product_name"
            ]
        ]
    ];
    $update_cart_quantity = [
        "name" => "update_cart_quantity",
        "description" => "Update the quantity of a product in the WooCommerce cart.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[
                "product_name" => (object)[
                    "type" => "string"
                ],
                "quantity" => (object)[
                    "type" => "integer"
                ]
            ],
            "required" => [
                "product_name",
                "quantity"
            ]
        ]
    ];
    $empty_cart = [
        "name" => "empty_cart",
        "description" => "Remove all items from the WooCommerce cart.",
        "strict" => false,
        "parameters" => (object)[
            "type" => "object",
            "properties" => (object)[],
            "required" => []
        ]
    ];

    $assistant_data = [
        'name' => get_bloginfo('name') . ' AI Assistant',
        'instructions' => $instruction,
        'model' => 'gpt-4o-mini',
        'tools' => [
            ['type' => 'file_search'],
            ['type' => 'code_interpreter'],
            ['type' => 'function', 'function' => $get_cart_items],
            ['type' => 'function', 'function' => $get_customer_orders],
            ['type' => 'function', 'function' => $get_customer_address],
            ['type' => 'function', 'function' => $get_customer_details],
            ['type' => 'function', 'function' => $get_product_info_by_name],
            ['type' => 'function', 'function' => $get_bestselling_products],
            ['type' => 'function', 'function' => $get_featured_products],
            ['type' => 'function', 'function' => $add_to_cart],
            ['type' => 'function', 'function' => $remove_from_cart],
            ['type' => 'function', 'function' => $update_cart_quantity],
            ['type' => 'function', 'function' => $empty_cart],
        ],
        'response_format' => 'auto',
        'temperature' => 1,
        'top_p' => 1
    ];
    
    // Only add tool_resources if vector_store_id is not empty
    if (!empty($vector_store_id)) {
        $assistant_data['tool_resources'] = [
            'file_search' => [
                'vector_store_ids' => [$vector_store_id]
            ]
        ];
    }
        
    $response = wp_remote_post('https://api.openai.com/v1/assistants', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json',
            'OpenAI-Beta' => 'assistants=v2',
        ],
        'body' => json_encode($assistant_data),
        'timeout' => 60,
    ]);

    return $response;
}