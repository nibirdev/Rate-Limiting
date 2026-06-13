<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsageLog extends Model
{
    //
    public $timestamps = false;
    protected $fillable = ['api_key', 'endpoint', 'status_code', 'created_at'];
}
