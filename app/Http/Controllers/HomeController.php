<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('home', [
            'equipment' => $request->user() === null
                ? collect()
                : Equipment::availableForBooking()
                    ->with('provider')
                    ->latest()
                    ->limit(8)
                    ->get(),
        ]);
    }
}
