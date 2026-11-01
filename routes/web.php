<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Models\Program;
use Illuminate\Http\Request;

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

Route::middleware('auth')->group(function () {
    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/library/{paper}', [LibraryController::class, 'toggle'])->whereNumber('paper')->name('library.toggle');
    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts', [AlertController::class, 'store'])->name('alerts.store');
    Route::delete('/alerts/{alert}', [AlertController::class, 'destroy'])->name('alerts.destroy');
});

Route::redirect('/faculty/login', '/login'); // faculty sign in on the main sign-in page

Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'form')->defaults('role', 'student')->name('login');
    Route::get('/admin/login', 'form')->defaults('role', 'admin')->name('admin.login');
    Route::post('/login', 'attempt')->defaults('role', 'student')->middleware('throttle:6,1');
    Route::post('/admin/login', 'attempt')->defaults('role', 'admin')->middleware('throttle:6,1');
    Route::get('/register', 'registerForm')->name('register');
    Route::post('/register', 'register')->middleware('throttle:10,1');
    Route::post('/logout', 'logout')->name('logout');
});

Route::prefix('admin')->name('admin.')->middleware(EnsureAdmin::class)->controller(AdminController::class)->group(function () {
    Route::redirect('/', '/admin/papers');
    Route::get('papers', 'papers')->name('papers.index');
    Route::get('papers/new', 'form')->name('papers.create');
    Route::get('papers/{paper}/edit', 'form')->name('papers.edit');
    Route::post('papers', 'save')->name('papers.store');
    Route::post('papers/abstract', 'abstractFromPdf')->name('papers.abstract');
    Route::put('papers/{paper}', 'save')->name('papers.update');
    Route::delete('papers/{paper}', 'destroy')->name('papers.destroy');
    Route::get('programs', 'programs')->name('programs.index');
    Route::post('programs', 'addProgram')->name('programs.store');
    Route::delete('programs/{program}', 'deleteProgram')->name('programs.destroy');
});
Route::get('/setup-test', function () {
    // 1. Create a Program manually via code
    $program = Program::create([
        'name' => 'Bachelor of Science in Information Technology',
        'slug' => 'bs-computer-science'
    ]);

    // 2. Create a User manually via code
    User::create([
        'name' => 'Test Student',
        'email' => 'student@example.com',
        'password' => bcrypt('password'), // Always hash passwords!
        'role' => 'student',
        // 'program_id' => $program->id, // if you have this column
    ]);

    return "Test data created successfully!";
});