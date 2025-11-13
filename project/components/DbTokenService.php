<?php


namespace app\components;

use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileRefreshToken;
use Lcobucci\JWT\Token\Plain;
use Yii;
use yii\web\UnauthorizedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ServerErrorHttpException;

class DbTokenService
{
    /**
     * Генерация access JWT
     */
    public function generateJwt(Profile $profile): Plain
    {
        $jwt = Yii::$app->jwt;
        $signer = $jwt->getSigner();
        $key = $jwt->getSignerKey();
        $time = new \DateTimeImmutable();
        $params = Yii::$app->params['jwt'];

        $rawHash = Yii::$app->security->generateRandomString(32);
        $profile->updateAttributes([
            'token_hash' => hash('sha256', $rawHash),
        ]);

        return $jwt->getBuilder()
            ->issuedBy($params['issuer'])
            ->permittedFor($params['audience'])
            ->identifiedBy($params['id'], true)
            ->issuedAt($time)
            ->expiresAt($time->modify("+{$params['expire']} seconds"))
            ->withClaim('uid', $profile->id)
            ->withClaim('thash', $rawHash)
            ->getToken($signer, $key);
    }

    /**
     * Генерация refresh-токена + установка cookie
     * @throws ServerErrorHttpException
     */
    public function generateRefreshToken(Profile $profile): ProfileRefreshToken
    {
        do {
            $refreshToken = Yii::$app->security->generateRandomString(200);
            $exists = ProfileRefreshToken::find()
                ->where(['token' => $refreshToken])
                ->exists();
        } while ($exists);

        $refresh = new ProfileRefreshToken([
            'profile_id' => $profile->id,
            'token' => $refreshToken,
            'ip' => Yii::$app->request->userIP,
            'user_agent' => Yii::$app->request->userAgent,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (!$refresh->save()) {
            throw new ServerErrorHttpException(
                'Failed to save refresh token: '
                . print_r($refresh->getErrorSummary(true), true)
            );
        }
        $ttl = Yii::$app->params['jwt']['ttl'] ?? 2592000; // 30 дней
        Yii::$app->response->cookies->add(new \yii\web\Cookie([
            'name' => 'refresh-token',
            'value' => $refreshToken,
            'httpOnly' => true,
            'secure' => false, // локально без HTTPS
            'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            'expire' => time() + $ttl,
        ]));

        return $refresh;
    }

    /**
     * Валидация refresh-токена
     * @throws UnauthorizedHttpException
     */
    public function validateRefreshToken(string $token): Profile
    {
        $refresh = ProfileRefreshToken::findOne(['token' => $token]);
        if (!$refresh) {
            throw new UnauthorizedHttpException('Refresh token not found.');
        }

        $ttl = Yii::$app->params['jwt']['ttl'] ?? 2592000; // 30 дней
        $expiresAt = strtotime($refresh->created_at) + $ttl;

        if ($expiresAt < time()) {
            $refresh->delete();
            throw new UnauthorizedHttpException('Refresh token expired.');
        }

        $profile = Profile::find()
            ->where(['id' => $refresh->profile_id, 'status' => Profile::STATUS_ACTIVE])
            ->one();

        if (!$profile || !($profile instanceof Profile)) {
            $refresh->delete();
            throw new UnauthorizedHttpException('User is inactive.');
        }

        return $profile;
    }

    /**
     * Отзыв refresh-токена
     * @throws NotFoundHttpException
     * @throws ServerErrorHttpException
     */
    public function revokeRefreshToken(string $token): bool
    {
        $refresh = ProfileRefreshToken::findOne(['token' => $token]);
        if (!$refresh) {
            throw new NotFoundHttpException('Refresh token does not exist.');
        }

        if (!$refresh->delete()) {
            throw new ServerErrorHttpException('Failed to delete refresh token.');
        }

        return true;
    }
}
