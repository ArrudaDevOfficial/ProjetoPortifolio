<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProductivityController;
use App\Http\Controllers\ContentTypeController;
use App\Http\Controllers\TaskColumnController;
use App\Http\Controllers\TaskBoardController;
use App\Http\Controllers\TaskMoveController;
use App\Http\Controllers\TaskChecklistController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rotas exclusivas do admin

Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('clients', ClientController::class);
    Route::resource('employees', EmployeeController::class);
    Route::get('productivity', [ProductivityController::class, 'index'])->name('productivity');
    Route::resource('content-types', ContentTypeController::class)->except(['create', 'edit', 'show']);
});

    // Rotas para todos os funcionários autenticados
    Route::middleware(['role:admin,manager,designer,copywriter,editor'])->group(function () {
        Route::resource('projects', ProjectController::class);
        Route::patch('projects/{project}/approve', [ProjectController::class, 'toggleApproval'])->name('projects.approve');
        Route::resource('tasks', TaskController::class)->except(['index']);
        Route::patch('tasks/{task}/publish', [TaskController::class, 'publish'])->name('tasks.publish');
        Route::patch('tasks/{task}/approve', [TaskController::class, 'toggleApproval'])->name('tasks.approve');

        Route::prefix('tasks')->name('tasks.')->group(function () {
            Route::get('/', [TaskBoardController::class, 'index'])->name('index');
            Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');
            Route::get('/boards/{board}', [BoardController::class, 'show'])->name('boards.show');
            Route::post('/quick', [TaskBoardController::class, 'quickStore'])->name('quick-store');
            Route::patch('/{task}/details', [TaskBoardController::class, 'updateDetails'])->name('details');
            Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');
            Route::get('/{task}/checklist', [TaskChecklistController::class, 'index'])->name('checklist.index');
            Route::post('/{task}/checklist', [TaskChecklistController::class, 'store'])->name('checklist.store');
            Route::patch('/checklist/{item}', [TaskChecklistController::class, 'update'])->name('checklist.update');
            Route::delete('/checklist/{item}', [TaskChecklistController::class, 'destroy'])->name('checklist.destroy');

            Route::middleware(['role:admin,manager'])->group(function () {
                Route::post('/columns', [TaskColumnController::class, 'store'])->name('columns.store');
                Route::patch('/columns/{column}', [TaskColumnController::class, 'update'])->name('columns.update');
                Route::delete('/columns/{column}', [TaskColumnController::class, 'destroy'])->name('columns.destroy');

                Route::post('/boards', [BoardController::class, 'store'])->name('boards.store');
                Route::patch('/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
                Route::delete('/boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');
            });
        });

        Route::post('comments', [CommentController::class, 'store'])->name('comments.store');
        Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
        Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::post('agenda', [AgendaController::class, 'store'])->name('agenda.store');
        Route::delete('agenda/{event}', [AgendaController::class, 'destroy'])->name('agenda.destroy');
        Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    });

});

require __DIR__.'/auth.php';