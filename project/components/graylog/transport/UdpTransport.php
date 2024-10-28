<?php

namespace app\components\graylog\transport;

use Gelf\Transport\UdpTransport as GelfUdpTransport;
use Yii;
use yii\base\Configurable;

class UdpTransport extends GelfUdpTransport implements Configurable
{
    /** @var string  */
    private const UDP_DEFAULT_HOST = "127.0.0.1";
    /** @var int  */
    private const UDP_DEFAULT_PORT = 12201;

    /** @var string  */
    public $host = self::UDP_DEFAULT_HOST;
    /** @var int  */
    public $port = self::UDP_DEFAULT_PORT;
    /** @var int  */
    public $chunkSize = GelfUdpTransport::CHUNK_SIZE_LAN;

    /**
     * @param $config
     */
    public function __construct($config = [])
    {
        if (!empty($config)) {
            Yii::configure($this, $config);
        }
        parent::__construct($this->host, $this->port, $this->chunkSize);
    }
}
