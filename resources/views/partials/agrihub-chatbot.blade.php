<div
    class="agrihub-chatbot"
    data-agrihub-chatbot
    data-history-url="{{ route('assistant.chat.history') }}"
    data-message-url="{{ route('assistant.chat.store') }}"
    data-welcome="{{ $isProvider ? 'Hi! Ask me about your listings, booking requests, transportation services, or profile.' : 'Hi! Ask me about equipment rentals, bookings, transportation services, or your profile.' }}"
>
    <section class="agrihub-chatbot-panel" id="agrihub-chatbot-panel" aria-label="AgriHub Assistant" aria-hidden="true" hidden>
        <header class="agrihub-chatbot-header">
            <div>
                <h2>AgriHub Assistant</h2>
                <p>Groq-powered help for AgriHub</p>
            </div>
            <button type="button" class="agrihub-chatbot-close" data-chat-close aria-label="Close AgriHub Assistant">×</button>
        </header>
        <div class="agrihub-chatbot-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions"></div>
        <div class="agrihub-chatbot-suggestions" data-chat-suggestions aria-label="Suggested questions">
            @if ($isProvider)
                <button type="button" data-chat-suggestion="Do I have pending booking requests?">Pending requests</button>
                <button type="button" data-chat-suggestion="How do I update equipment availability?">Equipment availability</button>
                <button type="button" data-chat-suggestion="How do I manage transportation requests?">Trip requests</button>
            @else
                <button type="button" data-chat-suggestion="How do I book equipment?">Book equipment</button>
                <button type="button" data-chat-suggestion="Find available equipment and prices">Find equipment</button>
                <button type="button" data-chat-suggestion="How do I request transportation?">Transportation</button>
            @endif
        </div>
        <p class="agrihub-chatbot-privacy">Do not share passwords or API keys. Questions are processed by Groq.</p>
        <form class="agrihub-chatbot-form" method="POST" action="{{ route('assistant.chat.store') }}" data-chat-form>
            @csrf
            <label class="sr-only" for="agrihub-chatbot-input">Ask an AgriHub question</label>
            <input id="agrihub-chatbot-input" type="text" name="message" maxlength="2000" autocomplete="off" placeholder="Ask about AgriHub..." required>
            <button type="submit" data-chat-send>Send</button>
        </form>
        <p class="agrihub-chatbot-status" data-chat-status role="status" aria-live="polite"></p>
    </section>
    <button
        type="button"
        class="agrihub-chatbot-launcher"
        data-chat-open
        aria-label="Open AgriHub Assistant"
        aria-controls="agrihub-chatbot-panel"
        aria-expanded="false"
    >
        <span aria-hidden="true">✦</span>
        <span class="agrihub-chatbot-launcher-label">Ask AgriHub</span>
    </button>
</div>
<script src="{{ asset('js/agrihub-chatbot.js') }}?v={{ filemtime(public_path('js/agrihub-chatbot.js')) }}" defer></script>
