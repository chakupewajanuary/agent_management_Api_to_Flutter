<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DailyReconciliation extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'agent_id',
        // 'assistant_id',
        'recorded_by',
        'approved_by',

        'opening_cash_balance',
        'opening_float_balance',

        'closing_cash_balance',
        'closing_float_balance',

        // 'actual_balance',
        'total_opening_balance',
        'total_expenses',
        'total_closing_balance',

        'discrepancy',

        'discrepancy_reason',
        'type_status',
        'reconciliation_status',
        'reconciliation_date'
    ];

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    public function expenses()
    {
        return $this->hasMany(
            Expense::class,
            'daily_record_id'
        );
    }
    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
