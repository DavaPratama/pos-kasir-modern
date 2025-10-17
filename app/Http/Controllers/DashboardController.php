<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // ... (kode untuk summary dan produk stok menipis tetap sama)
        $totalTransaksiHariIni = Transaction::whereDate('created_at', Carbon::today())->count();
        $totalPendapatanHariIni = Transaction::whereDate('created_at', Carbon::today())->sum('total_belanja');
        $itemTerjualHariIni = Transaction::whereDate('created_at', Carbon::today())
                                ->with('items')
                                ->get()
                                ->pluck('items')
                                ->flatten()
                                ->sum('kuantitas');

        $produkStokMenipis = Product::whereRaw('jumlah_stok <= stok_minimum')->get();

        $salesData = Transaction::selectRaw('DATE(created_at) as date, SUM(total_belanja) as total')
                                ->where('created_at', '>=', Carbon::now()->subDays(7))
                                ->groupBy('date')
                                ->orderBy('date', 'asc')
                                ->get();

        return Inertia::render('Dashboard', [
            'summary' => [
                'totalTransaksi' => $totalTransaksiHariIni,
                'totalPendapatan' => $totalPendapatanHariIni,
                'itemTerjual' => $itemTerjualHariIni,
            ],
            'produkStokMenipis' => $produkStokMenipis,
            
            // ✅ PERBAIKAN DI SINI: Bungkus data ke dalam format 'datasets'
            'salesChartData' => [
                'labels' => $salesData->pluck('date')->map(fn($date) => Carbon::parse($date)->format('d M')),
                'datasets' => [ // <--- Tambahkan array 'datasets' ini
                    [
                        'label'           => 'Pendapatan',
                        'backgroundColor' => '#4A90E2', // Warna batang grafik
                        'borderColor'     => '#4A90E2',
                        'data'            => $salesData->pluck('total'), // <--- Pindahkan data ke sini
                    ]
                ]
            ]
        ]);
    }
}