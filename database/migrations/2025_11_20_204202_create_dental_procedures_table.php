<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dental_procedures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('medical_record_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->string('tooth_number', 10);
            $table->string('tooth_surface', 20)->nullable();


              $table->unsignedInteger('service_id');
    $table->foreign('service_id')
          ->references( 'id')
          ->on('services')
          ->onDelete('cascade');

            

              $table->enum('status', [
                'planned',
                'in_progress',
                'done',
                'needs_treatment',
                'cancelled',
            ])->default('planned')->change();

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
