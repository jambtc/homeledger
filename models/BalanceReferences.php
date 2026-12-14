<?php

namespace app\models;

class BalanceReferences extends \yii\db\ActiveRecord
{
    public const TIME_ZONE = 'Europe/Rome';

    public static function tableName() { return 'balance_references'; }

    public function beforeSave($insert)
    {
        return $insert && parent::beforeSave($insert);
    }

    public function beforeDelete()
    {
        return false;
    }

    public static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone(self::TIME_ZONE));
    }

    public function getObservedLabel(): string
    {
        return (new \DateTimeImmutable($this->observed_at, new \DateTimeZone(self::TIME_ZONE)))->format('d/m/Y H:i');
    }

    public function getObservedTimestamp(): int
    {
        return (new \DateTimeImmutable($this->observed_at, new \DateTimeZone(self::TIME_ZONE)))->getTimestamp();
    }
}
