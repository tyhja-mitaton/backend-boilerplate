<?php

namespace app\components\graylog\transport;

use Gelf\Transport\SslOptions;
use Gelf\Transport\TcpTransport as GelfTcpTransport;
use Yii;
use yii\base\Configurable;
use yii\di\Instance;

class TcpTransport extends GelfTcpTransport implements Configurable
{
    /** @var string  */
    private const TCP_DEFAULT_HOST = "127.0.0.1";
    /** @var int  */
    private const TCP_DEFAULT_PORT = 12201;

    /** @var string  */
    public $host = self::TCP_DEFAULT_HOST;
    /** @var int  */
    public $port = self::TCP_DEFAULT_PORT;

    /**
     * @var SslOptions
     */
    public $sslOptions = null;

    /**
     * @param $config
     * @throws \yii\base\InvalidConfigException
     */
    public function __construct($config = [])
    {
        if (!empty($config)) {
            Yii::configure($this, $config);
        }
        $this->init();
        parent::__construct($this->host, $this->port, $this->sslOptions);
    }

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function init(): void
    {
        if ($this->sslOptions !== null) {
            $this->sslOptions = Instance::ensure($this->sslOptions, SslOptions::class);
        }
    }
}
