<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Questionnaires extends Model
{

    protected $table = 'questionnaires';
    protected $primaryKey = 'questionnaires_id';
    public $timestamps = false;

    protected $fillable = ['subject_id', 'semester_id'];

    public function questions() {
        return $this->hasMany(Questionnaire_Question::class, 'questionnaires_id');
    }

}
