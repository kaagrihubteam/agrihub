@extends('layouts.dashboard')

@section('title', 'Report Management')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">Customer support</p>
            <p>Review reports submitted by Farmers and Providers and update their status.</p>
        </div>

        <div class="panel">
            <div class="admin-list-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.complaints.index') }}" data-admin-complaint-filter-form>
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search reports or accounts" aria-label="Search reports or accounts" data-admin-complaint-filter-search>
                    <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'newest' }}" data-admin-complaint-sort-value>
                    <button
                        type="button"
                        class="admin-complaint-sort-button"
                        data-admin-complaint-sort-toggle
                        aria-label="{{ ($filters['sort'] ?? 'newest') === 'newest' ? 'Newest first. Click to show oldest first.' : 'Oldest first. Click to show newest first.' }}"
                        title="{{ ($filters['sort'] ?? 'newest') === 'newest' ? 'Newest first. Click to show oldest first.' : 'Oldest first. Click to show newest first.' }}"
                    >
                        <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                            <path d="M5 2v12m0 0-2.5-2.5M5 14l2.5-2.5M11 14V2m0 0L8.5 4.5M11 2l2.5 2.5"></path>
                        </svg>
                    </button>
                    <select name="status" aria-label="Filter complaints by status" data-admin-complaint-filter-status>
                        @foreach (['all' => 'All statuses', 'open' => 'Open', 'in_review' => 'In review', 'resolved' => 'Resolved'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="admin-complaint-list">
                @forelse ($complaints as $complaint)
                    <article class="admin-complaint-card" id="complaint-{{ $complaint->id }}">
                        <div class="admin-complaint-heading">
                            <div>
                                <span class="admin-complaint-reporter">{{ $complaint->reporter_role === 'user' ? 'Farmer' : ucfirst($complaint->reporter_role) }}</span>
                                <h3>{{ $complaint->user->name }}</h3>
                                <span>{{ $complaint->user->email }}</span>
                            </div>
                            <span class="badge badge-{{ $complaint->status === 'resolved' ? 'success' : ($complaint->status === 'in_review' ? 'primary' : 'neutral') }}">{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</span>
                        </div>
                        <div class="admin-complaint-message">
                            <h4>{{ $complaint->subject }}</h4>
                            <p>{{ $complaint->message }}</p>
                            <time datetime="{{ $complaint->created_at->toAtomString() }}">{{ $complaint->created_at->format('M j, Y g:i A') }}</time>
                        </div>
                        <button
                            class="admin-complaint-response-preview"
                            type="button"
                            data-open-modal="complaint-conversation-{{ $complaint->id }}"
                            aria-label="Open response conversation for {{ $complaint->subject }}"
                        >
                            <span class="admin-complaint-response-preview-label">Response</span>
                            @php($latestComplaintMessage = $complaint->conversationResponses()->last()?->body ?? $complaint->admin_response)
                            <span class="admin-complaint-response-preview-text">{{ $latestComplaintMessage ?: 'No response yet. Click to reply.' }}</span>
                        </button>
                        <div class="admin-complaint-management">
                            <form class="user-access-form admin-complaint-status-form" method="POST" action="{{ route('admin.complaints.status', $complaint) }}">
                                @csrf
                                @method('PATCH')
                                <label for="complaint-status-{{ $complaint->id }}">Update status</label>
                                <select id="complaint-status-{{ $complaint->id }}" name="status" aria-label="Update status for {{ $complaint->subject }}">
                                    <option value="open" @selected($complaint->status === 'open')>Open</option>
                                    <option value="in_review" @selected($complaint->status === 'in_review')>In review</option>
                                    <option value="resolved" @selected($complaint->status === 'resolved')>Resolved</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                            </form>
                        </div>
                    </article>
                    <div
                        class="modal hidden admin-complaint-conversation-modal"
                        id="complaint-conversation-{{ $complaint->id }}"
                        data-close-on-button-only
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="complaint-conversation-title-{{ $complaint->id }}"
                    >
                        <div class="modal-backdrop" aria-hidden="true"></div>
                        <section class="modal-dialog admin-complaint-conversation-dialog">
                            <div class="modal-header">
                                <h3 id="complaint-conversation-title-{{ $complaint->id }}">Conversation with {{ $complaint->user->name }}</h3>
                                <button class="modal-close" type="button" data-close-modal="complaint-conversation-{{ $complaint->id }}" aria-label="Close conversation">×</button>
                            </div>
                            <div class="customer-thread support-message-thread">
                                <article class="customer-chat-message support-report-message">
                                    <strong>{{ $complaint->user->name }}</strong>
                                    <p class="support-report-subject">{{ $complaint->subject }}</p>
                                    <p>{{ $complaint->message }}</p>
                                    <time datetime="{{ $complaint->created_at->toIso8601String() }}">{{ $complaint->created_at->format('M j, Y g:i A') }}</time>
                                </article>
                                @forelse ($complaint->conversationResponses() as $complaintResponse)
                                    @php($isReporterMessage = $complaintResponse->sender_role === 'reporter')
                                    <article class="customer-chat-message {{ $isReporterMessage ? 'support-report-message' : 'support-admin-message' }}">
                                        <strong>{{ $isReporterMessage ? $complaint->user->name : 'AgriHub Admin' }}</strong>
                                        <p>{{ $complaintResponse->body }}</p>
                                        @if ($complaintResponse->created_at)
                                            <time datetime="{{ $complaintResponse->created_at->toIso8601String() }}">{{ $complaintResponse->created_at->format('M j, Y g:i A') }}</time>
                                        @endif
                                    </article>
                                @empty
                                    <p class="customer-thread-empty">No admin response yet.</p>
                                @endforelse
                            </div>
                            <form
                                class="customer-message-compose admin-complaint-response-compose"
                                method="POST"
                                action="{{ route('admin.complaints.response', $complaint) }}"
                                data-complaint-response-form
                                data-complaint-id="{{ $complaint->id }}"
                            >
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="complaint-response-{{ $complaint->id }}">Reply to report</label>
                                <textarea id="complaint-response-{{ $complaint->id }}" name="admin_response" rows="2" maxlength="5000" placeholder="Reply to report..." required>{{ old('admin_response') }}</textarea>
                                <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                                <p data-response-feedback role="status" aria-live="polite" hidden></p>
                            </form>
                        </section>
                    </div>
                @empty
                    <div class="empty-state">No reports found.</div>
                @endforelse
            </div>

            @if ($complaints->hasPages())
                <div class="pagination-wrap">{{ $complaints->links() }}</div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-complaint-response-form]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const submitButton = form.querySelector('button[type="submit"]');
                const textarea = form.querySelector('[name="admin_response"]');
                const feedback = form.querySelector('[data-response-feedback]');
                const thread = form.closest('.modal').querySelector('.support-message-thread');
                const complaintCard = document.getElementById(`complaint-${form.dataset.complaintId}`);
                const responsePreview = complaintCard.querySelector('.admin-complaint-response-preview-text');

                submitButton.disabled = true;
                form.setAttribute('aria-busy', 'true');
                feedback.hidden = true;
                feedback.textContent = '';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        const errors = Object.values(payload.errors || {}).flat();
                        feedback.textContent = errors.join(' ') || payload.message || 'Unable to send this reply. Please try again.';
                        feedback.setAttribute('role', 'alert');
                        feedback.hidden = false;
                        return;
                    }

                    if (typeof payload.response?.body !== 'string') {
                        throw new Error('The reply response was incomplete.');
                    }

                    thread.querySelector('.customer-thread-empty')?.remove();

                    const message = document.createElement('article');
                    message.className = 'customer-chat-message support-admin-message';

                    const sender = document.createElement('strong');
                    sender.textContent = 'AgriHub Admin';
                    message.append(sender);

                    const body = document.createElement('p');
                    body.textContent = payload.response.body;
                    message.append(body);

                    const time = document.createElement('time');
                    time.dateTime = payload.response.created_at;
                    time.textContent = payload.response.created_at_label;
                    message.append(time);
                    thread.append(message);
                    thread.scrollTop = thread.scrollHeight;

                    responsePreview.textContent = payload.response.body;
                    textarea.value = '';
                    feedback.textContent = '';
                    feedback.hidden = true;
                } catch (error) {
                    console.error('Complaint reply submission failed.', error);
                    feedback.textContent = 'Unable to send this reply. Check your connection and try again.';
                    feedback.setAttribute('role', 'alert');
                    feedback.hidden = false;
                } finally {
                    submitButton.disabled = false;
                    form.removeAttribute('aria-busy');
                }
            });
        });
    </script>
