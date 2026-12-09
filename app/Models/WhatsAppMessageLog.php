<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessageLog extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_message_logs';

    protected $fillable = [
        'user_id',
        'sent_by',
        'recipient_name',
        'recipient_phone',
        'message_type',
        'event_key',
        'template_name',
        'params_json',
        'message_body',
        'status',
        'provider_message_id',
        'http_status',
        'error_message',
        'response_json',
    ];

    protected $casts = [
        'params_json' => 'array',
        'response_json' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
