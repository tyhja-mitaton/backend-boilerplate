<?php

namespace app\components\queue;

use Yii;
use yii\base\Behavior;
use yii\base\InvalidConfigException;
use yii\db\Connection;
use yii\db\Exception;
use yii\db\Query;
use yii\helpers\Json;
use yii\queue\ExecEvent;
use yii\queue\Queue;
class ErrorBehavior extends Behavior
{
    /**
     * @var Connection|string the DB connection object or the application component ID of the DB connection.
     * After the ErrorBehavior object is created, if you want to change this property, you should only assign it
     * with a DB connection object.
     */
    public $db = 'db';

    /**
     * @var string the name of the table to store failed jobs.
     */
    public $tableName = '{{%queue_error}}';

    /**
     * @inheritdoc
     */
    public function events()
    {
        return [
            Queue::EVENT_AFTER_ERROR => 'afterError',
        ];
    }

    /**
     * Handles after job execute event.
     *
     * @param ExecEvent $event
     * @throws Exception
     */
    public function afterError(ExecEvent $event)
    {
        $this->getDb()->createCommand()
            ->insert($this->tableName, [
                'unixtimestamp' => time(),
                'event_date' => date('Y-m-d', time()),
                'message' => $event->error->getMessage(),
                'job_class' => $event->job::class,
                'job_data' => Json::encode($event->data),
                'error' => (string) $event->error,
            ])->execute();
    }

    /**
     * Returns the DB connection used for storing failed jobs.
     *
     * @return Connection the DB connection used for storing failed jobs.
     * @throws InvalidConfigException
     */
    protected function getDb()
    {
        return is_string($this->db) ? Yii::$app->get($this->db) : $this->db;
    }

    /**
     * Returns the query builder used for storing failed jobs.
     *
     * @return Query the query builder used for storing failed jobs.
     */
    protected function getQueryBuilder()
    {
        return (new Query())->createCommand()->setSql($this->getDb()->quoteSql(''))->getBuilder();
    }
}