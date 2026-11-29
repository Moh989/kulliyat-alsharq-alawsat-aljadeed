<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        foreach (['posts','dynamic_pages','institutional_resources'] as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->timestamp('editorial_locked_at',6)->nullable());
            $q=DB::table($table);
            if($table==='institutional_resources')$q->where('status','published');
            $q->update(['editorial_locked_at'=>now('UTC')->format('Y-m-d H:i:s.u')]);
        }
        Schema::table('posts',function(Blueprint $t){$t->string('attachment')->nullable();$t->string('attachment_name')->nullable();});
        Schema::table('institutional_resources',fn(Blueprint $t)=>$t->unsignedBigInteger('editorial_owner_id')->nullable()->index());
        Schema::create('content_change_requests',function(Blueprint $t){
            $t->id();$t->string('entity_type',60);$t->unsignedBigInteger('entity_id');$t->index(['entity_type','entity_id']);
            $t->unsignedBigInteger('requester_id');$t->string('requester_name');$t->string('kind',30);$t->text('reason');
            $t->string('status',30)->default('pending')->index();$t->json('before');$t->json('proposed');$t->string('base_hash',64);$t->json('files')->nullable();
            $t->unsignedBigInteger('reviewer_id')->nullable();$t->string('reviewer_name')->nullable();$t->text('decision_reason')->nullable();
            $t->timestamp('decided_at',6)->nullable();$t->timestamp('requester_seen_at',6)->nullable();$t->timestamps(6);
        });
        Schema::create('content_revisions',function(Blueprint $t){
            $t->id();$t->string('entity_type',60);$t->unsignedBigInteger('entity_id');$t->index(['entity_type','entity_id']);$t->string('entity_title',500);
            $t->unsignedBigInteger('actor_id')->nullable();$t->string('actor_name');$t->string('actor_role',60);$t->string('event',40);
            $t->json('before')->nullable();$t->json('after')->nullable();$t->unsignedBigInteger('request_id')->nullable()->index();$t->timestamp('created_at',6);
        });
        // Existing department/media accounts become publishers; their department assignment is retained.
        DB::table('admins')->whereIn('user_type',['depart','media'])->update(['user_type'=>'publisher']);
    }

    public function down()
    {
        throw new \RuntimeException('Editorial history is retained. Restore a reviewed backup instead of deleting the audit trail.');
    }
};
