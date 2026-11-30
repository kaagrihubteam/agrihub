(() => {
    const widget = document.querySelector('[data-agrihub-chatbot]');

    if (!widget) {
        return;
    }

    const panel = widget.querySelector('#agrihub-chatbot-panel');
    const launcher = widget.querySelector('[data-chat-open]');
    const closeButton = widget.querySelector('[data-chat-close]');
    const messages = widget.querySelector('[data-chat-messages]');
    const suggestions = widget.querySelector('[data-chat-suggestions]');
    const form = widget.querySelector('[data-chat-form]');
    const input = widget.querySelector('#agrihub-chatbot-input');
    const sendButton = widget.querySelector('[data-chat-send]');
    const status = widget.querySelector('[data-chat-status]');
    const csrfToken = form.querySelector('input[name="_token"]')?.value ?? '';
    let historyLoaded = false;
    let historyRequest = null;
    let isSending = false;

    const addMessage = (content, role) => {
        const message = document.createElement('div');
        message.className = `agrihub-chatbot-message agrihub-chatbot-message-${role}`;
        message.textContent = content;
        messages.append(message);
        messages.scrollTop = messages.scrollHeight;
    };

    const loadHistory = () => {
        if (historyLoaded) {
            return Promise.resolve();
        }

        if (historyRequest) {
            return historyRequest;
        }

        historyRequest = fetch(widget.dataset.historyUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(async (response) => {
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload.message || 'Could not load the conversation.');
                }

                if (Array.isArray(payload.messages) && payload.messages.length > 0) {
                    payload.messages.forEach((message) => {
                        if (
                            message
                            && ['user', 'assistant'].includes(message.role)
                            && typeof message.content === 'string'
                        ) {
                            addMessage(message.content, message.role);
                        }
                    });
                    suggestions.hidden = true;
                } else {
                    addMessage(widget.dataset.welcome, 'assistant');
                }

                historyLoaded = true;
            })
            .catch((error) => {
                addMessage(widget.dataset.welcome, 'assistant');
                status.textContent = error.message || 'Could not load the conversation.';
                historyLoaded = true;
            })
            .finally(() => {
                historyRequest = null;
            });

        return historyRequest;
    };

    const openPanel = async () => {
        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        launcher.setAttribute('aria-expanded', 'true');
        await loadHistory();
        input.focus();
    };

    const closePanel = () => {
        panel.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    };

    launcher.addEventListener('click', openPanel);
    closeButton.addEventListener('click', closePanel);

    widget.querySelectorAll('[data-chat-suggestion]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.dataset.chatSuggestion;
            form.requestSubmit();
        });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();

        if (!message || isSending) {
            return;
        }

        await loadHistory();
        isSending = true;
        status.textContent = '';
        suggestions.hidden = true;
        addMessage(message, 'user');
        input.value = '';

        const typing = document.createElement('div');
        typing.className = 'agrihub-chatbot-message agrihub-chatbot-typing';
        typing.textContent = 'AgriHub Assistant is typing...';
        typing.setAttribute('aria-label', 'Assistant is typing');
        messages.append(typing);
        messages.scrollTop = messages.scrollHeight;
        sendButton.disabled = true;

        try {
            const response = await fetch(widget.dataset.messageUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message }),
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const errorMessage = response.status === 429
                    ? 'You are sending messages too quickly. Please wait a moment and try again.'
                    : payload.message || 'AgriHub Assistant could not respond. Please try again.';
                throw new Error(errorMessage);
            }

            addMessage(payload.reply || 'Please rephrase your AgriHub question.', 'assistant');
        } catch (error) {
            status.textContent = error.message || 'AgriHub Assistant could not respond. Please try again.';
        } finally {
            typing.remove();
            sendButton.disabled = false;
            isSending = false;
            input.focus();
        }
    });
})();
