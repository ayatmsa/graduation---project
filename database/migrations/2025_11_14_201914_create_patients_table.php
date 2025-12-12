<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->increments('id');

            $table->string('full_name', 150);
            $table->enum('gender', ['male','female'])->nullable();
            $table->date('birth_date')->nullable();

            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();

            // معلومات طبية أساسية
            $table->text('medical_history')->nullable();     // السوابق المرضية
            $table->text('current_medications')->nullable(); // الأدوية الحالية
            $table->text('allergies')->nullable();           // الحساسية من الأدوية
            $table->text('general_notes')->nullable();       // ملاحظات عامة

            $table->boolean('active')->default(1);

            $table->timestamps();

            
            $table->index(['full_name','phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
