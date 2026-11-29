<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('graduates')) {
            Schema::create('graduates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('grad_id')->nullable();
                $table->string('grad_name');
                $table->string('grad_depart')->nullable();
                $table->string('study_type')->nullable();
                $table->string('trial')->nullable();
                $table->decimal('aveg', 5, 2)->nullable();
                $table->string('accept_year')->nullable();
                $table->unsignedBigInteger('language_id')->nullable();
                $table->timestamps();

                $table->index('grad_depart');
                $table->index('accept_year');
                $table->index('study_type');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('graduates');
    }
};
