<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [

            // ===== Roles Management =====
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',

            // ===== Users Management =====
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'user-changestatus',

            // ===== Specialties (تخصصات الأطباء) =====
            'specialty-list',
            'specialty-create',
            'specialty-edit',
            'specialty-delete',
            'specialty-changestatus',



            // ===== Doctors (لما تجهزي موديول الأطباء) =====
            'doctor-list',
            'doctor-create',
            'doctor-edit',
            'doctor-delete',
            'doctor-schedule-manage',

            // ===== Patients (لما يضاف المرضى) =====
            'patient-list',
            'patient-create',
            'patient-edit',
            'patient-delete',
            'patient-files-upload',

            // ===== Appointments (المواعيد) =====
            'appointment-list',
            'appointment-create',
            'appointment-edit',
            'appointment-cancel',
            'report-appointments',

            // ===== Services (الخدمات والعلاجات) =====
            'service-list',
            'service-create',
            'service-edit',
            'service-delete',
                'service-changestatus',

            // ===== Medical Records (السجلات الطبية) =====
           'medical-record-list',
'medical-record-create',
'medical-record-edit',
'medical-record-delete',

// ===== Visits (الزيارات) =====
            'visit-list',
            'visit-create', 
            'visit-close',
            'visit-cancel', 
            'visit-reopen',
            'visit-force-delete',
            'visit-archive',
            'visit-restore',
            
            'support-list',
            'support-edit',
            'support-delete',

            // ===== Dental Chart (مخطط الأسنان) =====
            'dental-chart-view',
            'dental-chart-update',

            // ===== Dashboard & Reports =====
            'dashboard-view',
            'report-view',

            // ===== Contact & Notifications =====
            'contact-message-list',   // عرض رسائل "اتصل بنا"
            'notification-send',      // إرسال SMS / Email

            'audit-log-list',        // عرض سجلات التدقيق

        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
