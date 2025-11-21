<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->increments('id');

            // العلاقات الأساسية
            $table->unsignedInteger('doctor_id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('service_id')->nullable(); // الخدمة المرتبطة بالموعد (اختياري)

            // تاريخ ووقت الموعد
            $table->dateTime('scheduled_at');                 // تاريخ + وقت الموعد
            $table->unsignedSmallInteger('duration_minutes')  // مدة الموعد بالدقائق
                  ->default(30);

            // حالات منطقية في العيادة
            $table->enum('status', [
                'scheduled',   // محجوز
                'cancelled',   // ملغى
                'completed',   // المريض حضر وتمت الزيارة
                'no_show',     // المريض ما حضرش
            ])->default('scheduled');

            $table->string('cancel_reason', 255)->nullable(); // سبب الإلغاء / عدم الحضور
            $table->text('notes')->nullable();                // ملاحظات عن الزيارة

            // المستخدمين
            $table->unsignedInteger('created_by')->nullable();    // اللي حجز
            $table->unsignedInteger('cancelled_by')->nullable(); // اللي لغى / سجّل no_show

            $table->timestamps();

            // العلاقات (Foreign Keys)
            $table->foreign('doctor_id')
                  ->references('id')->on('doctors')
                  ->onDelete('cascade');

            $table->foreign('patient_id')
                  ->references('id')->on('patients')
                  ->onDelete('cascade');

            $table->foreign('service_id')
                  ->references('id')->on('services')
                  ->onDelete('set null');

            $table->foreign('created_by')
                  ->references('id')->on('users')
                  ->onDelete('set null');

            $table->foreign('cancelled_by')
                  ->references('id')->on('users')
                  ->onDelete('set null');

            // فهارس لتحسين البحث
            $table->index(['doctor_id','patient_id','scheduled_at']);
            $table->index('service_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
