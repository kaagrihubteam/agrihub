@extends('layouts.dashboard')

@section('title', 'Messages')

@section('content')
    <section class="messages-page customer-messages-page">
        <div class="messages-heading">
            <h2>Messages</h2>
            @unless ($isAdmin)
                <div style="flex:1; min-width:0; margin:0 16px;">
                    <input type="search"
                           id="global-message-search"
                           placeholder="Search conversations..."
                           aria-label="Search conversations"
                           value="{{ $search ?? '' }}"
                           maxlength="120"
                           autocomplete="off"
                           style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff;">
                </div>
            @endunless
            <span class="explore-count">{{ $conversationCount }} {{ $conversationCount === 1 ? 'conversation' : 'conversations' }}</span>
        </div>
        <div id="message-search-feedback" role="status" aria-live="polite"></div>
        <div class="message-list customer-conversation-list">
            @if ($conversations->isEmpty() && $supportReports->isEmpty())
                <div class="panel empty-state">
                    @if (!empty($search))
                        No matching conversations found.
                    @else
                    {{ auth()->user()->role === 'provider' ? 'You have no customer messages yet.' : (auth()->user()->role === 'admin' ? 'There are no messages yet.' : 'You have no provider messages yet.') }}
                    @endif
                </div>
            @endif
            @foreach ($supportReports as $supportReport)
                @php($supportAdmin = $supportReport->responses->where('sender_role', 'admin')->last()?->admin)
                @php($latestSupportMessage = $supportReport->responses->last())
                @php($latestSupportMessageAt = $latestSupportMessage?->created_at ?? $supportReport->responded_at)
                <div class="customer-message customer-conversation support-conversation">
                    <a class="customer-conversation-open" href="{{ route('messages.support.show', $supportReport) }}">
                        @if ($supportAdmin?->profile_photo_path)
                            <img class="message-icon message-avatar" src="{{ asset('storage/'.$supportAdmin->profile_photo_path) }}" alt="{{ $supportAdmin->name }} profile photo">
                        @else
                            <span class="message-icon" aria-hidden="true">{{ $supportAdmin ? mb_strtoupper(mb_substr($supportAdmin->name, 0, 1)) : 'A' }}</span>
                        @endif
                        <span class="message-content">
                            <span class="message-topline">
                                <strong>AgriHub Admin <span>(Support)</span></strong>
                                <time datetime="{{ $latestSupportMessageAt->toIso8601String() }}">{{ $latestSupportMessageAt->format('M j') }}</time>
                            </span>
                            <span class="customer-conversation-preview">{{ $latestSupportMessage?->body ?? $supportReport->admin_response }}</span>
                        </span>
                    </a>
                    <div class="customer-conversation-delete">
                        <button
                            class="customer-conversation-delete-button"
                            type="button"
                            data-open-modal="delete-conversation-confirmation"
                            data-delete-conversation-trigger
                            data-delete-url="{{ route('messages.support.destroy', $supportReport) }}"
                            data-contact-name="AgriHub Admin (Support)"
                            aria-label="Delete conversation with AgriHub Admin Support"
                            title="Delete conversation"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18" />
                                <path d="M8 6V4h8v2" />
                                <path d="m19 6-1 14H6L5 6" />
                                <path d="M10 11v5M14 11v5" />
                            </svg>
                        </button>
                    </div>
                </div>
            @endforeach
            @foreach ($conversations as $conversation)
                @php($contact = auth()->user()->role === 'provider' ? $conversation->customer : $conversation->provider)
                <div class="customer-message customer-conversation">
                    <a class="customer-conversation-open" href="{{ route('messages.show', $conversation) }}">
                        @if ($contact->profile_photo_path)
                            <img class="message-icon message-avatar" src="{{ asset('storage/'.$contact->profile_photo_path) }}" alt="{{ $contact->name }} profile photo">
                        @else
                            <span class="message-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($contact->name, 0, 1)) }}</span>
                        @endif
                        <span class="message-content">
                            <span class="message-topline">
                                <strong>{{ $contact->name }} <span>({{ $contact->role === 'user' ? 'Farmer' : 'Provider' }})</span></strong>
                                <time datetime="{{ $conversation->updated_at->toIso8601String() }}">{{ $conversation->updated_at->format('M j') }}</time>
                            </span>
                            <span class="customer-conversation-preview">{{ $conversation->messages->first()?->body ?? 'No messages yet' }}</span>
                        </span>
                    </a>
                    @unless ($isAdmin)
                        <div class="customer-conversation-delete">
                            <button
                                class="customer-conversation-delete-button"
                                type="button"
                                data-open-modal="delete-conversation-confirmation"
                                data-delete-conversation-trigger
                                data-delete-url="{{ route('messages.destroy', $conversation) }}"
                                data-contact-name="{{ $contact->name }}"
                                aria-label="Delete conversation with {{ $contact->name }}"
                                title="Delete conversation"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18" />
                                    <path d="M8 6V4h8v2" />
                                    <path d="m19 6-1 14H6L5 6" />
                                    <path d="M10 11v5M14 11v5" />
                                </svg>
                            </button>
                        </div>
                    @endunless
                </div>
            @endforeach
        </div>
        @unless ($isAdmin)
            <div
                class="modal hidden customer-conversation-delete-modal"
                id="delete-conversation-confirmation"
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-conversation-confirmation-title"
                aria-describedby="delete-conversation-confirmation-description"
            >
                <div class="modal-backdrop" data-close-modal="delete-conversation-confirmation" aria-hidden="true"></div>
                <section class="modal-dialog">
                    <div class="modal-header">
                        <h3 id="delete-conversation-confirmation-title">Delete conversation?</h3>
                        <button class="modal-close" type="button" data-close-modal="delete-conversation-confirmation" aria-label="Close delete confirmation">×</button>
                    </div>
                    <p class="customer-conversation-delete-copy" id="delete-conversation-confirmation-description">
                        Remove the conversation with <strong data-delete-conversation-contact></strong> from your list? This only hides it for you and does not delete the message history.
                    </p>
                    <div class="modal-actions">
                        <button class="btn btn-outline" type="button" data-close-modal="delete-conversation-confirmation">Cancel</button>
                        <form method="POST" action="#" data-delete-conversation-form>
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" type="submit">Delete conversation</button>
                        </form>
                    </div>
                </section>
            </div>
        @endunless
        @if ($conversations->hasPages())
            <div class="pagination-wrap">{{ $conversations->links() }}</div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        const deleteConversationForm = document.querySelector('[data-delete-conversation-form]');
        const deleteConversationContact = document.querySelector('[data-delete-conversation-contact]');

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-delete-conversation-trigger]');

            if (!trigger || !deleteConversationForm || !deleteConversationContact) {
                return;
            }

            deleteConversationForm.action = trigger.dataset.deleteUrl;
            deleteConversationContact.textContent = trigger.dataset.contactName;
        });

        (() => {
            const input = document.getElementById('global-message-search');
            if (!input) return;

            const page = document.querySelector('.messages-page');
            const feedback = document.getElementById('message-search-feedback');
            let timer;
            let controller;
            let version = 0;

            async function loadResults(url, currentVersion) {
                controller = new AbortController();

                try {
                    const response = await fetch(url, {
                        signal: controller.signal,
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    });

                    if (!response.ok) throw new Error('Search failed');

                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    if (currentVersion !== version) return;

                    const results = doc.querySelector('.customer-conversation-list');
                    const count = doc.querySelector('.messages-heading .explore-count');

                    if (!results || !count) throw new Error('Invalid response');

                    page.querySelector('.customer-conversation-list').innerHTML = results.innerHTML;
                    page.querySelector('.messages-heading .explore-count').textContent = count.textContent;

                    page.querySelector('.pagination-wrap')?.remove();

                    const pagination = doc.querySelector('.messages-page .pagination-wrap');
                    if (pagination) {
                        page.appendChild(document.importNode(pagination, true));
                    }

                    feedback.textContent = '';
                } catch (error) {
                    if (error.name !== 'AbortError' && currentVersion === version) {
                        feedback.textContent = 'Unable to load results. Please try again.';
                    }
                }
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                controller?.abort();

                const currentVersion = ++version;

                timer = setTimeout(() => {
                    const url = new URL(window.location.href);
                    url.search = '';
                    url.searchParams.set('search', input.value.trim());

                    loadResults(url, currentVersion);
                }, 300);
            });

            page.addEventListener('click', (event) => {
                const link = event.target.closest('.pagination-wrap a');
                if (!link) return;

                event.preventDefault();
                clearTimeout(timer);
                controller?.abort();

                loadResults(link.href, ++version);
            });
        })();
    </script>
@endpush
