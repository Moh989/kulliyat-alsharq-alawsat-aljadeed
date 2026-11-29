<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('tags', 'page_id')) {
            Schema::table('tags', function (Blueprint $table) {
                $table->unsignedBigInteger('page_id')->nullable()->index();
            });
        }
    }

    public function down()
    {
        // Keep existing page-tag associations when rolling back application code.
        // The nullable column is backward compatible, including on installations
        // where page_id already existed before this guarded migration.
    }
};
