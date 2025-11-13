<?php
namespace app\components;

use yii\db\ActiveQuery as BaseActiveQuery;

class ActiveQueryForTransaction extends BaseActiveQuery
{
    private $_forUpdate = false;

    public function forUpdate($value = true)
    {
        $this->_forUpdate = $value;
        return $this;
    }

    public function createCommand($db = null)
    {
        $command = parent::createCommand($db);

        if ($this->_forUpdate) {
            $sql = $command->getRawSql() . ' FOR UPDATE';
            $command->setSql($sql);
        }

        return $command;
    }
}
