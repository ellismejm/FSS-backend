<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CropTemplateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatabaseBackupController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\FieldActivityHistoryController;
use App\Http\Controllers\Admin\FieldResearchReportController;
use App\Http\Controllers\Admin\FieldSetupController;
use App\Http\Controllers\Admin\UserAccountabilityController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPerformanceReportController;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route(User::doesntExist() ? 'setup.first-admin' : 'landing');
});

Route::get('/setup', function () {
    abort_if(User::exists(), 404);

    return view('auth.setup');
})->name('setup.first-admin');

Route::middleware('guest')->group(function () {
    Route::get('/home', fn () => view('auth.landing'))->name('landing');
    Route::post('/setup', function (Request $request, AuditLogger $auditLogger) {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'lowercase', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)->max(72)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user = DB::transaction(function () use ($data, $auditLogger): User {
            abort_if(User::query()->lockForUpdate()->exists(), 404);

            $user = User::create([
                ...$data,
                'role' => User::ROLE_SUPER_ADMIN,
            ]);
            $auditLogger->record(
                'user.bootstrap_created',
                'user',
                (string) $user->id,
                'Created the initial Super Admin account.',
                $user,
                ['name' => $user->name, 'email' => $user->email, 'role' => $user->role],
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('status', 'Super Admin account created.');
    })->middleware('throttle:3,1')->name('setup.first-admin.store');

    Route::get('/login', function () {
        if (User::doesntExist()) {
            return redirect()->route('setup.first-admin');
        }

        return view('auth.login');
    })->name('login');
    Route::post('/login', function (Request $request, AuditLogger $auditLogger) {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()
            ->where('email', mb_strtolower($credentials['email']))
            ->whereIn('role', User::ROLES)
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            $auditLogger->record(
                'auth.login.failed',
                'authentication',
                null,
                'Failed web sign-in attempt.',
                metadata: ['channel' => 'web', 'attempted_email' => mb_strtolower($credentials['email'])],
            );

            return back()->withErrors(['email' => 'These credentials do not match an eligible account.'])->onlyInput('email');
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_channel' => 'web'])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $auditLogger->record(
            'auth.login.succeeded',
            'user',
            (string) $user->id,
            'Signed in to the web application.',
            $user,
            ['channel' => 'web', 'role' => $user->role],
        );

        return redirect()->intended(route('admin.dashboard'));
    })->middleware('throttle:6,1');
});

Route::post('/logout', function (Request $request, AuditLogger $auditLogger) {
    $auditLogger->record(
        'auth.logout',
        'user',
        (string) $request->user()->id,
        'Signed out of the web application.',
        $request->user(),
        ['channel' => 'web'],
    );
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('fields/summary', [FieldSetupController::class, 'summary'])->name('fields.summary');
    Route::get('fields/research-report', [FieldResearchReportController::class, 'index'])->name('fields.research-report');
    Route::get('fields/activity-history', [FieldActivityHistoryController::class, 'index'])->name('fields.activity-history');
    Route::get('fields/activity-history/export', [FieldActivityHistoryController::class, 'export'])->name('fields.activity-history.export');
    Route::post('fields/{field}/activities/{das}', [FieldSetupController::class, 'updateActivity'])->whereNumber('das')->name('fields.activities.update');
    Route::resource('fields', FieldSetupController::class);

    Route::post('schedules/{id}/revisions/{version}/restore', [CropTemplateController::class, 'restoreRevision'])->name('schedules.revisions.restore');
    Route::resource('schedules', CropTemplateController::class)->except('show');

    Route::middleware('admin')->group(function (): void {
        Route::post('divisions/{division}/status', [DivisionController::class, 'toggleStatus'])->name('divisions.status');
        Route::resource('divisions', DivisionController::class)->except(['show', 'create', 'edit']);
        Route::post('users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
        Route::post('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
        Route::post('users/{user}/reassign', [UserController::class, 'reassignFields'])->name('users.reassign');
        Route::get('users/performance/export', [UserPerformanceReportController::class, 'export'])->name('users.performance.export');
        Route::get('users/performance', [UserPerformanceReportController::class, 'index'])->name('users.performance');
        Route::get('users/accountability', [UserAccountabilityController::class, 'index'])->name('users.accountability');
        Route::resource('users', UserController::class)->except('show');
        Route::get('audit/export', [AuditLogController::class, 'export'])->name('audit.export');
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('database', [DatabaseBackupController::class, 'index'])->name('database.index');
        Route::post('database/backups', [DatabaseBackupController::class, 'store'])->name('database.backups.store');
        Route::post('database/backups/full', [DatabaseBackupController::class, 'storeFull'])->name('database.backups.full.store');
        Route::post('database/backups/{backup}/verify', [DatabaseBackupController::class, 'verify'])->name('database.backups.verify');
        Route::get('database/backups/{backup}/download', [DatabaseBackupController::class, 'download'])->name('database.backups.download');
        Route::post('database/backups/{backup}/restore', [DatabaseBackupController::class, 'restoreScheduler'])->name('database.backups.restore');
        Route::post('database/backups/{backup}/restore-full', [DatabaseBackupController::class, 'restoreFull'])->name('database.backups.restore-full');
    });
});
