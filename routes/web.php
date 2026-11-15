<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitationController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImageSearchController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SavedSearchController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

// Daily job for hosts that sleep (Render free plan): called by .github/workflows/search-alerts.yml with CRON_SECRET.
Route::post('/cron/search-alerts', [CronController::class, 'searchAlerts'])->middleware('throttle:5,1')->name('cron.search-alerts');

// Signed-in users only: every image is sent to the OCR service, so guests could use up its free monthly allowance.
Route::post('/search/image', ImageSearchController::class)->middleware(['auth', 'throttle:10,1'])->name('search.image');

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/search', 'search')->name('search');
    Route::get('/search/advanced', 'advanced')->name('search.advanced');
    Route::get('/browse/all/papers', 'all')->name('browse.all');
    Route::get('/browse/all/authors', 'authors')->name('browse.authors');
    Route::get('/browse/type/{type}', 'type')->whereIn('type', ['thesis', 'capstone'])->name('browse.type');
    Route::get('/browse/year/{year}', 'year')->whereNumber('year')->name('browse.year');
    Route::get('/browse/program/{slug}', 'program')->name('browse.program');
    Route::get('/browse/keyword/{slug}', 'keyword')->name('browse.keyword');
    Route::get('/authors/{slug}', 'author')->name('author');
    Route::get('/papers/{paper}', 'show')->whereNumber('paper')->name('papers.show');
    Route::get('/papers/{paper}/pdf', 'pdf')->whereNumber('paper')->name('papers.pdf');
    Route::get('/papers/{paper}/cited-by', 'citedBy')->whereNumber('paper')->name('papers.cited-by');
    Route::get('/papers/{paper}/related', 'related')->whereNumber('paper')->name('papers.related');
    Route::get('/papers/{paper}/versions', 'versions')->whereNumber('paper')->name('papers.versions');
});

// The Privacy Notice (Data Privacy Act of 2012), linked in the footer of every public page and on Sign up.
Route::view('/privacy', 'privacy')->name('privacy');

// Citation files for reference managers (Zotero, Mendeley, EndNote)
Route::controller(CitationController::class)->group(function () {
    // One paper's BibTeX / RIS download from its Cite box (the search and My library exports were removed).
    Route::get('/papers/{paper}/cite.{format}', 'paper')->whereNumber('paper')->whereIn('format', ['bib', 'ris'])->name('cite.paper');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/account/password', [AccountController::class, 'passwordForm'])->name('account.password');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password.update');

    Route::controller(LibraryController::class)->group(function () {
        Route::get('/library', 'index')->name('library.index');
        Route::get('/library/bibliography', 'bibliography')->name('library.bibliography');
        Route::delete('/library/recent', 'clearRecent')->name('library.recent.clear');
        Route::post('/library/folders', 'addFolder')->name('library.folders.store');
        Route::delete('/library/folders/{folder}', 'deleteFolder')->name('library.folders.destroy');
        Route::post('/library/{paper}', 'toggle')->whereNumber('paper')->name('library.toggle');
        Route::patch('/library/{paper}', 'update')->whereNumber('paper')->name('library.update');
    });
    Route::controller(SavedSearchController::class)->group(function () {
        Route::post('/saved-searches', 'store')->name('saved-searches.store');
        Route::get('/saved-searches/{search}/open', 'open')->name('saved-searches.open');
        Route::delete('/saved-searches/{search}', 'destroy')->name('saved-searches.destroy');
    });
});

Route::redirect('/faculty/login', '/login'); // old address from before the Faculty role was removed

Route::controller(AuthController::class)->group(function () {
    // Guests only: someone already signed in is sent to their start page (see redirectUsersTo in bootstrap/app.php).
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'form')->defaults('role', 'student')->name('login');
        Route::get('/admin/login', 'form')->defaults('role', 'admin')->name('admin.login');
        Route::post('/login', 'attempt')->defaults('role', 'student')->middleware('throttle:6,1');
        Route::post('/admin/login', 'attempt')->defaults('role', 'admin')->middleware('throttle:6,1');
        Route::get('/register', 'registerForm')->name('register');
        Route::post('/register', 'register')->middleware('throttle:10,1');
    });
    Route::post('/logout', 'logout')->name('logout');
});

// Admin panel: admins and librarians look after the collection. Deleting papers, users and the audit log are admins only.
Route::prefix('admin')->name('admin.')->middleware(EnsureStaff::class)->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('audit', [AdminDashboardController::class, 'audit'])->middleware(EnsureAdmin::class)->name('audit');

    Route::controller(AdminController::class)->group(function () {
        Route::get('papers', 'papers')->name('papers.index');
        Route::get('papers/report.csv', 'report')->name('papers.report');
        Route::get('papers/new', 'form')->name('papers.create');
        Route::get('papers/{paper}/edit', 'form')->name('papers.edit');
        Route::post('papers', 'save')->name('papers.store');
        Route::post('papers/abstract', 'abstractFromPdf')->middleware('throttle:20,1')->name('papers.abstract');
        Route::post('papers/abstract-image', 'abstractFromImage')->middleware('throttle:20,1')->name('papers.abstract-image');
        Route::put('papers/{paper}', 'save')->name('papers.update');
        Route::delete('papers/{paper}', 'destroy')->middleware([EnsureAdmin::class, 'throttle:10,1'])->name('papers.destroy'); // asks for the admin's password; slows guessing
        Route::get('programs', 'programs')->name('programs.index');
        Route::post('programs', 'addProgram')->name('programs.store');
        Route::put('programs/{program}', 'renameProgram')->name('programs.update'); // Edit: fix a program's name
        Route::delete('programs/{program}', 'deleteProgram')->middleware('throttle:10,1')->name('programs.destroy'); // asks for your password; slows guessing
    });

    // No Keywords or Authors pages: ArchiveIT picks keywords from each paper's title and abstract,
    // and a wrong author name is fixed by editing the paper.

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->middleware('throttle:10,1')->name('users.store'); // Add staff; slows password guessing
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
        Route::post('users/{user}/delete', [UserController::class, 'destroy'])->middleware('throttle:10,1')->name('users.destroy'); // students only
        Route::get('settings', [SystemController::class, 'settings'])->name('settings');
        Route::put('settings', [SystemController::class, 'saveSettings'])->name('settings.save');
        Route::get('backup', [SystemController::class, 'backup'])->name('backup');
        Route::post('backup', [SystemController::class, 'downloadBackup'])->middleware('throttle:5,1')->name('backup.download');
    });
});
