<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->increments('id');

            $table->unsignedInteger('doctor_id');
            $table->unsignedInteger('patient_id');

            $table->dateTime('scheduled_at');                 // تاريخ + وقت الموعد
            $table->unsignedSmallInteger('duration_minutes')  // مدة الموعد
                  ->default(30);

            // حالات منطقية في العيادة
            $table->enum('status', [
                'scheduled',   // محجوز
                'cancelled',   // ملغى
                'completed',   // المريض حضر
                'no_show',     // ما حضرش
            ])->default('scheduled');

            $table->string('cancel_reason', 255)->nullable(); // سبب الإلغاء (لو ملغى)
            $table->text('notes')->nullable();                // ملاحظات عن الزيارة

            $table->unsignedInteger('created_by')->nullable(); // المستخدم اللي حجز الموعد

            $table->timestamps();

            $table->foreign('doctor_id')
                  ->references('id')->on('doctors')
                  ->onDelete('cascade');

            $table->foreign('patient_id')
                  ->references('id')->on('patients')
                  ->onDelete('cascade');

            $table->foreign('created_by')
                  ->references('id')->on('users')
                  ->onDelete('set null');

            $table->index(['doctor_id','patient_id','scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
