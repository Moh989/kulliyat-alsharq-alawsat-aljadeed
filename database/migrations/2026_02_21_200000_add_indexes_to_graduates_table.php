<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('graduates', function (Blueprint $table) {
            // Add missing indexes for columns used in WHERE/filter clauses
            $table->index('trial');
            $table->index('grad_name');
        });
    }

    public function down()
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->dropIndex(['trial']);
            $table->dropIndex(['grad_name']);
        });
    }
};
