<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BusinessDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $counts = BusinessOrder::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $recent = BusinessOrder::latest('submitted_at')
            ->whereNotIn('status', ['draft', 'cancelled', 'completed'])
            ->limit(10)
            ->get();

        return view('admin.business.dashboard', compact('counts', 'recent'));
    }
}
