<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\RoutineCompletionController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\RoutineTimerController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('home');
Route::get('/schedule', ScheduleController::class)->name('schedule.index');

Route::resource('ideas', IdeaController::class)->except(['create', 'edit']);
Route::resource('learnings', LearningController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('tasks', TaskController::class)->except(['create', 'edit']);
Route::resource('milestones', MilestoneController::class)->except(['create', 'edit']);
Route::resource('routines', RoutineController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('rules', RuleController::class)->only(['index', 'store', 'update', 'destroy']);
Route::post('/routines/{routine}/completions', [RoutineCompletionController::class, 'toggle'])->name('routines.completions.toggle');
Route::post('/routines/{routine}/timer/start', [RoutineTimerController::class, 'start'])->name('routines.timer.start');
Route::post('/routines/{routine}/timer/stop', [RoutineTimerController::class, 'stop'])->name('routines.timer.stop');
