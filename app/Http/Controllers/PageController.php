<?php

namespace App\Http\Controllers;

use App\Data\AksaraData;
use Illuminate\View\View;

class PageController extends Controller
{
    public function beranda(): View
    {
        $characters = AksaraData::characters();

        return view('pages.beranda', [
            'previewCharacters' => array_slice($characters, 0, 6),
            'totalCharacters' => count($characters),
            'totalDatasetImages' => AksaraData::totalDatasetImages(),
        ]);
    }

    public function scan(): View
    {
        return view('pages.scan', [
            'characters' => AksaraData::characters(),
            'cvConfig' => [
                'predictUrl' => route('scan.predict'),
                'statusUrl' => route('scan.status'),
                'flaskApiUrl' => config('aksarascan.flask_api_url'),
                'timeoutMs' => config('aksarascan.api_timeout_ms'),
            ],
        ]);
    }

    public function belajar(): View
    {
        return view('pages.belajar', [
            'characters' => AksaraData::characters(),
            'groups' => AksaraData::groups(),
            'totalDatasetImages' => AksaraData::totalDatasetImages(),
        ]);
    }

    public function kuis(): View
    {
        return view('pages.kuis', [
            'characters' => AksaraData::characters(),
        ]);
    }

    public function tentang(): View
    {
        return view('pages.tentang', [
            'totalCharacters' => count(AksaraData::characters()),
            'totalDatasetImages' => AksaraData::totalDatasetImages(),
        ]);
    }

    public function riwayat(): View
    {
        return view('pages.riwayat');
    }
}
