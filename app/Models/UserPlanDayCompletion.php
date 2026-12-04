<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPlanDayCompletion extends Model
{
    protected $fillable = ['workout_plan_id', 'day_number', 'completed_at'];
}