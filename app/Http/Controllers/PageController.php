<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function credits(): View
    {
        $credits = json_decode((string) @file_get_contents(database_path('data/image_credits.json')), true) ?: [];

        return view('pages.credits', ['credits' => $credits]);
    }
}
