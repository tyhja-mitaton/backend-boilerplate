<?php

namespace app\components\graylog;

use RuntimeException;

class GraylogMessage
{

    public $level;
    public $category;
    public $timestamp;

    public $shortMessage = '';
    public $fullMessage = null;
    public $line;
    public $file;
    public $traces = [];

    public $additionals = [];


    /**
     * @param $level
     * @param $category
     * @param $facility
     * @param $timestamp
     */
    public function __construct($level, $category, $timestamp)
    {
        $this->level = $level;
        $this->category = $category;
        $this->timestamp = $timestamp;
    }

    /**
     * @param string $shortMessage
     * @return void
     */
    public function setShortMessage(string $shortMessage): void
    {
        $this->shortMessage = $shortMessage;
    }

    /**
     * @param $fullMessage
     * @return void
     */
    public function setFullMessage($fullMessage): void
    {
        $this->fullMessage = $fullMessage;
    }

    /**
     * @param $line
     * @return void
     */
    public function setLine($line): void
    {
        $this->line = $line;
    }

    /**
     * @param string $file
     * @return void
     */
    public function setFile(string $file): void
    {
        $this->file = $file;
    }

    /**
     * @param $key
     * @param $value
     * @return $this
     */
    public function setAdditional($key, $value)
    {
        $key = (string)$key;
        if ($key === '') {
            throw new RuntimeException("Additional field key cannot be empty");
        }

        $this->additionals[$key] = $value;

        return $this;
    }
}