<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'question_id';


    public function questionnaireItems()
    {
        return $this->hasMany(Questionnaire_Question::class, 'question_id', 'question_id');
    }
}
