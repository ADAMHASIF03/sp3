<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'question_id';
    public $incrementing = false;   // you assign IDs explicitly
    public $timestamps = false;     // no created_at/updated_at columns
    protected $fillable = ['question_id', 'question_text', 'order_no'];


    public function questionnaireItems()
    {
        return $this->hasMany(Questionnaire_Question::class, 'question_id', 'question_id');
    }
}
