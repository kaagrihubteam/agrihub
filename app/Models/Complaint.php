<?php

namespace App\Models;

use Database\Factories\ComplaintFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_IN_REVIEW,
        self::STATUS_RESOLVED,
    ];

    protected $fillable = [
        'user_id',
        'reporter_role',
        'subject',
        'message',
        'admin_response',
        'responded_at',
        'support_messages_hidden_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'support_messages_hidden_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ComplaintResponse::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return Collection<int, ComplaintResponse>
     */
    public function conversationResponses(): Collection
    {
        $responses = $this->responses;

        if ($responses->isNotEmpty() || ! filled($this->admin_response)) {
            return $responses;
        }

        $legacyResponse = new ComplaintResponse(['body' => $this->admin_response]);
        $legacyResponse->setAttribute('created_at', $this->responded_at ?? $this->updated_at ?? $this->created_at);

        return new Collection([$legacyResponse]);
    }
}
