<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $tp_exercise_id
 * @property int $hint_index
 */
class TpHintReveal extends Model
{
    protected $fillable = ['user_id', 'tp_exercise_id', 'hint_index'];
}
