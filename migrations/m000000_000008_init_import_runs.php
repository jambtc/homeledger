<?php

use yii\db\Migration;

class m000000_000008_init_import_runs extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%import_runs}}', [
            'id' => $this->primaryKey(),
            'household_id' => $this->integer()->notNull(),
            'category_id' => $this->integer(),
            'subcategory_id' => $this->integer(),
            'import_format' => $this->string(32),
            'source_filename' => $this->string(255),
            'source_hash' => $this->string(64),
            'storage_path' => $this->string(512),
            'file_size' => $this->integer(),
            'mime_type' => $this->string(120),
            'status' => $this->string(24)->notNull()->defaultValue('pending'),
            'rows_total' => $this->integer()->notNull()->defaultValue(0),
            'rows_created' => $this->integer()->notNull()->defaultValue(0),
            'rows_skipped' => $this->integer()->notNull()->defaultValue(0),
            'errors_json' => $this->text(),
            'started_at' => $this->integer(),
            'completed_at' => $this->integer(),
            'created_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey('fk_importrun_household', '{{%import_runs}}', 'household_id', '{{%households}}', 'id');
        $this->addForeignKey('fk_importrun_created_by', '{{%import_runs}}', 'created_by', '{{%users}}', 'id', 'SET NULL');
        $this->createIndex('idx_importrun_hash', '{{%import_runs}}', 'source_hash');
    }

    public function safeDown()
    {
        $this->dropTable('{{%import_runs}}');
    }
}
