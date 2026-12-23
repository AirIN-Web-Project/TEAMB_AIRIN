<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\IssueCategoryController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ReportRecapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MiniDashboardController;
use App\Http\Controllers\RepairPhotoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportPhotoController;
use App\Http\Controllers\ResidentAnnouncementController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\TechnicianTaskController;
use App\Livewire\ReportVerificationDetails;
use App\Livewire\ReportVerificationQueue;
use App\Livewire\TechnicianAssignmentManage;
use App\Livewire\TechnicianAssignments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'))->name('home');

Route::middleware(['auth', 'role:officer'])->group(function () {
    Route::get('/verification', ReportVerificationQueue::class)->name('reports.verification');
    Route::get('/verify-reports', ReportVerificationQueue::class)->name('reports.verify');
    Route::get('/verification/{report}', ReportVerificationDetails::class)->name('reports.verification.details');
});

// Authentication Routes (UC-01)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Admin routes — protected by auth and the admin role check.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Issue Categories — PBI-05 (create/store), PBI-06 (index), PBI-07 (edit/update), PBI-08 (deactivate)
    Route::get('issue-categories', [IssueCategoryController::class, 'index'])
        ->name('issue-categories.index');
    Route::get('issue-categories/create', [IssueCategoryController::class, 'create'])
        ->name('issue-categories.create');
    Route::post('issue-categories', [IssueCategoryController::class, 'store'])
        ->name('issue-categories.store');
    Route::get('issue-categories/{issue_category}/edit', [IssueCategoryController::class, 'edit'])
        ->name('issue-categories.edit');
    Route::put('issue-categories/{issue_category}', [IssueCategoryController::class, 'update'])
        ->name('issue-categories.update');
    Route::patch('issue-categories/{issue_category}/deactivate', [IssueCategoryController::class, 'deactivate'])
        ->name('issue-categories.deactivate');
});

// Resident: Home, Report History & Details (PBI-17 to PBI-20)
Route::middleware(['auth', 'role:resident'])->group(function () {
    Route::livewire('resident/home', 'pages::resident.home')->name('resident.home');
    Route::livewire('notifications', 'pages::notifications.index')->name('notifications.index');
    Route::livewire('reports/create', 'pages::reports.create')->name('reports.create');
    Route::livewire('reports', 'pages::reports.index')->name('reports.index');
    Route::livewire('reports/{report}/timeline', 'pages::reports.timeline')->name('reports.timeline');
    Route::livewire('reports/{report}', 'pages::reports.show')->name('reports.show');
    Route::livewire('reports/{report}/edit', 'pages::reports.edit')->name('reports.edit');
    Route::get('reports/{report}/photo', ReportPhotoController::class)->name('reports.photo');
    Route::get('announcements', [ResidentAnnouncementController::class, 'index'])->name('resident.announcements.index');
    Route::get('announcements/{announcement}', [ResidentAnnouncementController::class, 'show'])->name('resident.announcements.show');

    // Resident feedback and reopen requests (PBI-38, PBI-39)
    Route::livewire('feedback', 'pages::feedback.index')->name('resident.feedback.index');
    Route::livewire('feedback/{report}', 'pages::feedback.show')->name('resident.feedback.show');
});

// Technician: complete a task with notes and a proof photo, or postpone it (PBI-32 to PBI-34)
Route::middleware(['auth', 'role:technician'])
    ->prefix('technician')
    ->name('technician.')
    ->group(function () {
        Route::livewire('tasks', 'pages::technician.tasks.index')->name('tasks.index');
        Route::livewire('tasks/{report}/complete', 'pages::technician.tasks.complete')->name('tasks.complete');
        Route::livewire('tasks/{report}/completed', 'pages::technician.tasks.completed')->name('tasks.completed');
        Route::livewire('tasks/{report}/postpone', 'pages::technician.tasks.postpone')->name('tasks.postpone');
    });

// Repair proof photo: visible to the technician, the reporting resident and the office (PBI-33)
Route::middleware('auth')
    ->get('reports/{report}/repair-photo', RepairPhotoController::class)
    ->name('reports.repair-photo');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Send signed-in users to their own home page (used by the admin sidebar).
Route::middleware('auth')->get('/dashboard', function () {
    return match (Auth::user()?->role) {
        'admin' => redirect()->route('admin.regions.index'),
        'officer' => redirect()->route('officer.dashboard'),
        'technician' => redirect()->route('technician.tasks.index'),
        'resident' => redirect()->route('resident.home'),
        default => view('dashboard'),
    };
})->name('dashboard');

// Officer & Admin: Mini Dashboard (Feature 12, PBI-41 to PBI-43)
Route::middleware(['auth', 'role:officer'])
    ->get('officer/dashboard', [MiniDashboardController::class, 'index'])
    ->name('officer.dashboard');

Route::middleware(['auth', 'role:admin'])
    ->get('admin/dashboard', [MiniDashboardController::class, 'index'])
    ->name('admin.dashboard');

// Admin: Region Master Data (PBI-01 to PBI-04)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('regions', RegionController::class)->except(['show']);
        Route::get('recap', [ReportRecapController::class, 'index'])->name('recap.index');
        Route::get('recap/export/pdf', [ReportRecapController::class, 'pdf'])->name('recap.pdf');
        Route::get('recap/export/excel', [ReportRecapController::class, 'excel'])->name('recap.excel');
        Route::resource('announcements', AnnouncementController::class)->except(['show']);
        Route::patch('announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');
        Route::patch('announcements/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])->name('announcements.unpublish');
    });

// Technician Data Management (PBI-09 to PBI-12)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::livewire('technicians', 'pages::technicians.index')->name('technicians.index');
    Route::livewire('technicians/{technician}/edit', 'pages::technicians.edit')->name('technicians.edit');
    Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
    Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');

    Route::redirect('admin/technicians', '/technicians')->name('admin.technicians.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('technicians/create', [TechnicianController::class, 'create'])->name('technicians.create');
        Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    });

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}

// Officer: Report Verification
Route::middleware(['auth', 'role:officer'])
    ->prefix('officer')
    ->name('officer.')
    ->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/{report}', [ReportController::class, 'show'])
            ->name('reports.show');

        Route::post('/reports/{report}/accept', [ReportController::class, 'accept'])
            ->name('reports.accept');

        Route::post('/reports/{report}/reject', [ReportController::class, 'reject'])
            ->name('reports.reject');

        // Technician Assignment (PBI-25 to PBI-28)
        Route::get('/assignments', TechnicianAssignments::class)
            ->name('assignments.index');
        Route::get('/assignments/{report}', TechnicianAssignmentManage::class)
            ->name('assignments.manage');

        // Resident feedback list (PBI-40)
        Route::livewire('/feedback', 'pages::officer.feedback.index')
            ->name('feedback.index');
    });

// Technician: View Assigned Tasks, Details, Photo & Mark In Progress (PBI-29 to PBI-31)
Route::middleware(['auth', 'role:technician'])
    ->prefix('technician')
    ->name('technician.')
    ->group(function () {
        Route::get('/tasks', [TechnicianTaskController::class, 'index'])
            ->name('tasks.index');

        Route::get('/tasks/{task}', [TechnicianTaskController::class, 'show'])
            ->name('tasks.show');

        Route::get('/tasks/{task}/photo', [TechnicianTaskController::class, 'photo'])
            ->name('tasks.photo');

        Route::patch('/tasks/{task}/start', [TechnicianTaskController::class, 'start'])
            ->name('tasks.start');
    });
