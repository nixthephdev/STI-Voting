<?php

use App\Http\Controllers\Admin\ExportController;
use App\Livewire\Actions\Logout;
use App\Livewire\Admin;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Livewire\Student;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', Login::class)->name('login');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'))->name('home');
    Route::get('password/change', ChangePassword::class)->name('password.change');
    Route::post('logout', Logout::class)->name('logout');

    Route::middleware('can:student')->group(function () {
        Route::get('dashboard', Student\Dashboard::class)->name('dashboard');
        Route::get('elections/{election}/vote', Student\Ballot::class)->name('ballot');
    });

    Route::get('elections/{election}/results', Student\Results::class)
        ->middleware('can:viewResults,election')
        ->name('results');

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');

        Route::get('elections', Admin\Elections\Index::class)->name('elections.index');
        Route::get('elections/{election}', Admin\Elections\Show::class)->name('elections.show');

        Route::get('students', Admin\Students\Index::class)->name('students.index');
        Route::get('students/template.csv', [ExportController::class, 'studentTemplate'])->name('students.template');
        Route::get('students/credentials/{token}', [ExportController::class, 'credentials'])->name('students.credentials');

        Route::get('tally/{election?}', Admin\Tally::class)->name('tally');

        Route::get('reports', Admin\Reports::class)->name('reports');
        Route::get('reports/{election}/results.pdf', [ExportController::class, 'resultsPdf'])->name('reports.results-pdf');
        Route::get('reports/{election}/turnout.csv', [ExportController::class, 'turnoutCsv'])->name('reports.turnout-csv');
        Route::get('audit-log', Admin\AuditLogs::class)->name('audit');

        Route::get('settings', Admin\Settings::class)->name('settings');
    });
});
