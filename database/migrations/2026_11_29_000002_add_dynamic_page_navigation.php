<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up()
    {
        if(!Schema::hasTable('dynamic_pages'))return;
        foreach(['legacy_page_id','source_order','page_photo_en']as $name)if(!Schema::hasColumn('dynamic_pages',$name))Schema::table('dynamic_pages',function(Blueprint $t)use($name){
            if($name==='page_photo_en')$t->string($name)->nullable();
            elseif($name==='legacy_page_id')$t->unsignedInteger($name)->nullable()->index();
            else $t->integer($name)->default(100000);
        });
        if(Schema::hasTable('dynamic_page_links'))return;
        Schema::create('dynamic_page_links',function(Blueprint $t){
            $t->id();$t->unsignedBigInteger('page_id');$t->unsignedBigInteger('depart_id')->default(0);$t->string('locale',5);$t->integer('sort_order')->default(0);$t->string('label')->nullable();$t->boolean('is_visible')->default(true);
            $t->unique(['page_id','depart_id','locale']);$t->index(['depart_id','locale','sort_order']);$t->foreign('page_id')->references('id')->on('dynamic_pages')->onDelete('cascade');
        });
        foreach(DB::table('dynamic_pages')->orderBy('id')->get()as $page)foreach(['ar','en']as $locale)DB::table('dynamic_page_links')->insert(['page_id'=>$page->id,'depart_id'=>(int)$page->depart_id,'locale'=>$locale,'sort_order'=>$page->id*10,'is_visible'=>true]);
    }
    public function down() { /* Preserve imported links, ordering and translated images on rollback. */ }
};
