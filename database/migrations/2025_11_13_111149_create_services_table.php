<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->increments('id');

            $table->string('name', 150)->unique();       // اسم الخدمة
            $table->string('category', 100)->nullable(); // فئة الخدمة (تنظيف، حشوات...)
            $table->unsignedSmallInteger('default_duration_minutes')
                  ->default(30);                         // المدة الافتراضية بالدقائق
            $table->decimal('default_price', 10, 2)->nullable(); // سعر للعرض فقط
            $table->text('description')->nullable();     // وصف مختصر
            $table->boolean('active')->default(1);       // مفعل / معطل

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
