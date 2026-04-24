<?php

use App\Http\Controllers\Admin\AdminLegacyPageController;
use App\Http\Controllers\Admin\CreateFacultyAccountController;
use App\Http\Controllers\Admin\ManageAcademicYearsController;
use App\Http\Controllers\Admin\ManageAcademicStructureController;
use App\Http\Controllers\Admin\ManageRoomsController;
use App\Http\Controllers\Admin\ManageFacultyController;
use App\Http\Controllers\Admin\ManageFacultyAssignmentsController;
use App\Http\Controllers\Admin\ManageProgramsController;
use App\Http\Controllers\Admin\ManageStudentsController;
use App\Http\Controllers\Admin\MyFilesController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\TeachersPerformanceController;
use App\Http\Controllers\Admin\FacultyActivityLogsController;
use App\Http\Controllers\Admin\UploadFormsController;
use App\Http\Controllers\Admin\UploadController;
use App\Http\Controllers\Admin\ViewFormsController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForcePasswordChangeController;
use App\Http\Controllers\Faculty\UserDashboardController;
use App\Http\Controllers\Faculty\ManageClassController;
use App\Http\Controllers\Faculty\SearchStudentsController;
use App\Http\Controllers\Faculty\FacultyContentController;
use App\Http\Controllers\Faculty\GenerateAiLessonController;
use App\Http\Controllers\Faculty\FacultyMyFilesController;
use App\Http\Controllers\Faculty\FacultyArchiveController;
use App\Http\Controllers\Faculty\FacultySearchController;
use App\Http\Controllers\Faculty\FacultyUploadController;
use App\Http\Controllers\Faculty\AiCheckerController;
use App\Http\Controllers\Faculty\AiQuizController;
use App\Http\Controllers\Faculty\AiTutorController;
use App\Http\Controllers\Faculty\AiChatController;
use App\Http\Controllers\Faculty\ProficiencyAnalyzerController;
use App\Http\Controllers\Faculty\ValidateAiController;
use App\Http\Controllers\Faculty\FacultyRemedialController;
use App\Http\Controllers\Faculty\MyScheduleController;
use App\Http\Controllers\Faculty\OnlineClassRecordsController as FacultyOnlineClassRecordsController;
use App\Http\Controllers\Faculty\TestBankController;
use App\Http\Controllers\Faculty\SubmissionsController;
use App\Http\Controllers\Faculty\StudentRemedialController;
use App\Http\Controllers\Faculty\GenerateReviewerController;
use App\Http\Controllers\Faculty\GenerateGroupReviewerController;
use App\Http\Controllers\Faculty\GetFacultyFilesController;
use App\Http\Controllers\Faculty\ApproveReviewerController;
use App\Http\Controllers\Faculty\GetRemedialQuizController;
use App\Http\Controllers\Faculty\SubmitRemedialController;
use App\Http\Controllers\Admin\ManageFacultyScheduleController;
use App\Http\Controllers\Admin\ManageLessonApprovalsController;
use App\Http\Controllers\Admin\OnlineClassRecordsController as AdminOnlineClassRecordsController;
use App\Http\Controllers\Admin\AddAcademicYearController;
use App\Http\Controllers\Admin\GetFacultyPerformanceController;
use App\Http\Controllers\FacultyChangePasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FileBrowserController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\Faculty\ReminderController;
use Illuminate\Support\Facades\Route;

$apiDocs = [ApiDocsController::class, 'swagger'];
Route::get('/docs/api', $apiDocs)->name('api.docs');
Route::get('/api-docs', $apiDocs)->name('api.docs.short');
Route::get('/swagger', $apiDocs)->name('api.docs.swagger');

Route::get('/', function () {
    return view('landing');
});

