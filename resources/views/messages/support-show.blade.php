@extends('layouts.dashboard')

@section('title', 'AgriHub Support')

@section('content')
    @php($contact = $isAdmin ? $complaint->user : $complaint->responses->where('sender_role', 'admin')->last()?->admin)
    @php($contactName = $contact?->name ?? 'AgriHub Admin')
    <section class="messages-page customer-messages-page">
        <div class="customer-thread-heading">
            <a class="customer-thread-back" aria-label="Back to messages" href="{{ route('messages.index') }}">
                <img src="{{ asset('images/agrihub/conversation-back-icon.png') }}" alt="">
            </a>
            @if ($contact?->profile_photo_path)
                <img class="message-icon message-avatar" src="{{ asset('storage/'.$contact->profile_photo_path) }}" alt="{{ $contactName }} profile photo">
            @else
                <div class="message-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($contactName, 0, 1)) }}</div>
            @endif
            <div>
                <h2>{{ $contactName }}</h2>
                <p class="customer-provider-profile">Report: {{ $complaint->subject }}</p>
            </div>
        </div>

        <div class="customer-thread support-message-thread">
            <article class="customer-chat-message sent support-report-message">
                <strong>{{ $isAdmin ? $complaint->user->name : 'Your report' }}</strong>
                <p>{{ $complaint->message }}</p>
                <time datetime="{{ $complaint->created_at->toIso8601String() }}">{{ $complaint->created_at->format('M j, Y g:i A') }}</time>
            </article>
            @forelse ($complaint->conversationResponses() as $complaintResponse)
                @php($isReporterMessage = $complaintResponse->sender_role === 'reporter')
                <article class="customer-chat-message {{ $isReporterMessage ? 'sent support-report-message' : 'received support-admin-message' }}">
                    <strong>{{ $isReporterMessage ? ($isAdmin ? $complaint->user->name : 'You') : 'AgriHub Admin' }}</strong>
                    <p>{{ $complaintResponse->body }}</p>
                    @if ($complaintResponse->created_at)
                        <time datetime="{{ $complaintResponse->created_at->toIso8601String() }}">{{ $complaintResponse->created_at->format('M j, Y g:i A') }}</time>
                    @endif
                </article>
            @empty
                <p class="customer-thread-empty">The Admin has not replied to this report yet.</p>
            @endforelse
        </div>
        @unless ($isAdmin)
            <form class="customer-message-compose" method="POST" action="{{ route('messages.support.reply', $complaint) }}">
                @csrf
                <label class="sr-only" for="support-reply-body">Reply to AgriHub Admin</label>
                <textarea id="support-reply-body" name="body" rows="2" maxlength="5000" placeholder="Type a message..." required>{{ old('body') }}</textarea>
                <button type="submit" class="btn btn-primary">Send</button>
                @error('body')
                    <p class="field-error-msg">{{ $message }}</p>
                @enderror
            </form>
        @endunless
    </section>
@endsection
