<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('institutional_resources', function (Blueprint $table) {
            $table->string('document_en')->nullable();
        });
    }

    public function down()
    {
        Schema::table('institutional_resources', fn (Blueprint $table) => $table->dropColumn('document_en'));
    }
};
