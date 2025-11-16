<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctor_day_offs', function (Blueprint $table) {
            $table->increments('id');

            $table->unsignedInteger('doctor_id');
            $table->date('off_date');
            $table->string('reason', 255)->nullable();

            $table->timestamps();

            $table->foreign('doctor_id')
                  ->references('id')->on('doctors')
                  ->onDelete('cascade');

            $table->unique(['doctor_id','off_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_day_offs');
    }
};
