<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            // مفتاح أساسي INT (يتماشى مع doctors/patients/services = increments)
            $table->increments('id');

            // ===== العلاقات الأساسية =====
            $table->unsignedInteger('doctor_id');               // الطبيب
            $table->unsignedInteger('patient_id');              // المريض
            $table->unsignedInteger('service_id')->nullable();  // الخدمة (اختياري)

            // ===== التوقيت =====
            $table->dateTime('scheduled_at');                   // بداية الموعد (تاريخ+وقت)
            $table->unsignedSmallInteger('duration_minutes')    // المدة بالدقائق
                  ->default(30);

            // ===== الحالة =====
            $table->enum('status', [
                'scheduled',   // محجوز
                'cancelled',   // ملغى
                'completed',   // مكتمل
                'no_show',     // لم يحضر
            ])->default('scheduled');

            // ===== الأسباب والملاحظات =====
            $table->string('cancel_reason', 255)->nullable();   // سبب الإلغاء (عند cancelled)
            $table->text('no_show_reason')->nullable();         // سبب عدم الحضور (عند no_show)
            $table->text('notes')->nullable();                  // ملاحظات عامة

            // ===== تتبّع المستخدمين =====
            $table->unsignedInteger('created_by')->nullable();      // من قام بالحجز
            $table->unsignedInteger('cancelled_by')->nullable();    // من قام بالإلغاء
            $table->timestamp('rescheduled_at')->nullable();        // وقت إعادة الجدولة
            $table->unsignedInteger('rescheduled_by')->nullable();  // من أعاد الجدولة

            // (اختياري لكن مفيد): من غيّر الحالة ومتى
            $table->unsignedInteger('handled_by')->nullable();      // آخر من غيّر الحالة (تم/لم يحضر)
            $table->timestamp('status_at')->nullable();             // وقت آخر تغيير حالة

            // أختام
            $table->timestamps();
            $table->softDeletes();

            // ===== المفاتيح الخارجية =====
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

            $table->foreign('rescheduled_by')
                  ->references('id')->on('users')
                  ->onDelete('set null');

            $table->foreign('handled_by')
                  ->references('id')->on('users')
                  ->onDelete('set null');

            // ===== فهارس للأداء =====
            $table->index(['doctor_id','patient_id','scheduled_at']); // استعلامات الطبيب/المريض بالتاريخ
            $table->index('service_id');
            $table->index('status');
            $table->index('scheduled_at');
            $table->index('created_by');
            $table->index('cancelled_by');
            $table->index('rescheduled_by');
            $table->index('handled_by');

            // تركيبات شائعة
            $table->index(['doctor_id','scheduled_at']);
            $table->index(['status','scheduled_at']);
            
        });

        /*
         * (اختياري) إنشاء عمود end_at مولّد (Stored Generated Column)
         * - يحسب نهاية الموعد = scheduled_at + duration_minutes
         * - ممتاز للتقارير واكتشاف التداخل
         * - قد لا تدعمه بعض محركات/إصدارات MySQL/MariaDB → نحوط بـ try/catch
         */
        try {
            DB::statement("
                ALTER TABLE appointments
                ADD COLUMN end_at DATETIME
                GENERATED ALWAYS AS (DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE)) STORED,
                ADD INDEX idx_appointments_end_at (end_at)
            ");
        } catch (\Throwable $e) {
            // تجاهل لو الداتابيس لا تدعم الأعمدة المُولَّدة
        }
    }

    public function down(): void
    {
        // إسقاط الجدول كاملًا (يسقط الفهارس والـ FKs تلقائيًا)
        Schema::dropIfExists('appointments');
    }
};
