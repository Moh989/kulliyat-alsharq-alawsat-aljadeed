<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('departs', function (Blueprint $table) {
            $table->string('depart_category', 50)->nullable()->after('depart_type');
        });
    }

    public function down()
    {
        Schema::table('departs', function (Blueprint $table) {
            $table->dropColumn('depart_category');
        });
    }
};
