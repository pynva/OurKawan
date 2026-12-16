<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyReportController extends Controller
{
    public function index(Request $request): View
    {
        $reports = $request->user()
            ->reports()
            ->with('category')
            ->latest()
            ->paginate(10);

        return view('reports.mine', compact('reports'));
    }
}
