<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class LayananBiayaController extends Controller
{
    /**
     * Tampilkan halaman transparansi Layanan dan Biaya resmi DPD JULEHA Brebes.
     */
    public function index(): View
    {
        $openEvents = Event::where('status', 'open')
            ->orderBy('starts_at', 'asc')
            ->get();

        return view('pages.layanan-dan-biaya', [
            'openEvents' => $openEvents,
        ]);
    }
}
