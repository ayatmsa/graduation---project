<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctor_working_hours', function (Blueprint $table) {
            $table->increments('id');

            $table->unsignedInteger('doctor_id');

            // 0 = الأحد, 1 = الاثنين ... 6 = السبت (حسب Carbon)
            $table->unsignedTinyInteger('weekday'); 

            $table->time('start_time');
            $table->time('end_time');

            $table->boolean('active')->default(1);

            $table->timestamps();

            $table->foreign('doctor_id')
                  ->references('id')->on('doctors')
                  ->onDelete('cascade');

            $table->unique(['doctor_id','weekday']); // كل يوم مرة وحدة للطبيب
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_working_hours');
    }
};