Route::match(['get', 'post'], '/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'password.changed', 'legacy.dashboard'])
    ->name('dashboard.admin');

Route::match(['get', 'post'], '/dashboard/admin', [DashboardController::class, 'index'])
    ->middleware(['auth', 'password.changed', 'legacy.dashboard'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/force-password-change', [ForcePasswordChangeController::class, 'show'])
        ->name('password.force.show');
    Route::post('/force-password-change/otp', [ForcePasswordChangeController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('password.force.send-otp');
    Route::put('/force-password-change', [ForcePasswordChangeController::class, 'update'])
        ->name('password.force.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /** Faculty only: change password from profile (OTP emailed before new password applies). */
    Route::post('/faculty/change-password/request-otp', [FacultyChangePasswordController::class, 'requestOtp'])
        ->middleware(['throttle:8,1'])
        ->name('faculty.change-password.request-otp');
    Route::post('/faculty/change-password/resend-otp', [FacultyChangePasswordController::class, 'resendOtp'])
        ->middleware(['throttle:8,1'])
        ->name('faculty.change-password.resend-otp');
    Route::post('/faculty/change-password/verify', [FacultyChangePasswordController::class, 'verify'])
        ->name('faculty.change-password.verify');

    Route::match(['get', 'post'], '/user', [UserDashboardController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('dashboard.user');

    Route::match(['get', 'post'], '/dashboard/user', [UserDashboardController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.user-dashboard');

    Route::match(['get', 'post'], '/user.php', [UserDashboardController::class, 'index'])
        ->middleware(['legacy.dashboard']);

    Route::post('/auth/first-change-password', [UserDashboardController::class, 'firstChangePassword'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.first-change-password');

    Route::match(['get', 'post'], '/manage-class', [ManageClassController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.manage-class');

    Route::match(['get', 'post'], '/faculty-content', [FacultyContentController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.content');

    Route::get('/faculty/view-forms', [ViewFormsController::class, 'index'])
        ->middleware(['password.changed', 'legacy.dashboard'])
        ->name('faculty.view-forms');

    Route::get('/faculty-content.php', function () {
        return redirect()->route('faculty.content');
    })->middleware(['legacy.dashboard']);

    Route::match(['get', 'post'], '/my-files', [FacultyMyFilesController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.my-files');

    Route::get('/user-myfiles.php', function () {
        return redirect()->route('faculty.my-files', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::match(['get', 'post'], '/archive', [FacultyArchiveController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.archive');

    Route::get('/user-archive.php', function () {
        return redirect()->route('faculty.archive', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::match(['get', 'post'], '/search', [FacultySearchController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.search');

    Route::get('/user-search.php', function () {
        return redirect()->route('faculty.search', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::match(['get', 'post'], '/upload', [FacultyUploadController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.upload');

    Route::get('/user-upload.php', function () {
        return redirect()->route('faculty.upload', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::get('/ai-checker', [AiCheckerController::class, 'show'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-checker');

    Route::post('/ajax/ai-analyze', [AiCheckerController::class, 'analyze'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-analyze');

    Route::get('/ai-quiz-generator', [AiQuizController::class, 'show'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.quiz-generator');

    Route::post('/ajax/generate-quiz', [AiQuizController::class, 'generateQuiz'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.generate-quiz');

    Route::post('/ajax/save-to-test-bank', [AiQuizController::class, 'saveToTestBank'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.save-to-test-bank');

    Route::get('/ai-tutor', [AiTutorController::class, 'show'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-tutor');

    Route::post('/ajax/ai-chat', [AiChatController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-chat');

    // AI Chat Sessions - Chat History Management
    Route::get('/ajax/ai-chat-sessions', [AiChatController::class, 'getSessions'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-chat-sessions');

    Route::get('/ajax/ai-chat-messages', [AiChatController::class, 'getSessionMessages'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-chat-messages');

    Route::post('/ajax/ai-chat-delete', [AiChatController::class, 'deleteSession'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.ai-chat-delete');

    // Legacy URL redirects for AI pages
    Route::get('/ai-checker.php', function () {
        return redirect()->route('faculty.ai-checker', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::get('/ai-quiz-generator.php', function () {
        return redirect()->route('faculty.quiz-generator', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::get('/ai-tutor.php', function () {
        return redirect()->route('faculty.ai-tutor', request()->query());
    })->middleware(['legacy.dashboard']);

    Route::post('/ajax/generate-ai-lesson', GenerateAiLessonController::class)
        ->middleware(['legacy.dashboard'])
        ->name('faculty.generate-ai-lesson');

    Route::post('/ajax/generate-ai-lesson.php', function () {
        return app(GenerateAiLessonController::class)(request());
    })->middleware(['legacy.dashboard']);

    Route::get('/ajax/search-students.php', [SearchStudentsController::class, 'index'])
        ->middleware(['legacy.dashboard']);

    // ─── Faculty: Proficiency Analyzer ────────────────────────────────────────
    Route::match(['get', 'post'], '/proficiency-analyzer', [ProficiencyAnalyzerController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.proficiency-analyzer');

    Route::get('/proficiency_analyzer.php', function () {
        return redirect()->route('faculty.proficiency-analyzer', request()->query());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty: Validate AI Content ─────────────────────────────────────────
    Route::match(['get', 'post'], '/validate-ai-content', [ValidateAiController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.validate-ai-content');

    Route::get('/validate_ai_content.php', function () {
        return redirect()->route('faculty.validate-ai-content', request()->query());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty: Remedial Portal ──────────────────────────────────────────────
    Route::get('/faculty-remedial', [FacultyRemedialController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.faculty-remedial');

    Route::get('/faculty-remedial.php', function () {
        return redirect()->route('faculty.faculty-remedial');
    })->middleware(['legacy.dashboard']);

    // ─── Faculty: My Schedule ──────────────────────────────────────────────────
    Route::match(['get', 'post'], '/my-schedule', [MyScheduleController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.my-schedule');

    Route::get('/my-schedule.php', function () {
        return redirect()->route('faculty.my-schedule');
    })->middleware(['legacy.dashboard']);

    Route::match(['get', 'post'], '/faculty/online-class-records', [FacultyOnlineClassRecordsController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.online-class-records');

    // ─── Faculty: Test Bank ────────────────────────────────────────────────────
    Route::match(['get', 'post'], '/test-bank', [TestBankController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.test-bank');

    Route::get('/test-bank.php', function () {
        return redirect()->route('faculty.test-bank', request()->query());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty: Submissions ──────────────────────────────────────────────────
    Route::match(['get', 'post'], '/submissions', [SubmissionsController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.submissions');

    Route::get('/submissions.php', function () {
        return redirect()->route('faculty.submissions', request()->query());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty: Student Remedial ─────────────────────────────────────────────
    Route::match(['get', 'post'], '/student-remedial', [StudentRemedialController::class, 'index'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.student-remedial');

    Route::get('/student-remedial.php', function () {
        return redirect()->route('faculty.student-remedial', request()->query());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty AJAX: Generate Reviewer (individual) ─────────────────────────
    Route::post('/ajax/generate-reviewer', [GenerateReviewerController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.generate-reviewer');

    Route::post('/ajax/generate-reviewer.php', function () {
        return app(GenerateReviewerController::class)->handle(request());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty AJAX: Generate Group Reviewer (NEW) ──────────────────────────
    Route::post('/ajax/generate-group-reviewer', [GenerateGroupReviewerController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.generate-group-reviewer');

    Route::post('/ajax/generate-group-reviewer.php', function () {
        return app(GenerateGroupReviewerController::class)->handle(request());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty AJAX: Get Faculty Files for My Files picker (NEW) ────────────
    Route::get('/ajax/get-faculty-files', [GetFacultyFilesController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.get-faculty-files');

    // ─── Faculty AJAX: Approve Reviewer ───────────────────────────────────────
    Route::post('/ajax/approve-reviewer', [ApproveReviewerController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.approve-reviewer');

    Route::post('/ajax/approve-reviewer.php', function () {
        return app(ApproveReviewerController::class)->handle(request());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty AJAX: Get Remedial Quiz ──────────────────────────────────────
    Route::get('/ajax/get-remedial-quiz', [GetRemedialQuizController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.get-remedial-quiz');

    Route::get('/ajax/get-remedial-quiz.php', function () {
        return app(GetRemedialQuizController::class)->handle(request());
    })->middleware(['legacy.dashboard']);

    // ─── Faculty AJAX: Submit Remedial ────────────────────────────────────────
    Route::post('/ajax/submit-remedial', [SubmitRemedialController::class, 'handle'])
        ->middleware(['legacy.dashboard'])
        ->name('faculty.submit-remedial');

    Route::post('/ajax/submit-remedial.php', function () {
        return app(SubmitRemedialController::class)->handle(request());
    })->middleware(['legacy.dashboard']);

    // ─── Admin: Manage Faculty Schedule ───────────────────────────────────────
    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/online-class-records', [AdminOnlineClassRecordsController::class, 'index'])
        ->name('admin.online-class-records');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-faculty-schedule', [ManageFacultyScheduleController::class, 'index'])
        ->name('admin.manage-faculty-schedule');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->get('/manage-faculty-schedule.php', function () {
            return redirect()->route('admin.manage-faculty-schedule', request()->query());
        });

    // ─── Admin: Add Academic Year ──────────────────────────────────────────────
    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/add-academic-year', [AddAcademicYearController::class, 'index'])
        ->name('admin.add-academic-year');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->get('/add-academic-year.php', function () {
            return redirect()->route('admin.add-academic-year', request()->query());
        });

    // ─── Admin AJAX: Get Faculty Performance ──────────────────────────────────
    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->get('/admin/get-faculty-performance', [GetFacultyPerformanceController::class, 'handle'])
        ->name('admin.get-faculty-performance');

    Route::middleware(['legacy.dashboard'])
        ->get('/get-faculty-performance.php', function () {
            return app(GetFacultyPerformanceController::class)->handle(request());
        });

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-academic-years', [ManageAcademicYearsController::class, 'index'])
        ->name('admin.manage-academic-years');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-academic-years.php', [ManageAcademicYearsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-faculty-assignments', [ManageFacultyAssignmentsController::class, 'index'])
        ->name('admin.faculty-assignments');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-faculty-assignments.php', [ManageFacultyAssignmentsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/create-faculty-account', [CreateFacultyAccountController::class, 'index'])
        ->name('admin.create-faculty-account');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->post('/admin/create-faculty-account/bulk-import', [CreateFacultyAccountController::class, 'bulkImport'])
        ->name('admin.create-faculty-account.bulk-import');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/create-faculty-account.php', [CreateFacultyAccountController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-lesson-approvals', [ManageLessonApprovalsController::class, 'index'])
        ->name('admin.manage-lesson-approvals');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-faculty', [ManageFacultyController::class, 'index'])
        ->name('admin.manage-faculty');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->get('/admin/manage-faculty/shs-options', [ManageFacultyController::class, 'shsOptions'])
        ->name('admin.manage-faculty.shs-options');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-faculty.php', [ManageFacultyController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-academic-structure', [ManageAcademicStructureController::class, 'index'])
        ->name('admin.manage-academic-structure');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-academic-structure.php', [ManageAcademicStructureController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-rooms', [ManageRoomsController::class, 'index'])
        ->name('admin.manage-rooms');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-rooms.php', [ManageRoomsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-programs', [ManageProgramsController::class, 'index'])
        ->name('admin.manage-programs');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-programs.php', [ManageProgramsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/manage-students', [ManageStudentsController::class, 'index'])
        ->name('admin.manage-students');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/manage-students.php', [ManageStudentsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/myfiles', [MyFilesController::class, 'index'])
        ->name('admin.myfiles');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/myfiles.php', [MyFilesController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/search', [SearchController::class, 'index'])
        ->name('admin.search');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/search.php', [SearchController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/teachers-performance', [TeachersPerformanceController::class, 'index'])
        ->name('admin.teachers-performance');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/faculty-activity-logs', [FacultyActivityLogsController::class, 'index'])
        ->name('admin.faculty-activity-logs');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/teachers-performance.php', [TeachersPerformanceController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/upload-forms', [UploadFormsController::class, 'index'])
        ->name('admin.upload-forms');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/upload-forms.php', [UploadFormsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/upload', [UploadController::class, 'index'])
        ->name('admin.upload');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/upload.php', [UploadController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/view-forms', [ViewFormsController::class, 'index'])
        ->name('admin.view-forms');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/view-forms.php', [ViewFormsController::class, 'index']);

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/archive', [ArchiveController::class, 'index'])
        ->name('admin.archive');

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/archive.php', [ArchiveController::class, 'index']);

    $adminLegacyMap = [
    ];

    Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
        ->match(['get', 'post'], '/admin/{page}', [AdminLegacyPageController::class, 'show'])
        ->name('admin.page');

    foreach ($adminLegacyMap as $pageKey => $file) {
        Route::middleware(['password.changed', 'legacy.dashboard', 'admin.blade.legacy'])
            ->match(['get', 'post'], '/'.$file, [AdminLegacyPageController::class, 'show'])
            ->defaults('page', $pageKey);
    }
});

// ── File Browser (migrated to full Laravel) ───────────────────────────────────
Route::middleware(['auth', 'password.changed', 'legacy.dashboard'])->group(function () {

    // Clean URLs
    Route::get('/files/browse', [FileBrowserController::class, 'index'])
        ->name('files.browse');

    Route::get('/files/download', [FileBrowserController::class, 'download'])
        ->name('files.download');

    Route::post('/files/delete', [FileBrowserController::class, 'delete'])
        ->name('files.delete');

    Route::post('/files/upload', [FileBrowserController::class, 'upload'])
        ->name('files.upload');

    Route::post('/files/archive', [FileBrowserController::class, 'archive'])
        ->name('files.archive');

    Route::post('/files/folder', [FileBrowserController::class, 'createFolder'])
        ->name('files.folder.create');

    // Legacy URL compatibility – redirect to clean URLs
    Route::get('/files/browse.php', function () {
        return redirect()->away(url('/files/browse') . (request()->getQueryString() ? '?' . request()->getQueryString() : ''));
    });

    Route::get('/files/view.php', function () {
        return redirect()->away(url('/files/browse') . (request()->getQueryString() ? '?' . request()->getQueryString() : ''));
    });

    Route::get('/files/download.php', function () {
        return redirect()->route('files.download', request()->query());
    });

    Route::match(['get', 'post'], '/files/delete.php', function () {
        return redirect()->route('files.browse', ['program_id' => request()->input('program_id', request()->query('program_id', 0))]);
    });

    Route::post('/files/upload_handler.php', function () {
        return redirect()->route('files.browse', request()->query());
    });

    Route::match(['get', 'post'], '/files/archive.php', function () {
        return redirect()->route('files.browse', ['program_id' => request()->query('program_id', 0)]);
    });

    Route::match(['get', 'post'], '/folder/create.php', function () {
        return redirect()->route('files.browse', request()->query());
    });

    Route::get('/folder-view.php', function () {
        return redirect()->route('files.browse', request()->query());
    });

    Route::get('/programs/view.php', function () {
        return redirect()->route('files.browse', request()->query());
    });
});

// DO NOT REMOVE — serves task/assignment attachment files to the student mobile app
Route::get('/uploads/{folder}/{filename}', function ($folder, $filename) {
    $path = public_path("uploads/{$folder}/{$filename}");
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->file($path);
});

// Reminder routes
Route::middleware(['auth', 'legacy.dashboard'])->prefix('faculty')->group(function () {
    Route::get('/reminders', [ReminderController::class, 'index']);
    Route::post('/reminders', [ReminderController::class, 'store']);
    Route::put('/reminders/{id}', [ReminderController::class, 'update']);
    Route::delete('/reminders/{id}', [ReminderController::class, 'destroy']);
    Route::patch('/reminders/{id}/toggle', [ReminderController::class, 'toggleComplete']);
});

require __DIR__.'/auth.php';