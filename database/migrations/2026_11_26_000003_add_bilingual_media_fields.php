<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        foreach (['videos' => ['caption_en'], 'albums' => ['name_en', 'description_en'], 'photos' => ['caption_en']] as $name => $columns) {
            foreach ($columns as $column) if (!Schema::hasColumn($name, $column)) Schema::table($name, fn (Blueprint $table) => $table->text($column)->nullable());
        }
    }

    public function down()
    {
        foreach (['videos' => ['caption_en'], 'albums' => ['name_en', 'description_en'], 'photos' => ['caption_en']] as $name => $columns) {
            foreach ($columns as $column) if (Schema::hasColumn($name, $column)) Schema::table($name, fn (Blueprint $table) => $table->dropColumn($column));
        }
    }
};
