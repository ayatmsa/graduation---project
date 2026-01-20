<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashbored\AppointmentController;
use App\Http\Controllers\Dashbored\ContactMessageController;
use App\Http\Controllers\Dashbored\DashboradController;
use App\Http\Controllers\Dashbored\DentalChartController;
use App\Http\Controllers\Dashbored\DoctorController;
use App\Http\Controllers\Dashbored\DoctorScheduleController;
use App\Http\Controllers\Dashbored\MedicalRecordController;
use App\Http\Controllers\Dashbored\PatientController;
use App\Http\Controllers\Dashbored\UserController;
use App\Http\Controllers\Dashbored\RoleController;
use App\Http\Controllers\Dashbored\ServiceController;
use App\Http\Controllers\Dashbored\SpecialtyController;
use App\Http\Controllers\Dashbored\VisitController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashbored\AuditLogController;
use App\Http\Controllers\Reports\AppointmentReportController;

Auth::routes();

// Login + Captcha
Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/refreshcaptcha', [LoginController::class, 'refreshcaptcha'])->name('captcha.refresh');
Route::get('/contact', [ContactController::class, 'index'])->name(name: 'public.contact');
Route::post('/contact', [ContactController::class, 'store'])->name('public.contact.store');








Route::middleware('auth')->group(callback: function () {
    Route::get('/home', [DashboradController::class, 'index'])->name('home');
Route::get('/analytics', [DashboradController::class, 'analytics'])
    ->name('analytics');
    // Users

Route::prefix('users')->name('users.')->group(function () {

    Route::get('/', [UserController::class,'index'])->name('index');
    Route::get('/create', [UserController::class,'create'])->name('create');
    Route::post('/', [UserController::class,'store'])->name('store');

    // ✅ ثابتة قبل {id}
    Route::get('/profile/{id}', [UserController::class,'profile'])->name('profile');
    Route::post('/upload-image', [UserController::class,'ImageUploadStore'])->name('uploadPersonImage');

    Route::get('/change-password', [UserController::class,'changePassword'])->name('password.change');
    Route::post('/change-password', [UserController::class,'updatePassword'])->name('password.update');

    Route::post('/{id}/toggle', [UserController::class,'changeStatus'])->name('toggle');

    // ✅ خليه آخر شي
    Route::get('/{id}', [UserController::class,'show'])->name('show');
    Route::get('/{id}/edit', [UserController::class,'edit'])->name('edit');
    Route::put('/{id}', [UserController::class,'update'])->name('update');
    Route::delete('/{id}', [UserController::class,'destroy'])->name('destroy');
});


    // Roles
    Route::get('/roles',                 [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create',          [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles',                [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{id}',            [RoleController::class, 'show'])->name('roles.show');
    Route::get('/roles/{id}/edit',       [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{id}',            [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{id}',         [RoleController::class, 'destroy'])->name('roles.destroy');

       Route::get('/specialties',              [SpecialtyController::class, 'index'])->name('specialties.index');
    Route::get('/specialties/create',       [SpecialtyController::class, 'create'])->name('specialties.create');
    Route::post('/specialties',             [SpecialtyController::class, 'store'])->name('specialties.store');
    Route::get('/specialties/{id}',         [SpecialtyController::class, 'show'])->name('specialties.show');
    Route::get('/specialties/{id}/edit',    [SpecialtyController::class, 'edit'])->name('specialties.edit');
    Route::put('/specialties/{id}',         [SpecialtyController::class, 'update'])->name('specialties.update');
    Route::delete('/specialties/{id}',      [SpecialtyController::class, 'destroy'])->name('specialties.destroy');

    Route::post('/specialties/{id}/toggle-status', 
        [SpecialtyController::class, 'toggleStatus']
    )->name('specialties.toggleStatus');


        // Services
    Route::get('/services',              [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create',       [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services',             [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{id}',         [ServiceController::class, 'show'])->name('services.show');
    Route::get('/services/{id}/edit',    [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{id}',         [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{id}',      [ServiceController::class, 'destroy'])->name('services.destroy');

    Route::post('/services/{id}/toggle-status', [ServiceController::class, 'toggleStatus'])
        ->name('services.toggleStatus');


        
        // Doctors
    Route::get('/doctors',              [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('/doctors/create',       [DoctorController::class, 'create'])->name('doctors.create');
    Route::post('/doctors',             [DoctorController::class, 'store'])->name('doctors.store');
    Route::get('/doctors/{id}',         [DoctorController::class, 'show'])->name('doctors.show');
    Route::get('/doctors/{id}/edit',    [DoctorController::class, 'edit'])->name('doctors.edit');
    Route::put('/doctors/{id}',         [DoctorController::class, 'update'])->name('doctors.update');
    Route::delete('/doctors/{id}',      [DoctorController::class, 'destroy'])->name('doctors.destroy');

    Route::post('/doctors/{id}/toggle-status', [DoctorController::class, 'toggleStatus'])
        ->name('doctors.toggleStatus');

Route::middleware(['auth','permission:doctor-schedule-manage'])->group(function () {

    // شاشة إدارة جدول دوام الطبيب + الإجازات
    Route::get('/doctors/{id}/schedule', [DoctorScheduleController::class, 'edit'])
        ->name('doctors.schedule.edit');

    // حفظ / إضافة وقت دوام
    Route::post('/doctors/{id}/schedule', [DoctorScheduleController::class, 'storeWorkingHour'])
        ->name('doctors.schedule.store');

    // تعديل وقت دوام
    Route::put('/doctors/{doctorId}/schedule/{scheduleId}', [DoctorScheduleController::class, 'updateWorkingHour'])
        ->name('doctors.schedule.update');

    // حذف وقت دوام
    Route::delete('/doctors/{doctorId}/schedule/{scheduleId}', [DoctorScheduleController::class, 'destroyWorkingHour'])
        ->name('doctors.schedule.destroy');

    // إضافة يوم إجازة
    Route::post('/doctors/{id}/day-offs', [DoctorScheduleController::class, 'storeDayOff'])
        ->name('doctors.dayoffs.store');

    // حذف يوم إجازة
    Route::delete('/doctors/{doctorId}/day-offs/{dayOffId}', [DoctorScheduleController::class, 'destroyDayOff'])
        ->name('doctors.dayoffs.destroy');
});
        // Patients
Route::get('/patients',                 [PatientController::class, 'index'])->name('patients.index');
Route::get('/patients/create',          [PatientController::class, 'create'])->name('patients.create');
Route::post('/patients',                [PatientController::class, 'store'])->name('patients.store');
Route::get('/patients/{id}',            [PatientController::class, 'show'])->name('patients.show');
Route::get('/patients/{id}/edit',       [PatientController::class, 'edit'])->name('patients.edit');
Route::put('/patients/{id}',            [PatientController::class, 'update'])->name('patients.update');
Route::delete('/patients/{id}',         [PatientController::class, 'destroy'])->name('patients.destroy');
Route::post('/patients/{id}/toggle-status', [PatientController::class, 'toggleStatus'])->name('patients.toggleStatus');



Route::get('/medical-records',                     [MedicalRecordController::class, 'index'])->name('medical-records.index');
Route::get('/medical-records/create',              [MedicalRecordController::class, 'create'])->name('medical-records.create');
Route::post('/medical-records',                    [MedicalRecordController::class, 'store'])->name('medical-records.store');

Route::get('/medical-records/{id}',                [MedicalRecordController::class, 'show'])->name('medical-records.show');
Route::get('/medical-records/{id}/edit',           [MedicalRecordController::class, 'edit'])->name('medical-records.edit');
Route::get('/medical-records/{id}/print',          [MedicalRecordController::class, 'print'])->name('medical-records.print');

Route::put('/medical-records/{id}',                [MedicalRecordController::class, 'update'])->name('medical-records.update');
Route::delete('/medical-records/{id}',             [MedicalRecordController::class, 'destroy'])->name('medical-records.destroy');


// ثابتة قبل الديناميكي
Route::get('/appointments/calendar', [AppointmentController::class, 'calendarView'])
    ->name('appointments.calendar');

Route::get('/api/appointments/calendar', [AppointmentController::class, 'calendar'])
    ->name('appointments.calendar.api');

// باقي مسارات المواعيد…
    Route::get('/appointments/manage', [AppointmentController::class, 'manageByPatient'])
        ->name('appointments.manageByPatient');

    Route::post('/appointments/manage/{patientId}', [AppointmentController::class, 'storeForPatient'])
        ->name('appointments.storeForPatient');

    // ✅ جديد: الدكاترة المتاحين
    Route::get('/appointments/available-doctors', [AppointmentController::class, 'availableDoctors'])
        ->name('appointments.availableDoctors');

    // ✅ جديد: الأوقات المتاحة لطبيب في يوم
    Route::get('/appointments/available-slots', [AppointmentController::class, 'availableSlots'])
        ->name('appointments.availableSlots');

    // عندك موجود
    Route::get('/appointments/doctor-schedule', [AppointmentController::class, 'doctorDaySchedule'])
        ->name('appointments.doctorSchedule');



Route::get('/appointments/doctor-schedule', [AppointmentController::class, 'doctorDaySchedule'])->name('appointments.doctorSchedule');
Route::get('/appointments/today', [AppointmentController::class, 'today'])->name('appointments.today');
Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');

// ديناميكي (بعد الثابتة) + قيد بسيط
$encIdRegex = '[A-Za-z0-9_\-=%]+'; 
Route::get('/appointments/{id}', [AppointmentController::class, 'show'])->where('id',$encIdRegex)->name('appointments.show');
Route::get('/appointments/{id}/edit', [AppointmentController::class, 'edit'])->where('id',$encIdRegex)->name('appointments.edit');
Route::put('/appointments/{id}', [AppointmentController::class, 'update'])->where('id',$encIdRegex)->name('appointments.update');
Route::delete('/appointments/{id}', [AppointmentController::class, 'destroy'])->where('id',$encIdRegex)->name('appointments.destroy');
Route::post('/appointments/{id}/cancel', [AppointmentController::class, 'cancel'])->where('id',$encIdRegex)->name('appointments.cancel');
Route::post('/appointments/{id}/status', [AppointmentController::class, 'quickStatus'])->where('id',$encIdRegex)->name('appointments.quickStatus');

Route::get('/reports/appointments.csv', [AppointmentReportController::class,'csv'])->name('reports.appointments.csv');
// routes/web.php
Route::get('/reports/appointments.xlsx', [AppointmentReportController::class,'excel'])
    ->name('reports.appointments.xlsx');

    Route::post('/appointments/{enc}/notify-now', [AppointmentController::class, 'notifyNow'])
         ->name('appointments.notifyNow');

    // صفحة مخطط الأسنان
    Route::get('/patients/{id}/dental-chart', [DentalChartController::class, 'index'])
        ->name('patients.dentalChart');

    // API: بيانات حالة الأسنان (1..32)
    Route::get('/api/patients/{id}/dental-chart', [DentalChartController::class, 'chartData'])
        ->name('api.patients.dentalChart');

    // API: إضافة إجراء
    Route::post('/api/patients/{id}/dental-procedures', [DentalChartController::class, 'storeProcedure'])
        ->name('api.patients.dentalProcedures.store');

    // API: حذف إجراء
    Route::delete('/api/dental-procedures/{procedure}', [DentalChartController::class, 'destroyProcedure'])
        ->name('api.dentalProcedures.destroy');


        // routes/web.php







Route::prefix('visits')->name('visits.')->group(function () {
    Route::get('/',                 [VisitController::class,'index'])->name('index');
    Route::get('/{id}',             [VisitController::class,'show'])->name('show');

    Route::post('/start/{apptId}',  [VisitController::class,'startFromAppointment'])->name('startFromAppointment');
    Route::post('/walk-in',         [VisitController::class,'storeWalkIn'])->name('walkin');

    Route::post('/{id}/close',      [VisitController::class,'close'])->name('close');
    Route::post('/{id}/cancel',     [VisitController::class,'cancel'])->name('cancel');
    Route::post('/{id}/reopen',     [VisitController::class,'reopen'])->name('reopen');

    // Soft-delete
    Route::delete('/{id}',          [VisitController::class,'destroy'])->name('destroy');
    Route::post('/{id}/restore',    [VisitController::class,'restore'])->name('restore');
    Route::delete('/{id}/force',    [VisitController::class,'forceDelete'])->name('force');

    // Print => Browser Print (Save as PDF)
    Route::get('/{id}/print',       [VisitController::class,'print'])->name('print');

    // ✅ Before/After Photos
    Route::post('/{id}/photos',     [VisitController::class,'uploadPhoto'])->name('photos.upload');
    Route::delete('/photos/{photoId}', [VisitController::class,'deletePhoto'])->name('photos.delete');
});






// Contact Messages (Support / Contact Us)
Route::get('/contact-messages',                 [ContactMessageController::class, 'index'])->name('contact_messages.index');
Route::get('/contact-messages/{id}',            [ContactMessageController::class, 'show'])->name('contact_messages.show');
Route::put('/contact-messages/{id}',            [ContactMessageController::class, 'update'])->name('contact_messages.update');
Route::delete('/contact-messages/{id}',         [ContactMessageController::class, 'destroy'])->name('contact_messages.destroy');

// (اختياري) زر تغيير الحالة السريع
Route::post('/contact-messages/{id}/toggle',    [ContactMessageController::class, 'toggleStatus'])->name('contact_messages.toggle');

Route::get('audit-logs', [AuditLogController::class, 'index'])
    ->name('audit_logs.index');
});
