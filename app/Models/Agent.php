<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    //
    use HasFactory;
    
    protected $fillable = [
        'user_id','business_name','business_location','national_id','business_license','tin_number'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function networks()
    {
        return $this->hasMany(AgentNetworkAccount::class);
    }
}
