<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // 1) عرّفي كل الصلاحيات (قديمة + جديدة) مرّة وحدة
        $allPermissions = [
            // Roles
            'role-list','role-create','role-edit','role-delete',

            // Users
            'user-list','user-create','user-edit','user-delete','user-changestatus',

            // Specialties
            'specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus',

            // Doctors
            'doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-schedule-manage',

            // Patients
            'patient-list','patient-create','patient-edit','patient-delete','patient-files-upload',

            // Appointments
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',

            // Services
            'service-list','service-create','service-edit','service-delete',

            // Medical records
            'medical-record-list','medical-record-create','medical-record-edit',

            // Dental chart
            'dental-chart-view','dental-chart-update',

            // Dashboard/Reports/Comms
            'dashboard-view','report-view',
            'contact-message-list','notification-send',

            // ===== Visits (مفصّلة) =====
            'visit-list',          // عرض index/show
            'visit-create',        // startFromAppointment/storeWalkIn
            'visit-close',         // close
            'visit-cancel',        // cancel
            'visit-reopen',        // reopen
            'visit-archive',       // destroy (soft delete)
            'visit-restore',       // restore
            'visit-force-delete',  // forceDelete

            'support-list',
            'support-edit', 
            'support-delete',
            'audit-log-list',
            
        ];

        foreach ($allPermissions as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }

        // 2) الأدوار
        $superAdmin   = Role::firstOrCreate(['name' => 'super_admin']);
        $admin        = Role::firstOrCreate(['name' => 'admin']);
        $doctor       = Role::firstOrCreate(['name' => 'doctor']);
        $receptionist = Role::firstOrCreate(['name' => 'receptionist']);
        $nurse        = Role::firstOrCreate(['name' => 'nurse']);

        // 3) super_admin ياخذ كل شي
        $superAdmin->syncPermissions(Permission::all());

        // 4) admin: صلاحيات كاملة بما فيها كل إجراءات الزيارة
        $admin->syncPermissions([
            'role-list','role-create','role-edit','role-delete',
            'user-list','user-create','user-edit','user-delete','user-changestatus',
            'specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus',
            'doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-schedule-manage',
            'patient-list','patient-create','patient-edit','patient-delete','patient-files-upload',
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',
            'service-list','service-create','service-edit','service-delete',
            'medical-record-list','medical-record-create','medical-record-edit',
            'dental-chart-view','dental-chart-update',
            'dashboard-view','report-view',
            'contact-message-list','notification-send',

            // Visits - كامل
            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
            'visit-archive','visit-restore','visit-force-delete',
            'support-list','support-edit','support-delete',
        ]);

        // 5) doctor: من غير أرشفة/استرجاع/حذف نهائي
        $doctor->syncPermissions([
            'patient-list',
            'medical-record-list','medical-record-create','medical-record-edit',
            'dental-chart-view','dental-chart-update',
            'appointment-list','doctor-schedule-manage','report-appointments',
            'dashboard-view',

            // Visits
            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
        ]);

        // 6) receptionist: عرض/إنشاء/إلغاء (بدون إقفال/إعادة فتح/أرشفة)
        $receptionist->syncPermissions([
            'patient-list','patient-create',
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',
            'contact-message-list','notification-send',

            // Visits
            'visit-list','visit-create','visit-cancel',
        ]);

        // 7) nurse: أقل صلاحيات لازمة
        $nurse->syncPermissions([
            'patient-list',
            'medical-record-list','medical-record-create',
            'appointment-list',

            // ممكن تسمحي بالعرض فقط
            'visit-list',
        ]);
    }
}
