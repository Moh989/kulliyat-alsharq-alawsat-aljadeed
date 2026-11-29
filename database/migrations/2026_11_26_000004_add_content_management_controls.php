<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('institutional_resources', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('show_on_home')->default(false)->index();
            $table->string('image')->nullable();
        });
        Schema::table('institutional_feedback', function (Blueprint $table) {
            $table->text('internal_notes')->nullable();
        });
        foreach (['bologna-process','administrative-forms','programme-specifications','accessibility-guide','library-guide','student-assessment-guide'] as $index=>$slug) {
            DB::table('institutional_resources')->where('slug',$slug)->update(['show_on_home'=>true,'sort_order'=>($index+1)*10]);
        }
        // Move the existing profile image into an editable field, retaining its shared asset.
        foreach (DB::table('institutional_resources')->where('kind','faculty')->get() as $row) {
            if (!preg_match('~<img\b[^>]*src=["\'](/uploads/[^"\']+)["\'][^>]*>~i',(string)$row->body_ar,$match)) continue;
            $path=ltrim($match[1],'/');
            if (!preg_match('~^uploads/[A-Za-z0-9._-]+$~',$path)||!is_file(public_path($path))) continue;
            $updates=['image'=>$path];
            foreach (['body_ar','body_en'] as $field) {
                $updates[$field]=preg_replace('~<img\b[^>]*src=["\']'.preg_quote($match[1],'~').'["\'][^>]*>~i','',(string)$row->$field,1);
            }
            DB::table('institutional_resources')->where('id',$row->id)->update($updates);
        }
    }

    public function down()
    {
        Schema::table('institutional_feedback',fn(Blueprint $table)=>$table->dropColumn('internal_notes'));
        Schema::table('institutional_resources',fn(Blueprint $table)=>$table->dropColumn(['sort_order','show_on_home','image']));
    }
};
