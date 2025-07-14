<?php
// === Get Cart Items ===
function ai_get_cart_items() {
    if (!WC()->cart || WC()->cart->is_empty()) {
        return ['message' => 'Your cart is empty.'];
    }
    $items = WC()->cart->get_cart();
    $result = [];
    foreach ($items as $item) {
        $product = $item['data'];
        $result[] = [
            'name' => $product->get_name(),
            'quantity' => $item['quantity'],
            'price' => wc_price($product->get_price())
        ];
    }
    $total = WC()->cart->get_total('edit'); // get total as float
    return [
        'items' => $result,
        'total' => strip_tags($total)
    ];
}

// === Get Customer Orders ===
function ai_get_customer_orders() {
    if (!is_user_logged_in()) {
        return ['message' => 'You must be logged in to view orders.'];
    }
    $customer_id = get_current_user_id();
    $all_statuses = array_keys(wc_get_order_statuses());
    $filtered_statuses = array_filter($all_statuses, function($status) {
        return $status !== 'wc-draft';
    });
    $orders = wc_get_orders([
        'customer_id' => $customer_id,
        'limit' => 5,
        'status' => $filtered_statuses,
    ]);
    $result = [];
    foreach ($orders as $order) {
        $result[] = [
            'order_id' => $order->get_id(),
            'status'   => wc_get_order_status_name($order->get_status()),
            'total'    => $order->get_formatted_order_total(),
            'date'     => $order->get_date_created()->date('Y-m-d'),
        ];
    }
    return $result;
}

// === Get Customer Address ===
function ai_get_customer_address() {
    if (!is_user_logged_in()) return ['message' => 'You must be logged in to view your address.'];
    $user_id = get_current_user_id();
    $billing = [
        'name'    => get_user_meta($user_id, 'billing_first_name', true) . ' ' . get_user_meta($user_id, 'billing_last_name', true),
        'address' => get_user_meta($user_id, 'billing_address_1', true),
        'city'    => get_user_meta($user_id, 'billing_city', true),
        'phone'   => get_user_meta($user_id, 'billing_phone', true),
        'email'   => get_user_meta($user_id, 'billing_email', true),
    ];
    return $billing;
}

// === Get Customer Details ===
function ai_get_customer_details() {
    if (!is_user_logged_in()) return ['message' => 'You must be logged in.'];
    $user = wp_get_current_user();
    return [
        'username' => $user->user_login,
        'email'    => $user->user_email,
        'name'     => $user->display_name
    ];
}

// === Get Bestselling Products ===
function ai_get_bestselling_products() {
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => 1,
        'meta_key' => 'total_sales',
        'orderby' => 'meta_value_num',
        'order' => 'DESC',
        'post_status' => 'publish',
    );
    $query = new WP_Query($args);
    $products = [];
    while ($query->have_posts()) {
        $query->the_post();
        $product = wc_get_product(get_the_ID());
        $products[] = [
            'name'  => $product->get_name(),
            'price' => wc_price($product->get_price()),
            'url'   => get_permalink($product->get_id())
        ];
    }
    wp_reset_postdata();
    return $products;
}

// === Get Featured Products ===
function ai_get_featured_products() {
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => 3,
        'tax_query' => array([
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => 'featured',
            'operator' => 'IN'
        ]),
        'post_status' => 'publish',
    );
    $query = new WP_Query($args);
    $products = [];
    while ($query->have_posts()) {
        $query->the_post();
        $product = wc_get_product(get_the_ID());
        $products[] = [
            'name'  => $product->get_name(),
            'price' => wc_price($product->get_price()),
            'url'   => get_permalink($product->get_id())
        ];
    }
    wp_reset_postdata();
    return $products;
}

/**
 * Find product ID by name (exact or partial match).
 */
function ai_find_product_id_by_name($name) {
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => 1,
        's' => $name,
        'fields' => 'ids'
    );
    $products = get_posts($args);
    return $products[0] ?? null;
}

/**
 * Add a product to the WooCommerce cart by name.
 */
function ai_add_to_cart($product_name, $quantity = 1) {
    if (!function_exists('WC')) return ['error' => 'WooCommerce not available'];
    $product_id = ai_find_product_id_by_name($product_name);
    if (!$product_id) return ['error' => "Product '{$product_name}' not found"];
    WC()->cart->add_to_cart($product_id, $quantity);
    return ['message' => "Added '{$product_name}' (x{$quantity}) to your cart"];
}

/**
 * Remove a product from the WooCommerce cart by name.
 */
function ai_remove_from_cart($product_name) {
    $product_id = ai_find_product_id_by_name($product_name);
    if (!$product_id) return ['error' => "Product '{$product_name}' not found"];
    foreach (WC()->cart->get_cart() as $cart_item_key => $item) {
        if ($item['product_id'] == $product_id) {
            WC()->cart->remove_cart_item($cart_item_key);
            return ['message' => "Removed '{$product_name}' from your cart"];
        }
    }
    return ['message' => "Product '{$product_name}' is not in your cart"];
}

/**
 * Update the quantity of a product in the WooCommerce cart by name.
 */
function ai_update_cart_quantity($product_name, $quantity) {
    $product_id = ai_find_product_id_by_name($product_name);
    if (!$product_id) return ['error' => "Product '{$product_name}' not found"];
    foreach (WC()->cart->get_cart() as $cart_item_key => $item) {
        if ($item['product_id'] == $product_id) {
            WC()->cart->set_quantity($cart_item_key, $quantity);
            return ['message' => "Updated '{$product_name}' quantity to {$quantity}"];
        }
    }
    return ['message' => "Product '{$product_name}' is not in your cart"];
}

/**
 * Empty WooCommerce cart.
 */
function ai_empty_cart() {
    if (!function_exists('WC')) return ['error' => 'WooCommerce not available'];

    WC()->cart->empty_cart();
    return ['message' => 'Your cart has been emptied.'];
}

/**
 * Get WooCommerce product info by name (returns first match, or error if not found).
 * Returns: name, price, description, image, stock, url, rating
 */
function ai_get_product_info_by_name($product_name) {
    $product_id = ai_find_product_id_by_name($product_name);
    if (!$product_id) {
        return ['error' => "Product '{$product_name}' not found."];
    }
    $product = wc_get_product($product_id);
    if (!$product) {
        return ['error' => "Product '{$product_name}' not found."];
    }
    $image_id = $product->get_image_id();
    $image_url = $image_id ? wp_get_attachment_url($image_id) : '';

    // Get average rating and rating count
    $average_rating = $product->get_average_rating();
    $rating_count = $product->get_rating_count();

    // Get description: prefer short, fallback to full, trim to ~20 words
    $desc = trim(strip_tags($product->get_short_description()));
    if (empty($desc)) {
        $desc = trim(strip_tags($product->get_description()));
    }
    if (!empty($desc)) {
        $words = preg_split('/\s+/', $desc);
        if (count($words) > 20) {
            $desc = implode(' ', array_slice($words, 0, 20)) . '...';
        }
    }

    return [
        'name'        => $product->get_name(),
        'price'       => wc_price($product->get_price()),
        'description' => $desc,
        // 'image'       => $image_url,
        'stock'       => $product->is_in_stock() ? 'In stock' : 'Out of stock',
        'url'         => get_permalink($product->get_id()),
        'rating'      => [
            'average' => $average_rating,
            'count'   => $rating_count,
        ],
    ];
}