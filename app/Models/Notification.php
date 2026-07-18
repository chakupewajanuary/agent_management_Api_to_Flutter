<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [

        'user_id',

        'title',

        'message',

        'notification_type',

        'priority',

        'action',

        'reference_id',

        'is_read',

        'is_deleted',
    ];

    protected $casts = [

        'is_read' => 'boolean',

        'is_deleted' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}