@endpush

@push('scripts')
    <script>
        const adminComplaintFilterForm = document.querySelector('[data-admin-complaint-filter-form]');
        const adminComplaintSearchInput = adminComplaintFilterForm?.querySelector('[data-admin-complaint-filter-search]');
        const adminComplaintStatusFilter = adminComplaintFilterForm?.querySelector('[data-admin-complaint-filter-status]');
        const adminComplaintSortValue = adminComplaintFilterForm?.querySelector('[data-admin-complaint-sort-value]');
        const adminComplaintSortToggle = adminComplaintFilterForm?.querySelector('[data-admin-complaint-sort-toggle]');
        let adminComplaintSearchTimeout;

        adminComplaintSearchInput?.addEventListener('input', () => {
            window.clearTimeout(adminComplaintSearchTimeout);
            adminComplaintSearchTimeout = window.setTimeout(() => adminComplaintFilterForm.requestSubmit(), 1000);
        });

        adminComplaintStatusFilter?.addEventListener('change', () => {
            window.clearTimeout(adminComplaintSearchTimeout);
            adminComplaintFilterForm.requestSubmit();
        });

        adminComplaintSortToggle?.addEventListener('click', () => {
            window.clearTimeout(adminComplaintSearchTimeout);
            adminComplaintSortValue.value = adminComplaintSortValue.value === 'newest' ? 'oldest' : 'newest';
            adminComplaintFilterForm.requestSubmit();
        });
    </script>
@endpush
