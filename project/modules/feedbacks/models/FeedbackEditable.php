<?php

namespace app\modules\feedbacks\models;

use app\components\helpers\Password;

/**
 * FeedbackEditable represents the model behind the search form of `app\modules\feedbacks\models\Feedback`.
 */
class FeedbackEditable extends Feedback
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


    /**
     * @param $insert
     * @return bool
     */
    public function beforeSave($insert): bool
    {
        return parent::beforeSave($insert);
    }

}
