<?php

use Illuminate\Support\Facades\Route;
use Src\Dashboard\Infrastructure\Http\Controllers\DashboardController;

// Inicio: público (invitados ven el dashboard público; usuarios ven su resumen de inicio)
Route::middleware('web')->get('/', [DashboardController::class, 'home'])->name('home');

// Dashboard público filtrado por campaña (acepta slug, nombre o UUID)
Route::middleware('web')->get('/campana/{campaign}', [DashboardController::class, 'campaign'])->name('dashboard.campaign');

// Transparencia financiera: pública, se comparte por enlace (solo nombres y total pagado sin mora)
Route::middleware('web')->get('/transparencia/{uuid}', [DashboardController::class, 'transparency'])->name('transparency');

// Dashboard privado: solo con sesión
Route::middleware(['web', 'auth'])->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
