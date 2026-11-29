<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('dynamic_pages', function (Blueprint $table) {
            $table->id();
            $table->string('page_title');
            $table->text('page_detail');
            $table->string('page_photo');
            $table->integer('visitors');
            $table->integer('author_id');
            $table->integer('admin_id');
            $table->integer('is_share');
            $table->integer('language_id');
            $table->integer('depart_id');
            $table->integer('show_on_home');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dynamic_pages');
    }
};
