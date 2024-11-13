<?php

namespace app\components\graylog\transport;

use Gelf\Transport\SslOptions as GelfSslOptions;
use Yii;
use yii\base\Configurable;

class SslOptions extends GelfSslOptions implements Configurable
{
    /**
     * @var bool Enable certificate validation of remote party
     */
    public $verifyPeer = true;

    /**
     * @var bool Allow self-signed certificates
     */
    public $allowSelfSigned = false;

    /**
     * @var bool Require verification of peer name.
     */
    public $verifyPeerName = true;

    /**
     * @var string|null Path to custom CA
     */
    public $caFile = null;

    /**
     * List of ciphers the SSL layer may use
     *
     * Formatted as specified in `ciphers(1)`
     * @var string|null
     */
    public $ciphers = null;

    /**
     * @param $config
     */
    public function __construct($config = [])
    {
        if (!empty($config)) {
            Yii::configure($this, $config);
        }
    }
}
