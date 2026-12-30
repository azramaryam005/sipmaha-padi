<?php

namespace App\Http\Controllers;

use App\Models\LaporanSerangan;
use App\Models\MusimTanam;
use App\Models\JenisHama;
use App\Models\Kecamatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class RekapController extends Controller
{
    /**
     * Query laporan dengan filter yang digunakan bersama.
     */
    private function getFilteredQuery(Request $request)
    {
        $query = LaporanSerangan::with([
            'desa.kecamatan',
            'jenisHama',
            'musimTanam',
            'user'
        ]);

        if ($request->filled('musim_tanam_id')) {
            $query->where('musim_tanam_id', $request->musim_tanam_id);
        }

        if ($request->filled('jenis_hama_id')) {
            $query->where('jenis_hama_id', $request->jenis_hama_id);
        }

        if ($request->filled('kecamatan_id')) {
            $query->whereHas('desa', function ($q) use ($request) {
                $q->where('kecamatan_id', $request->kecamatan_id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tingkat_keparahan')) {
            $query->where('tingkat_keparahan', $request->tingkat_keparahan);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_laporan', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_laporan', '<=', $request->sampai);
        }

        return $query;
    }

    /**
     * Menampilkan halaman rekap.
     */
    public function index(Request $request)
    {
        $query = $this->getFilteredQuery($request);

        $laporan = (clone $query)
            ->orderBy('tanggal_laporan', 'desc')
            ->get();

        // Ringkasan utama
        $totalLaporan = $laporan->count();

        $totalLuas = $laporan->sum('luas_serangan');

        // Ringkasan berdasarkan jenis hama
        $perHama = $laporan->groupBy(function ($item) {
            return $item->jenisHama->nama ?? 'Tidak diketahui';
        })->map(function ($items) {
            return [
                'total' => $items->count(),
                'luas' => $items->sum('luas_serangan'),
            ];
        });

        // Ringkasan berdasarkan status
        $perStatus = $laporan->groupBy('status')
            ->map(function ($items) {
                return $items->count();
            });

        // Ringkasan berdasarkan tingkat keparahan
        $perKeparahan = $laporan->groupBy('tingkat_keparahan')
            ->map(function ($items) {
                return $items->count();
            });

        // Total serangan berat dan puso
        $totalBeratPuso = $laporan->filter(function ($item) {
            return in_array(
                strtolower($item->tingkat_keparahan ?? ''),
                ['berat', 'puso']
            );
        })->count();

        // Data untuk pilihan filter
        $musimList = MusimTanam::orderByDesc('tanggal_mulai')->get();
        $hamaList = JenisHama::orderBy('nama')->get();
        $kecamatanList = Kecamatan::orderBy('nama')->get();

        return view('rekap.index', compact(
            'laporan',
            'totalLaporan',
            'totalLuas',
            'perHama',
            'perStatus',
            'perKeparahan',
            'totalBeratPuso',
            'musimList',
            'hamaList',
            'kecamatanList'
        ));
    }

    /**
     * Export laporan ke PDF.
     */
    public function exportPdf(Request $request)
    {
        $laporan = $this->getFilteredQuery($request)
            ->orderBy('tanggal_laporan', 'desc')
            ->get();

        $totalLaporan = $laporan->count();
        $totalLuas = $laporan->sum('luas_serangan');
        $tanggalCetak = now()->format('d-m-Y H:i');

        $pdf = Pdf::loadView('rekap.pdf', compact(
            'laporan',
            'totalLaporan',
            'totalLuas',
            'tanggalCetak'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('rekap-laporan-serangan-hama.pdf');
    }

    /**
     * Export laporan ke CSV yang dapat dibuka di Excel.
     */
    public function exportExcel(Request $request)
    {
        $laporan = $this->getFilteredQuery($request)
            ->orderBy('tanggal_laporan', 'desc')
            ->get();

        $filename = 'rekap-laporan-serangan-hama-' . now()->format('YmdHis') . '.csv';

        return response()->streamDownload(function () use ($laporan) {
            $file = fopen('php://output', 'w');

            // BOM agar karakter terbaca dengan benar di Excel
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'No',
                'Tanggal Laporan',
                'Pelapor',
                'Kecamatan',
                'Desa',
                'Jenis Hama',
                'Luas Serangan (Ha)',
                'Tingkat Keparahan',
                'Fase Tanam',
                'Status',
                'Musim Tanam'
            ], ';');

            foreach ($laporan as $index => $item) {
                fputcsv($file, [
                    $index + 1,
                    $item->tanggal_laporan
                        ? $item->tanggal_laporan->format('d-m-Y')
                        : '-',
                    $item->user->name ?? '-',
                    $item->desa->kecamatan->nama ?? '-',
                    $item->desa->nama ?? '-',
                    $item->jenisHama->nama ?? '-',
                    $item->luas_serangan ?? 0,
                    $item->tingkat_keparahan ?? '-',
                    $item->fase_tanam ?? '-',
                    $item->status_label ?? $item->status ?? '-',
                    $item->musimTanam->nama ?? '-',
                ], ';');
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
