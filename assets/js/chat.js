jQuery(document).ready(function($) {
    const chatContainer = $('#ai-chat-container');
    const messagesContainer = $('#ai-chat-messages');
    const userInput = $('#ai-user-message');
    const sendButton = $('#ai-send-button');
    const MAX_CHARS = 200;
    let charLimitExceeded = false;

    // Get thread ID and assistant ID from data attribute or localStorage
    let threadId = chatContainer.data('thread-id') || localStorage.getItem('ai_chatbot_thread_id');
    let assistantId = chatContainer.data('assistant-id') || localStorage.getItem('ai_chatbot_thread_assistant_id');

    // Function to save thread ID and assistant ID
    function saveThreadAndAssistantId(thread, assistant) {
        threadId = thread;
        assistantId = assistant;
        localStorage.setItem('ai_chatbot_thread_id', thread);
        localStorage.setItem('ai_chatbot_thread_assistant_id', assistant);
    }

    // Before sending a message, check if assistant ID changed for guests
    function ensureThreadForCurrentAssistant() {
        const currentAssistantId = chatContainer.data('assistant-id');
        if (!chatContainer.data('thread-id')) { // Only for guests
            if (assistantId && currentAssistantId && assistantId !== currentAssistantId) {
                // Assistant changed, clear thread
                threadId = null;
                localStorage.removeItem('ai_chatbot_thread_id');
            }
            // Always update stored assistant ID
            assistantId = currentAssistantId;
            localStorage.setItem('ai_chatbot_thread_assistant_id', assistantId);
        }
    }

    // Show AI first message after 2s
    setTimeout(function() {
        $('.ai-message.first-message').show();
    }, 2000);

    // Click suggested questions
    $(document).on('click', '.suggested-question', function() {
        userInput.val($(this).text());
        sendMessage();
    });

    // Auto-resize textarea
    function autoResizeTextarea() {
        userInput.css('height', '70px');
        userInput.css('height', userInput[0].scrollHeight + 'px');
    }

    // Validate character count and show/hide warning
    function validateCharCount() {
        const currentChars = userInput.val().length;
        const charCountDisplay = $('#char-count-display');
        
        if (!charCountDisplay.length) {
            userInput.after('<div id="char-count-display"></div>');
        }

        $('#char-count-display').text(`${currentChars}/${MAX_CHARS} characters`);

        if (currentChars > MAX_CHARS) {
            if (!charLimitExceeded) {
                charLimitExceeded = true;
                sendButton.prop('disabled', true);
                userInput.addClass('char-limit-exceeded');
                $('#char-count-display').css('color', '#d7451e').append('<span style="margin-left: 5px;">(Limit exceeded)</span>');
            }
            return false;
        } else {
            if (charLimitExceeded) {
                charLimitExceeded = false;
                sendButton.prop('disabled', false);
                userInput.removeClass('char-limit-exceeded');
                $('#char-count-display').css('color', '#bbb').find('span').remove();
            }
            return true;
        }
    }

    // Function to add message to chat, auto-linking URLs
    function addMessage(content, isUser = false) {
        const urlRegex = /(\b(https?:\/\/|www\.)[^\s<>()]+(?:\([^\s<>()]*\)[^\s<>()]*)*)/gi;
        const linkedContent = content.replace(urlRegex, function (url) {
            let trailing = '';
            while (/[),.;!?]$/.test(url)) {
                trailing = url.slice(-1) + trailing;
                url = url.slice(0, -1);
            }
            let href = url;
            if (!href.match(/^https?:\/\//i)) {
                href = 'http://' + href;
            }
            return `<a href="${href}" target="_blank" rel="noopener noreferrer">${url}</a>${trailing}`;
        });
        const messageDiv = $('<div>').addClass('chat-message').addClass(isUser ? 'user-message' : 'ai-message');
        const contentDiv = $('<div>').addClass('message-content').html(linkedContent);
        messageDiv.append(contentDiv);
        messagesContainer.append(messageDiv);
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }

    // Show loading state
    function showLoading() {
        const loadingDiv = $('<div>')
            .addClass('chat-message ai-message loading')
            .html('<div class="message-content"><div class="typing-indicator"><span></span><span></span><span></span></div></div>');
        messagesContainer.append(loadingDiv);
        scrollToBottom();
        return loadingDiv;
    }

    // Scroll to bottom of chat
    function scrollToBottom() {
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }

    // Function to send message
    function sendMessage() {
        ensureThreadForCurrentAssistant();
        if (!validateCharCount()) return;
        
        const message = userInput.val().trim();
        let isRequestsLimited = false;
        if (!message) return;

        // Add user message to chat
        addMessage(message, true);
        userInput.val('').focus();

        // Show loading state
        sendButton.prop('disabled', true);

        // show loading indicator
        const loadingDiv = showLoading();

        // Send message to server
        $.ajax({
            url: OpenAIChat.ajax_url,
            type: 'POST',
            data: {
                action: 'open_ai_send_message',
                nonce: OpenAIChat.nonce,
                message: message,
                thread_id: threadId
            },
            success: function(response) {
                // remove loading indicator
                loadingDiv.remove();

                if (response.success) {
                    // Save thread ID if it's new
                    if (!threadId) {
                        saveThreadAndAssistantId(response.data.thread_id, assistantId);
                    }
                    // Add AI response to chat
                    addMessage(response.data.reply);
                }
                else {
                    addMessage('Sorry, there was an error processing your request. Please try again.');
                }
            },
            error: function() {
                addMessage('Sorry, there was an error connecting to the server. Please try again.');
            },
            complete: function() {
                if (isRequestsLimited === true) {
                    sendButton.prop('disabled', true);
                }
                else {
                    sendButton.prop('disabled', false);
                }
            }
        });
    }

    // Event listeners
    sendButton.on('click', sendMessage);
    userInput.on('keypress', function(e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    userInput.on('input', function() {
        autoResizeTextarea();
        validateCharCount();
    });
    
    userInput.on('paste', function() {
        setTimeout(function() {
            autoResizeTextarea();
            validateCharCount();
        }, 10);
    });
    
    userInput.on('cut', function() {
        setTimeout(function() {
            autoResizeTextarea();
            validateCharCount();
        }, 10);
    });
    
    userInput.on('drop', function() {
        setTimeout(function() {
            autoResizeTextarea();
            validateCharCount();
        }, 10);
    });
    
    userInput.on('keydown', function(e) {
        if (e.key === 'Backspace' || e.key === 'Delete') {
            setTimeout(function() {
                autoResizeTextarea();
                validateCharCount();
            }, 10);
        }
    });

    // Track if messages have been loaded
    let messagesLoaded = false;

    // Function to load messages via AJAX
    function loadThreadMessages() {
        if (messagesLoaded) return;
        messagesLoaded = true;
        messagesContainer.html('<div class="chat-message ai-message loading"><div class="message-content"><div class="typing-indicator"><span></span><span></span><span></span></div></div></div>');
        $.ajax({
            url: OpenAIChat.ajax_url,
            type: 'POST',
            data: {
                action: 'open_ai_load_messages',
                nonce: chatContainer.data('nonce')
            },
            success: function(response) {
                if (response.success && response.data && response.data.html) {
                    messagesContainer.html(response.data.html);
                } else {
                    messagesContainer.html('<div class="chat-message ai-message"><div class="message-content">Sorry, could not load previous messages.</div></div>');
                }
                // Auto scroll to bottom of chat after load page
                setTimeout(function() {
                    scrollToBottom();
                }, 100);
            },
            error: function() {
                messagesContainer.html('<div class="chat-message ai-message"><div class="message-content">Sorry, there was an error loading messages.</div></div>');
            }
        });
    }

    // Click chatbox button and persist active status in localStorage
    $(document).on('click', '#ai-chatbox-button', function() {
        let $button = $(this);
        let $chatContainer = $('#ai-chat-container');
        $button.toggleClass('active');
        $chatContainer.toggleClass('active');
        // Save state to localStorage
        let isActive = $button.hasClass('active') && $chatContainer.hasClass('active');
        localStorage.setItem('aiChatActive', isActive ? '1' : '0');
        // Load messages if opening
        if (isActive) {
            loadThreadMessages();
        }
    });

    // On page load, restore active status from localStorage
    if (localStorage.getItem('aiChatActive') === '1') {
        $('#ai-chatbox-button').addClass('active');
        $('#ai-chat-container').addClass('active');
        loadThreadMessages();
    }
});
