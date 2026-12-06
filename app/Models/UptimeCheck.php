<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['status', 'http_status', 'response_ms', 'reason', 'checked_at'])]
class UptimeCheck extends Model
{
    public $timestamps = false;
}
