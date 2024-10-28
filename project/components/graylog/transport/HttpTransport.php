<?php

namespace app\components\graylog\transport;

use Gelf\Transport\HttpTransport as GelfHttpTransport;
use Gelf\Transport\SslOptions;
use Yii;
use yii\base\Configurable;
use yii\di\Instance;

class HttpTransport extends GelfHttpTransport implements Configurable
{
    private const HTTP_DEFAULT_HOST = "127.0.0.1";
    private const HTTP_DEFAULT_PORT = 12202;
    private const HTTP_DEFAULT_PATH = "/gelf";


    public $host = self::HTTP_DEFAULT_HOST;

    public $port = self::HTTP_DEFAULT_PORT;

    public $path = self::HTTP_DEFAULT_PATH;

    /**
     * @var SslOptions
     */
    public $sslOptions = null;

    // TODO authentication
    // TODO proxy
    // TODO create from url

    public function __construct($config = [])
    {
        if (!empty($config)) {
            Yii::configure($this, $config);
        }
        $this->init();
        parent::__construct($this->host, $this->port, $this->path, $this->sslOptions);
    }

    public function init()
    {
        if ($this->sslOptions !== null) {
            $this->sslOptions = Instance::ensure($this->sslOptions, SslOptions::class);
        }
    }
}
