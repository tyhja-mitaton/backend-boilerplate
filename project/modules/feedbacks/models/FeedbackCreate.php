<?php

namespace app\modules\feedbacks\models;

use app\components\helpers\Password;

/**
 * FeedbackSearch represents the model behind the search form of `app\modules\feedbacks\models\Feedback`.
 */
class FeedbackCreate extends Feedback
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }

}
