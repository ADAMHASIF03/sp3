<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Questionnaire_Question extends Model
{

    protected $table = 'questionnaire_question';
    protected $fillable = ['questionnaires_id', 'question_id', 'order_no'];
    public $timestamps = false;


    public function question() {
        return $this->belongsTo(Question::class, 'question_id', 'question_id');
    }

     public function questionnaire()
    {
        return $this->belongsTo(Questionnaires::class, 'questionnaires_id', 'questionnaires_id');
    }

}
