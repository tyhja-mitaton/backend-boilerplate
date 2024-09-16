<?php

namespace app\modules\game\models\api;

use app\modules\game\models\Game;

/**
 * This is the view model class for table "game".
 */
class GameResource extends Game
{
    public function fields(): array
    {
        return [
            'question_number',
            'correct_answer_one',
            'correct_answer_two',
            'answer_one',
            'answer_two',
            'is_correct_answer',
            'created_at',
            'updated_at',
        ];
    }
}
