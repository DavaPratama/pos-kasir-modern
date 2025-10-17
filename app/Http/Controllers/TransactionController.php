<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function index()
    {
        return Inertia::render('Transaksi/Index');
    }
    
    // Fungsi untuk mencari produk di halaman transaksi
    public function searchProducts(Request $request) {
        $term = $request->input('term');
        $products = Product::where('nama_barang', 'LIKE', "%{$term}%")
                           ->orWhere('kode_barang', 'LIKE', "%{$term}%")
                           ->where('jumlah_stok', '>', 0) // Hanya tampilkan produk yang ada stok
                           ->limit(10)
                           ->get();
        return response()->json($products);
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'cart' => 'required|array|min:1',
            'cart.*.id' => 'required|exists:products,id',
            'cart.*.kuantitas' => 'required|integer|min:1',
            'uang_bayar' => 'required|integer|min:0',
        ]);

        // Gunakan DB Transaction untuk memastikan integritas data
        DB::beginTransaction();
        try {
            $totalBelanja = 0;
            foreach ($validated['cart'] as $item) {
                $product = Product::find($item['id']);
                // Cek stok lagi untuk keamanan
                if ($product->jumlah_stok < $item['kuantitas']) {
                    throw new \Exception('Stok untuk produk ' . $product->nama_barang . ' tidak mencukupi.');
                }
                $totalBelanja += $product->harga_jual * $item['kuantitas'];
            }

            // Validasi uang bayar
            if ($validated['uang_bayar'] < $totalBelanja) {
                throw new \Exception('Uang bayar tidak mencukupi.');
            }

            // 1. Simpan data transaksi utama
            $transaction = Transaction::create([
                'total_belanja' => $totalBelanja,
                'uang_bayar' => $validated['uang_bayar'],
                'uang_kembali' => $validated['uang_bayar'] - $totalBelanja,
            ]);

            // 2. Simpan item transaksi dan kurangi stok
            foreach ($validated['cart'] as $item) {
                $product = Product::find($item['id']);
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'kuantitas' => $item['kuantitas'],
                    'subtotal' => $product->harga_jual * $item['kuantitas'],
                ]);

                // *** SINKRONISASI STOK OTOMATIS ***
                $product->decrement('jumlah_stok', $item['kuantitas']);
            }

            DB::commit(); // Jika semua berhasil, simpan perubahan
            return redirect()->route('transaksi.index')->with('message', 'Transaksi berhasil!');

        } catch (\Exception $e) {
            DB::rollBack(); // Jika ada error, batalkan semua perubahan
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}