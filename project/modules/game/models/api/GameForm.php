<?php

namespace app\modules\game\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\game\models\Game;
use app\modules\profiles\models\Profile;
use Yii;

/**
 * This is the model form class for API.
 */
class GameForm extends Game
{
    public function fields(): array
    {
        return [
            'question_number',
            'correct_answer_one',
            'correct_answer_two',
            'answer_one',
            'answer_two',
        ];
    }

    public function beforeValidate()
    {
        $profile = Profile::findOne(Yii::$app->user->id);
        if (self::find()->where(['profile_id' => $profile->id])->andWhere(['question_number' => $this->question_number])->exists()) {
            throw new \yii\web\HttpException(409, 'Ответ уже был дан');
        }
        if (!empty($profile)) {
            $this->profile_id = $profile->id;
            $this->fingerprint = $profile->generateFingerprint(md5($profile->id));
        }
        $this->ip_address = Yii::$app->request->getUserIP();
        if ($this->correct_answer_one === $this->answer_one && $this->correct_answer_two === $this->answer_two) {
            $this->is_correct_answer = true;
        } else {
            $this->is_correct_answer = false;
        }
        return parent::beforeValidate();
    }
}
