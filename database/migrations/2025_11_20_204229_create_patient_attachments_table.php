<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_attachments', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('patient_id');
    $table->foreign('patient_id')
          ->references('id')
          ->on('patients')
          ->onDelete('cascade');

            $table->foreignId('medical_record_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();

               $table->unsignedInteger('appointment_id');
    $table->foreign('appointment_id')
          ->references( 'id')
          ->on('appointments')
          ->onDelete('cascade');

            $table->enum('type', ['xray', 'photo', 'report', 'lab', 'other'])
                  ->default('xray');

            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_in_bytes')->nullable();

            $table->text('notes')->nullable();



            
      $table->unsignedInteger('uploaded_by');
    $table->foreign('uploaded_by')
          ->references( 'id')
          ->on('users')
          ->onDelete('cascade');



            $table->timestamps();
    $table->index(
        ['patient_id', 'medical_record_id', 'appointment_id'],
        'pat_attach_pid_mrid_appid_idx'
    );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_attachments');
    }
};
