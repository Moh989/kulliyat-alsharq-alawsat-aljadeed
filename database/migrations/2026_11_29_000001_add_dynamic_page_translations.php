<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if(!Schema::hasTable('dynamic_pages'))return;
        $title=!Schema::hasColumn('dynamic_pages','page_title_en');
        $body=!Schema::hasColumn('dynamic_pages','page_detail_en');
        if($title||$body)Schema::table('dynamic_pages',function(Blueprint $table)use($title,$body){
            if($title)$table->string('page_title_en')->nullable();
            if($body)$table->longText('page_detail_en')->nullable();
        });
    }

    public function down()
    {
        // Additive compatibility migration: imported installations may already own these columns.
        // Preserve translations when rolling back rather than deleting pre-existing content.
    }
};
