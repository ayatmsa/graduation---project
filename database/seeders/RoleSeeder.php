<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = [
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

            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
            'visit-archive','visit-restore','visit-force-delete',

            'support-list','support-edit','support-delete',

            'audit-log-list',
        ];

        foreach ($allPermissions as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }

        $superAdmin   = Role::firstOrCreate(['name' => 'super_admin']);
        $admin        = Role::firstOrCreate(['name' => 'admin']);
        $doctor       = Role::firstOrCreate(['name' => 'doctor']);
        $receptionist = Role::firstOrCreate(['name' => 'receptionist']);
        $nurse        = Role::firstOrCreate(['name' => 'nurse']);

        $superAdmin->syncPermissions(Permission::all());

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

            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
            'visit-archive','visit-restore','visit-force-delete',

            'support-list','support-edit','support-delete',

            'audit-log-list',
        ]);

        $doctor->syncPermissions([
            'patient-list',
            'medical-record-list','medical-record-create','medical-record-edit',
            'dental-chart-view','dental-chart-update',
            'appointment-list','doctor-schedule-manage','report-appointments',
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
            'medical-record-list','medical-record-create',
            'appointment-list',
            'visit-list',
        ]);
    }
}
