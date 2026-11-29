<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasColumn('sub_categories', 'home_section')) {
            Schema::table('sub_categories', function (Blueprint $table) {
                $table->string('home_section', 20)->default('news');
            });
        }

        // Existing announcement classifications keep their meaning after the layout change.
        foreach (DB::table('sub_categories')->get(['id', 'sub_category_name', 'sub_category_name_en']) as $category) {
            if (preg_match('/(?:[اإأ]علانات|announcements?|notices?)/iu', $category->sub_category_name.' '.$category->sub_category_name_en)) {
                DB::table('sub_categories')->where('id', $category->id)->update(['home_section' => 'announcements']);
            }
        }
    }

    public function down()
    {
        if (Schema::hasColumn('sub_categories', 'home_section')) {
            Schema::table('sub_categories', fn (Blueprint $table) => $table->dropColumn('home_section'));
        }
    }
};
