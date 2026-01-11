<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionTableSeeder extends Seeder
{
    public function run(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'role-list','role-create','role-edit','role-delete',
            'user-list','user-create','user-edit','user-delete','user-changestatus',

            'specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus',

            'doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-schedule-manage',

            'patient-list','patient-create','patient-edit','patient-delete','patient-files-upload',

            'appointment-list','appointment-create','appointment-edit','appointment-cancel','report-appointments',

            'service-list','service-create','service-edit','service-delete','service-changestatus',

            'medical-record-list','medical-record-create','medical-record-edit','medical-record-delete',

            'visit-list','visit-create','visit-close','visit-cancel','visit-reopen',
            'visit-force-delete','visit-archive','visit-restore',

            'support-list','support-edit','support-delete',

            'dental-chart-view','dental-chart-update',

            'dashboard-view','report-view',

            'contact-message-list','notification-send',

            'audit-log-list',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
