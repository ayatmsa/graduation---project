<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dental_procedures', function (Blueprint $table) {
            $table->id();

            // هذي تفترض medical_records.id = BIGINT (استُخدم $table->id() في medical_records)
            $table->foreignId('medical_record_id')
                  ->constrained('medical_records')
                  ->cascadeOnDelete();

            $table->string('tooth_number', 10);
            $table->string('tooth_surface', 20)->nullable();

            // تأكدي أن services.id نوعه يطابق هذا العمود
            // لو services.id = increments() (INT) فهذا مناسب.
            // لو services.id = bigIncrements()، بدّليه إلى unsignedBigInteger + FK.
            $table->unsignedInteger('service_id');
            $table->foreign('service_id')
                  ->references('id')->on('services')
                  ->cascadeOnDelete();

            // بدون change() أثناء الإنشاء
            $table->enum('status', [
                'planned',
                'in_progress',
                'done',
                'needs_treatment',
                'cancelled',
            ])->default('planned');

            $table->decimal('amount', 10, 2)->nullable();
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['medical_record_id', 'tooth_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_procedures');
    }
};
