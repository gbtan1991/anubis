<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'role'])]
class WorkspaceMembership extends Model
{
    public const OWNER = 'owner';
}
