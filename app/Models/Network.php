<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Network extends Model
{
    //

    use HasFactory;

    protected $fillable = [
        'network_name','service_brand'
    ];

    public function accounts()
    {
        return $this->hasMany(AgentNetworkAccount::class);
    }
}
