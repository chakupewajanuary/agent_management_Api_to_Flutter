<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Expense extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'daily_record_id',
        'expense_type',
        'amount',
        'description',
        'recorded_by',
        'approved_by',
        'status',
        'expense_date'
    ];

    // Daily Record
    public function dailyRecord()
    {
        return $this->belongsTo(
            DailyReconciliation::class,
            'daily_record_id'
        );
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

