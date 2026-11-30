<?php

namespace App\Models;

use Database\Factories\ComplaintResponseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintResponse extends Model
{
    public const SENDER_ADMIN = 'admin';

    public const SENDER_REPORTER = 'reporter';

    /** @use HasFactory<ComplaintResponseFactory> */
    use HasFactory;

    protected $attributes = [
        'sender_role' => self::SENDER_ADMIN,
    ];

    protected $fillable = ['complaint_id', 'admin_id', 'sender_role', 'body'];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
