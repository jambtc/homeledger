<?php

use yii\db\Migration;

class m261124_100000_clear_user_access_tokens extends Migration
{
    public function safeUp()
    {
        // Stored JWTs were signed with a default secret and carried authKey in clear.
        $this->update('users', ['accessToken' => null]);
    }

    public function safeDown()
    {
        // Tokens were derived data and are not used any more: nothing to restore.
    }
}
