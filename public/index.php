<?php

declare(strict_types=1);

session_start();

// Autoloader PSR-4 sederhana untuk namespace App\ -> src/
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LayananController;
use App\Controllers\PelangganController;
use App\Controllers\PesananController;
use App\Controllers\TrackingController;
use App\Core\Router;

$router = new Router();

// Publik (Pelacakan pesanan oleh pelanggan)
$router->get('/', [TrackingController::class, 'index']);
$router->get('/lacak', [TrackingController::class, 'index']);

// Autentikasi
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard Operasional
$router->get('/dashboard', [DashboardController::class, 'index']);

// CRUD Pelanggan
$router->get('/pelanggan', [PelangganController::class, 'index']);
$router->get('/pelanggan/tambah', [PelangganController::class, 'create']);
$router->post('/pelanggan', [PelangganController::class, 'store']);
$router->get('/pelanggan/{id}/edit', [PelangganController::class, 'edit']);
$router->post('/pelanggan/{id}/update', [PelangganController::class, 'update']);
$router->post('/pelanggan/{id}/hapus', [PelangganController::class, 'destroy']);

// CRUD Layanan
$router->get('/layanan', [LayananController::class, 'index']);
$router->get('/layanan/tambah', [LayananController::class, 'create']);
$router->post('/layanan', [LayananController::class, 'store']);
$router->get('/layanan/{id}/edit', [LayananController::class, 'edit']);
$router->post('/layanan/{id}/update', [LayananController::class, 'update']);
$router->post('/layanan/{id}/hapus', [LayananController::class, 'destroy']);

// Transaksi & Alur Status Pesanan
$router->get('/pesanan', [PesananController::class, 'index']);
$router->get('/pesanan/tambah', [PesananController::class, 'create']);
$router->get('/pesanan/scan-terbaru', [PesananController::class, 'latestScan']);
$router->post('/pesanan', [PesananController::class, 'store']);
$router->get('/pesanan/{id}', [PesananController::class, 'show']);
$router->post('/pesanan/{id}/status', [PesananController::class, 'updateStatus']);
$router->post('/pesanan/{id}/lunas', [PesananController::class, 'tandaiLunas']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);