<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, StatsService $stats): Response
    {
        $days = (int) ($request->validate(['days' => ['nullable', Rule::in([7, 30, 90])]])['days'] ?? 30);

        return Inertia::render('analytics', [
            'days' => $days,
            'summary' => $stats->summary($days),
            'topProducts' => $stats->topProducts($days),
            'paymentMethods' => $stats->paymentMethods($days),
            'carts' => $stats->carts($days),
        ]);
    }
}
