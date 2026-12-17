<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEventSettingsController;
use App\Http\Controllers\Admin\AdminLeaderboardController;
use App\Http\Controllers\Admin\AdminModuleController;
use App\Http\Controllers\Admin\AdminProgressController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminStudentController;
use App\Http\Controllers\Admin\AdminSubmissionController;
use App\Http\Controllers\Admin\AdminTimelineController;
use App\Http\Controllers\PublicModuleFileController;
use App\Http\Controllers\StudentAccessController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentSubmissionController;
use App\Livewire\HomePage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePage::class)->name('home');

Route::get('/modules/{module}/files/{file}', PublicModuleFileController::class)
    ->name('modules.files.download');

Route::get('/access', [StudentAccessController::class, 'show'])->name('student.access');
Route::post('/access', [StudentAccessController::class, 'store'])->name('student.access.store');
Route::post('/access/logout', [StudentAccessController::class, 'destroy'])->name('student.access.logout');

Route::post('/modules/{module}/submissions', [StudentSubmissionController::class, 'store'])
    ->middleware('student.code')
    ->name('modules.submissions.store');

Route::get('/dashboard', [StudentDashboardController::class, 'index'])
    ->middleware('student.code')
    ->name('student.dashboard');

Route::get('/submissions/{submission}', [StudentDashboardController::class, 'showSubmission'])
    ->name('student.submissions.show');
Route::get('/submissions/{submission}/files/{screenshot}', [StudentDashboardController::class, 'showScreenshot'])
    ->name('student.submissions.screenshot');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/students', [AdminStudentController::class, 'index'])->name('students.index');
        Route::get('/students/create', [AdminStudentController::class, 'create'])->name('students.create');
        Route::post('/students', [AdminStudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [AdminStudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [AdminStudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/replace-code', [AdminStudentController::class, 'replaceCode'])->name('students.replace-code');
        Route::post('/students/{student}/toggle-active', [AdminStudentController::class, 'toggleActive'])->name('students.toggle-active');

        Route::get('/modules', [AdminModuleController::class, 'index'])->name('modules.index');
        Route::get('/modules/create', [AdminModuleController::class, 'create'])->name('modules.create');
        Route::post('/modules', [AdminModuleController::class, 'store'])->name('modules.store');
        Route::get('/modules/{module}/edit', [AdminModuleController::class, 'edit'])->name('modules.edit');
        Route::put('/modules/{module}', [AdminModuleController::class, 'update'])->name('modules.update');
        Route::post('/modules/{module}/publish', [AdminModuleController::class, 'publish'])->name('modules.publish');
        Route::post('/modules/{module}/archive', [AdminModuleController::class, 'archive'])->name('modules.archive');
        Route::post('/modules/{module}/check', [AdminModuleController::class, 'check'])->name('modules.check');
        Route::post('/modules/{module}/import-collection', [AdminModuleController::class, 'importCollection'])->name('modules.import-collection');
        Route::post('/modules/{module}/import-spec', [AdminModuleController::class, 'importSpec'])->name('modules.import-spec');
        Route::put('/modules/{module}/test-items', [AdminModuleController::class, 'updateTestItems'])->name('modules.test-items.update');
        Route::post('/modules/quick-upload', [AdminModuleController::class, 'quickUploadFile'])->name('modules.files.quick-upload');
        Route::post('/modules/{module}/files', [AdminModuleController::class, 'storeFile'])->name('modules.files.store');
        Route::get('/modules/{module}/reference-code', [AdminModuleController::class, 'referenceCode'])->name('modules.reference-code');
        Route::get('/modules/{module}/files/{file}', [AdminModuleController::class, 'downloadFile'])->name('modules.files.download');
        Route::delete('/modules/{module}/files/{file}', [AdminModuleController::class, 'destroyFile'])->name('modules.files.destroy');

        Route::get('/submissions', [AdminSubmissionController::class, 'index'])->name('submissions.index');
        Route::post('/submissions/regrade-frontends', [AdminSubmissionController::class, 'regradeStoredFrontends'])->name('submissions.regrade-frontends');
        Route::get('/submissions/{submission}', [AdminSubmissionController::class, 'show'])->name('submissions.show');
        Route::get('/submissions/{submission}/code', [AdminSubmissionController::class, 'code'])->name('submissions.code');
        Route::get('/submissions/{submission}/download/{part}', [AdminSubmissionController::class, 'downloadZip'])
            ->whereIn('part', ['backend', 'frontend'])
            ->name('submissions.download-zip');
        Route::post('/submissions/{submission}/regrade', [AdminSubmissionController::class, 'regrade'])->name('submissions.regrade');
        Route::post('/submissions/{submission}/override', [AdminSubmissionController::class, 'override'])->name('submissions.override');
        Route::post('/submissions/{submission}/design-rating', [AdminSubmissionController::class, 'rateDesign'])->name('submissions.design-rating');

        Route::get('/leaderboard', [AdminLeaderboardController::class, 'index'])->name('leaderboard.index');
        Route::get('/progress', [AdminProgressController::class, 'index'])->name('progress.index');
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/csv', [AdminReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/pdf', [AdminReportController::class, 'pdf'])->name('reports.pdf');

        Route::get('/event-settings', [AdminEventSettingsController::class, 'edit'])->name('event-settings.edit');
        Route::put('/event-settings', [AdminEventSettingsController::class, 'update'])->name('event-settings.update');

        Route::get('/timeline', [AdminTimelineController::class, 'index'])->name('timeline.index');
        Route::post('/timeline', [AdminTimelineController::class, 'store'])->name('timeline.store');
        Route::put('/timeline/{timelineItem}', [AdminTimelineController::class, 'update'])->name('timeline.update');
        Route::delete('/timeline/{timelineItem}', [AdminTimelineController::class, 'destroy'])->name('timeline.destroy');

        Route::view('/worker', 'admin.worker.index')->name('worker.index');
    });
});
