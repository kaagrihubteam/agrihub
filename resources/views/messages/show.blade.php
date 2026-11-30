@extends('layouts.dashboard')

@section('title', 'Messages')

@section('content')
    @php($contact = auth()->id() === $conversation->provider_id ? $conversation->customer : $conversation->provider)
    <section class="messages-page customer-messages-page">
        <div class="customer-thread-heading">
            <a class="customer-thread-back" aria-label="Back to messages" href="{{ route('messages.index') }}">
                <img src="{{ asset('images/agrihub/conversation-back-icon.png') }}" alt="">
            </a>
            @if ($contact->profile_photo_path)
                <img class="message-icon message-avatar" src="{{ asset('storage/'.$contact->profile_photo_path) }}" alt="{{ $contact->name }} profile photo">
            @else
                <div class="message-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($contact->name, 0, 1)) }}</div>
            @endif
            <div>
                <h2>{{ $contact->name }} <span>({{ $contact->role === 'user' ? 'Farmer' : 'Provider' }})</span></h2>
                @if (auth()->id() === $conversation->customer_id)
                    <p class="customer-provider-profile">
                        {{ collect([$contact->email, $contact->contact_number, $contact->address])->filter()->implode(' · ') }}
                    </p>
                @endif
                @if ($conversation->equipment)
                    <p class="customer-provider-profile">About: {{ $conversation->equipment->name }}</p>
                @endif
            </div>
        </div>

        <div class="customer-thread">
            @forelse ($conversation->messages as $message)
                <article class="customer-chat-message {{ $message->sender_id === auth()->id() ? 'sent' : 'received' }}">
                    <p>{{ $message->body }}</p>
                    <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('M j, g:i A') }}</time>
                </article>
            @empty
                <p class="customer-thread-empty">Start your conversation with {{ $contact->name }}.</p>
            @endforelse
        </div>

        <form class="customer-message-compose" method="POST" action="{{ route('messages.store', $conversation) }}">
            @csrf
            <label class="sr-only" for="thread-message-body">Message to {{ $contact->name }}</label>
            <textarea id="thread-message-body" name="body" rows="2" maxlength="2000" placeholder="Type a message..." required>{{ old('body') }}</textarea>
            <button type="submit" class="btn btn-primary">Send</button>
        </form>
    </section>
@endsection
