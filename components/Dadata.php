<?php

namespace app\components;

use Dadata\Settings;
use yii\base\Component;

/**
 * Class Dadata
 *
 * @property-read \Dadata\DadataClient $client
 */
class Dadata extends Component
{
    /** @var string */
    public string $token;
    /** @var string|null */
    public ?string $secret = null;

    /** @var \Dadata\DadataClient */
    private \Dadata\DadataClient $_client;

    public function init()
    {
        parent::init();

        if (empty($this->_client)) {
            $this->_client = new \Dadata\DadataClient($this->token, $this->secret);
        }
    }

    /**
     * @return \Dadata\DadataClient
     */
    public function getClient(): \Dadata\DadataClient
    {
        return $this->_client;
    }
}