<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->increments('id');

            // المريض
            $table->unsignedInteger('patient_id');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');

            // الطبيب
            $table->unsignedInteger('doctor_id');
            $table->foreign('doctor_id')->references('id')->on('doctors')->onDelete('cascade');

            // الموعد (اختياري)
            $table->unsignedInteger('appointment_id')->nullable();
            $table->foreign('appointment_id')
                  ->references('id')->on('appointments')->onDelete('set null');

            // نوع الزيارة
            $table->enum('visit_type', ['normal','followup','emergency'])
                  ->default('normal');

            // الأولوية
            $table->enum('priority', ['low','medium','high'])
                  ->default('medium');

            // خدمة الزيارة (اختياري)
            $table->unsignedInteger('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();

            // حالة الزيارة
            $table->enum('status', ['open','closed','cancelled'])->default('open');

            // وقت البداية والنهاية
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->text('notes')->nullable();

            // المستخدمين
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
             $table->text('cancel_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedInteger('cancelled_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // مفاتيح
            $table->index(['patient_id','doctor_id','status']);
            $table->index(['appointment_id','status'], 'idx_visits_appt_status');
            $table->index(['doctor_id','status'], 'idx_visits_doctor_status');
            $table->index('patient_id', 'idx_visits_patient');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
