<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add parent_id column
        Schema::table('departs', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->after('id');
            $table->foreign('parent_id')->references('id')->on('departs')->onDelete('cascade');
        });

        // Change depart_type from enum to varchar using raw SQL
        DB::statement("ALTER TABLE departs MODIFY depart_type VARCHAR(50) NOT NULL DEFAULT 'department'");

        // Map old values to new values
        DB::table('departs')->where('depart_type', 'educational')->update(['depart_type' => 'department']);
        DB::table('departs')->where('depart_type', 'administration')->update(['depart_type' => 'department']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('departs', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn('parent_id');
        });

        // Revert to enum
        DB::statement("ALTER TABLE departs MODIFY depart_type ENUM('educational', 'administration') NOT NULL DEFAULT 'educational'");
    }
};
