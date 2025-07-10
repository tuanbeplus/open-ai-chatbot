# OpenAI Chatbot for WordPress

A powerful WordPress plugin that integrates OpenAI's Assistant API to create an intelligent chatbot for your website.

## Description

OpenAI Chatbot is a WordPress plugin that leverages OpenAI's Assistant API to provide an advanced chatbot solution for your website. The plugin allows you to create and manage conversations with AI assistants, with support for vector store integration.

### Key Features

- **OpenAI Assistant Integration**: Seamless integration with OpenAI's Assistant API
- **Vector Store Support**: Enhanced context awareness through vector store integration
- **Customizable Chat Widget**: Modern and responsive chat interface
- **Suggested Questions**: Pre-configured questions to guide user interactions
- **Thread Management**: Maintains conversation context through thread management
- **Mobile Responsive**: Works seamlessly on all devices
- **Customizable Messages**: Set custom welcome messages and placeholders
- **WooCommerce AI Assistant**: Manage your WooCommerce store via chat—view cart, orders, featured/bestselling products, and add/remove/update cart items by product name

## Installation

1. Upload the `firstshot-ai-chatbot` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'First Shot AI Chatbot' in the admin menu to configure the plugin
4. Enter your OpenAI API key and Assistant ID
5. Customize the chat widget settings

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- OpenAI API key
- OpenAI Assistant ID
- jQuery (included with WordPress)

## Configuration

### API Settings

1. Go to 'AI Chatbot > Settings'
2. Enter your OpenAI API key
3. Enter your Assistant ID
4. Configure debug logging if needed

### Chat Widget Settings

1. Customize the chat title and welcome message
2. Set custom placeholder text
3. Configure suggested questions
4. Enable/disable debug logging

## WooCommerce Integration

The plugin now includes an AI-powered WooCommerce assistant. Users can:
- View their cart contents and order history
- Get their billing address and account details
- Discover bestselling and featured products
- Add, remove, or update products in their cart by name
- Empty their cart
All via natural chat interactions with the AI chatbot.

## Usage

### Shortcode

You can add the chat widget to any page or post using the shortcode:

```
[ai_assistant_chat]
```

### PHP Function

You can also add the chat widget programmatically:

```php
<?php echo do_shortcode('[ai_assistant_chat]'); ?>
```

## Support

For support, please visit our [GitHub repository](https://github.com/your-username/open-ai-chatbot) or contact us at support@example.com.

## License

This plugin is licensed under the GPL v2 or later.

## Credits

- Developed by Tuan Nguyen
- Uses OpenAI's Assistant API
- Built with WordPress best practices in mind

## Changelog

### 1.1.0
- WooCommerce AI assistant integration: cart, order, and product management via chat

### 1.0.0
- Initial release
- OpenAI Assistant API integration
- Chat widget implementation
- Settings page
- Thread management
- Vector store support 