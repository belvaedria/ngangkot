<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicController extends Controller
{
    private const APKS = [
        'penumpang' => ['file' => 'ngangkot.apk', 'label' => 'Download Aplikasi Mobile'],
        'pengemudi' => ['file' => 'ngangkot-pengemudi.apk', 'label' => 'Download Aplikasi Mobile untuk Pengemudi'],
    ];

    public function index()
    {
        $downloads = [];
        foreach (self::APKS as $app => $info) {
            $path = Storage::disk('local')->path('releases/'.$info['file']);
            $bytes = is_file($path) && is_readable($path) ? filesize($path) : 0;
            $downloads[$app] = [
                'label' => $info['label'],
                'size' => $bytes > 0 ? number_format($bytes / 1_000_000, 1, ',', '.').' MB' : null,
            ];
        }

        return view('welcome', compact('downloads'));
    }

    public function download(string $app): BinaryFileResponse
    {
        abort_unless(isset(self::APKS[$app]), 404);
        $filename = self::APKS[$app]['file'];
        $path = Storage::disk('local')->path('releases/'.$filename);
        abort_unless(is_file($path) && is_readable($path) && filesize($path) > 0, 404);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function trayekIndex()
    {
        return view('passenger.trayek.index');
    }
}
