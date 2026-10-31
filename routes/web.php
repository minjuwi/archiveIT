<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/search', 'search')->name('search');
    Route::get('/browse/all/papers', 'all')->name('browse.all');
    Route::get('/browse/all/authors', 'authors')->name('browse.authors');
    Route::get('/browse/type/{type}', 'type')->whereIn('type', ['thesis', 'capstone'])->name('browse.type');
    Route::get('/browse/year/{year}', 'year')->whereNumber('year')->name('browse.year');
    Route::get('/browse/program/{slug}', 'program')->name('browse.program');
    Route::get('/browse/keyword/{slug}', 'keyword')->name('browse.keyword');
    Route::get('/authors/{slug}', 'author')->name('author');
    Route::get('/papers/{paper}', 'show')->whereNumber('paper')->name('papers.show');
    Route::get('/papers/{paper}/pdf', 'pdf')->whereNumber('paper')->name('papers.pdf');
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
    Route::put('papers/{paper}', 'save')->name('papers.update');
    Route::delete('papers/{paper}', 'destroy')->name('papers.destroy');
    Route::get('programs', 'programs')->name('programs.index');
    Route::post('programs', 'addProgram')->name('programs.store');
    Route::delete('programs/{program}', 'deleteProgram')->name('programs.destroy');
});
