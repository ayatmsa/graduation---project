<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
       Schema::create('medical_records', function (Blueprint $table) {
    $table->id(); // Bigint افتراضي للجدول هذا نفسه، ما يهمنا الآن

    // مطابق لـ patients.id = INT UNSIGNED
    $table->unsignedInteger('patient_id');
    $table->foreign('patient_id')
          ->references('id')->on('patients')
          ->cascadeOnDelete();

    // لو doctors.id = increments() (INT UNSIGNED)
    $table->unsignedInteger('doctor_id');
    $table->foreign('doctor_id')
          ->references('id')->on('doctors')
          ->cascadeOnDelete();

    // لو appointments.id = increments()
    $table->unsignedInteger('appointment_id')->nullable();
    $table->foreign('appointment_id')
          ->references('id')->on('appointments')
          ->nullOnDelete();

    // لو visits.id = increments()
    $table->unsignedInteger('visit_id')->nullable();
    $table->foreign('visit_id')
          ->references('id')->on('visits')
          ->nullOnDelete();

    $table->string('record_type', 50)->default('dental');
    $table->text('chief_complaint')->nullable();
    $table->text('diagnosis')->nullable();
    $table->text('treatment_plan')->nullable();
    $table->text('notes')->nullable();
    $table->date('next_visit_date')->nullable();

    // لو users.id = increments()
    $table->unsignedInteger('created_by');
    $table->foreign('created_by')
          ->references('id')->on('users')
          ->cascadeOnDelete();

    $table->timestamps();
    $table->index(['patient_id','doctor_id','appointment_id']);
});

    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
