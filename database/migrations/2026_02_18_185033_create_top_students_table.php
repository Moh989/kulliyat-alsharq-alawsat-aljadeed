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
        Schema::create('top_students', function (Blueprint $table) {
            $table->id();
            $table->string('student_name');
            $table->string('student_name_en')->nullable();
            $table->string('photo')->nullable();
            $table->string('academic_year');          // e.g. "2025-2026"
            $table->string('department')->nullable();  // القسم
            $table->string('department_en')->nullable();
            $table->integer('rank')->default(1);       // الترتيب (الاول، الثاني...)
            $table->decimal('gpa', 4, 2)->nullable();  // المعدل
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('depart_id')->nullable();
            $table->timestamps();

            $table->index('academic_year');
            $table->foreign('depart_id')->references('id')->on('departs')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('top_students');
    }
};
