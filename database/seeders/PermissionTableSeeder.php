<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       
        $permissions = [
            'role-list',//1
           'role-create',//2
           'role-edit',//3
           'role-delete',//4

           'user-list',//5
           'user-create',//6
           'user-edit',//7
           'user-delete',//8
           'user-changestatus',//9

               'specialty-list',
    'specialty-create',
    'specialty-edit',
    'specialty-delete',
    'specialty-changestatus',

          

         ];
      
         foreach ($permissions  as $index => $permission) {
              Permission::create(['id'=> $index+1  ,'name' => $permission]);

              
            }



  

    

}
}
