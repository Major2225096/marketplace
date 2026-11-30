<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerEntry;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function index(): View
    {
        return view('admin.ledger.index', [
            'entries' => LedgerEntry::with('order', 'seller')->latest('id')->paginate(50),
        ]);
    }
}
