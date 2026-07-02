<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FloatLog extends Model
{
    //

    use HasFactory;

    protected $fillable = [
        'network_account_id',
        'previous_balance',
        'new_balance',
        'change_amount',
        'change_type',
        'related_transaction_id'
    ];

    public function networkAccount()
    {
        return $this->belongsTo(AgentNetworkAccount::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'related_transaction_id');
    }

    
}
