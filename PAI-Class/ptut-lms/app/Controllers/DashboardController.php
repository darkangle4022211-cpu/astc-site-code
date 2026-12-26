<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\StatsService;

class DashboardController
{
    public function overview(Request $request): void
    {
        $stats = new StatsService();
        $data = match (Auth::role()) {
            'student' => $stats->studentDashboard(Auth::id()),
            'teacher' => $stats->teacherDashboard(Auth::id()),
            'admin' => $stats->adminDashboard(),
            default => [],
        };
        Response::success($data);
    }

    public function teacherAttendanceOverview(Request $request): void
    {
        $stats = new StatsService();
        Response::success($stats->teacherAttendanceOverview(Auth::id()));
    }
}
