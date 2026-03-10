<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель заявки на займ.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property int $term
 * @property string $status
 * @property string $created_at
 * @property string $updated_at
 */
class LoanRequest extends ActiveRecord
{
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_DECLINED = 'declined';

    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'loan_requests';
    }

    /**
     * Правила валидации.
     *
     * @return array правила валидации
     */
    public function rules(): array
    {
        return [
            [['user_id', 'amount', 'term'], 'required'],
            [['user_id', 'amount', 'term'], 'integer'],
            ['user_id', 'compare', 'compareValue' => 0, 'operator' => '>', 'type' => 'number'],
            ['amount', 'compare', 'compareValue' => 0, 'operator' => '>', 'type' => 'number'],
            ['term', 'compare', 'compareValue' => 0, 'operator' => '>', 'type' => 'number'],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_DECLINED]],
            ['status', 'default', 'value' => self::STATUS_PENDING],
        ];
    }

    /**
     * Проверяем есть ли у пользователя одобренные заявки
     *
     * @param int $userId идентификатор пользователя
     * @return bool true, если есть хотя бы одна одобренная заявка
     */
    public static function hasApprovedRequest(int $userId): bool
    {
        return self::find()
            ->where([
            'user_id' => $userId,
            'status' => self::STATUS_APPROVED,
        ])
            ->exists();
    }

    /**
     * Обновляем updated_at перед сохранением.
     *
     * @param bool $insert
     * @return bool
     */
    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $this->updated_at = date('Y-m-d H:i:s');

        if ($insert) {
            $this->created_at = date('Y-m-d H:i:s');
        }

        return true;
    }
}
