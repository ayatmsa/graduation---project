<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // (اختياري) ضمان وجود كل permissions بالـ web guard
        $allPermissions = [
            'role-list','role-create','role-edit','role-delete',
            'user-list','user-create','user-edit','user-delete','user-changestatus',
            'specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus',
            'doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-schedule-manage',
            'patient-list','patient-create','patient-edit','patient-delete','patient-files-upload',
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',
            'service-list','service-create','service-edit','service-delete','service-changestatus',
            'medical-record-list','medical-record-create','medical-record-edit','medical-record-delete',
            'dental-chart-view','dental-chart-update',
            'dashboard-view','report-view',
            'contact-message-list','notification-send',
            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen','visit-archive','visit-restore','visit-force-delete',
            'support-list','support-edit','support-delete',
            'audit-log-list',
        ];

        foreach ($allPermissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $superAdmin   = Role::firstOrCreate(['name' => 'super_admin',   'guard_name' => 'web']);
        $admin        = Role::firstOrCreate(['name' => 'admin',         'guard_name' => 'web']);
        $doctor       = Role::firstOrCreate(['name' => 'doctor',        'guard_name' => 'web']);
        $receptionist = Role::firstOrCreate(['name' => 'receptionist',  'guard_name' => 'web']);
        $nurse        = Role::firstOrCreate(['name' => 'nurse',         'guard_name' => 'web']);

        $superAdmin->syncPermissions(Permission::where('guard_name','web')->get());

        $admin->syncPermissions([
            'role-list','role-create','role-edit','role-delete',
            'user-list','user-create','user-edit','user-delete','user-changestatus',
            'specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus',
            'doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-schedule-manage',
            'patient-list','patient-create','patient-edit','patient-delete','patient-files-upload',
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',
            'service-list','service-create','service-edit','service-delete','service-changestatus',
            'medical-record-list','medical-record-create','medical-record-edit','medical-record-delete',
            'dental-chart-view','dental-chart-update',
            'dashboard-view','report-view',
            'contact-message-list','notification-send',
            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen','visit-archive','visit-restore','visit-force-delete',
            'support-list','support-edit','support-delete',
            'audit-log-list',
        ]);

        $doctor->syncPermissions([
            'patient-list',
            'appointment-list','doctor-schedule-manage','report-appointments',
            'medical-record-list','medical-record-create','medical-record-edit',
            'dental-chart-view','dental-chart-update',
            'dashboard-view',
            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
        ]);

        $receptionist->syncPermissions([
            'patient-list','patient-create',
            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',
            'contact-message-list','notification-send',
            'visit-list','visit-create','visit-cancel',
        ]);

        $nurse->syncPermissions([
            'patient-list',
            'appointment-list',
            'medical-record-list','medical-record-create',
            'visit-list',
        ]);
    }
}
