<?php

use yii\db\Migration;
class m240101_000000_create_loan_requests_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('loan_requests', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'amount' => $this->integer()->notNull(),
            'term' => $this->integer()->notNull(),
            'status' => $this->string(20)->notNull()->defaultValue('pending'),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        $this->createIndex('idx_loan_requests_user_id', 'loan_requests', 'user_id');
        $this->createIndex('idx_loan_requests_status', 'loan_requests', 'status');
        $this->createIndex('idx_loan_requests_user_status', 'loan_requests', ['user_id', 'status']);

        $this->execute('ALTER TABLE loan_requests ADD CONSTRAINT chk_amount_positive CHECK (amount > 0)');
        $this->execute('ALTER TABLE loan_requests ADD CONSTRAINT chk_term_positive CHECK (term > 0)');
        $this->execute("ALTER TABLE loan_requests ADD CONSTRAINT chk_status_valid CHECK (status IN ('pending', 'approved', 'declined'))");
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('loan_requests');
    }
}
