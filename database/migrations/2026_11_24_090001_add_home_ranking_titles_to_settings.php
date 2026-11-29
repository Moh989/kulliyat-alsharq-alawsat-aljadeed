<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up()
    {
        $model = new Setting();
        $model->getConnection()->getSchemaBuilder()->table($model->getTable(), function (Blueprint $table) {
            $table->text('home_ranking_titles')->nullable();
        });
    }

    public function down()
    {
        $model = new Setting();
        $model->getConnection()->getSchemaBuilder()->table($model->getTable(), function (Blueprint $table) {
            $table->dropColumn('home_ranking_titles');
        });
    }
};
