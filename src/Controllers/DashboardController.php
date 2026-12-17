<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\PesananRepository;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('dashboard.view');

        $pesananRepo = new PesananRepository();
        $ringkasan = $pesananRepo->getRingkasanDashboard();
        $pesananTerbaru = array_slice($pesananRepo->all(), 0, 6);

        $this->render('dashboard/index', [
            'title'          => 'Ringkasan Operasional',
            'ringkasan'      => $ringkasan,
            'pesananTerbaru' => $pesananTerbaru,
        ]);
    }
}