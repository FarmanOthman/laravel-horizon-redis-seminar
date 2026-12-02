<?php

use App\Http\Controllers\HorizonDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HorizonDemoController::class, 'index'])->name('demo.index');
Route::post('/demo/dispatch', [HorizonDemoController::class, 'dispatchJobs'])->name('demo.dispatch');
Route::post('/demo/clear', [HorizonDemoController::class, 'clearQueues'])->name('demo.clear');
Route::post('/demo/seed-metrics', [HorizonDemoController::class, 'seedMetrics'])->name('demo.seed');

