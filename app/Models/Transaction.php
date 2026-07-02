<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'transaction_reference',
        'transaction_type','amount','commission','vat',
        'customer_name','customer_phone',
        'network_account_id','performed_by',
        'transaction_status'
    ];

    public function networkAccount()
    {
        return $this->belongsTo(AgentNetworkAccount::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function floatLog()
{
    return $this->hasOne(FloatLog::class, 'related_transaction_id');
}
}
