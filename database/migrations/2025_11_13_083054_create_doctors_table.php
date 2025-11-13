<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->increments('id');

            // مرتبط بحساب مستخدم
            $table->unsignedInteger('user_id')->unique();

            // تخصص الطبيب
            $table->unsignedInteger('specialty_id')->nullable();

            // بيانات الطبيب
            $table->string('full_name', 120);
            $table->string('license_number', 50)->nullable();
            $table->string('phone', 30)->nullable();

            // حالة التفعيل
            $table->boolean('active')->default(1);

            // ملاحظات
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
