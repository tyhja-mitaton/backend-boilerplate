<?php

namespace app\components;

/**
 */
class Migration extends \yii\db\Migration
{
    public $table;

    /**
     * @param $values
     * @param bool $notNull
     * @param $defaultValue
     * @return string
     */
    public function enum($values, bool $notNull = false, $defaultValue = null): string
    {
        $newValues = [];
        foreach ($values as $value) {
            $newValues[] = "'{$value}'";
        }
        $result = "ENUM(" . (implode(',', $newValues)) . ")";
        if ($notNull) {
            $result .= ' NOT NULL';
        } else {
            $result .= ' NULL';
        }
        if ($defaultValue) {
            $result .= " DEFAULT '{$defaultValue}'";
        }
        return $result;
    }

    public function createColumnIndex($column): void
    {
        $this->createIndex($this->table . '_' . $column . '_index', $this->table, $column);
    }

    public function dropColumnIndex($column): void
    {
        $this->dropIndex($this->table . '_' . $column . '_index', $this->table);
    }

    public function addColumnForeignKey($column, $delete = null, $update = null): void
    {
        $this->addForeignKey('fk_' . $this->table . '_' . $column, $this->table, $column . '_id', $column, 'id', $delete, $update);
    }

    public function dropColumnForeignKey($column): void
    {
        $this->dropForeignKey('fk_' . $this->table . '_' . $column, $this->table);
    }

}