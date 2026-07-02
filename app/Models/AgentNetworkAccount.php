<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class AgentNetworkAccount extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'agent_id','network_id','agent_code',
        'network_account_name','registered_phone','current_float_balance'
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function network()
    {
        return $this->belongsTo(Network::class);
    }

    public function floatLogs()
{
    return $this->hasMany(FloatLog::class);
}
}
