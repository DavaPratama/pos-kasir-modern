<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    /**
     * Menampilkan halaman daftar produk dengan pencarian dan paginasi.
     */
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where('nama_barang', 'like', "%{$search}%")
                      ->orWhere('kode_barang', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString(); // Agar parameter search tetap ada di URL paginasi

        return Inertia::render('StokBarang/Index', [
            'products' => $products,
            'filters' => $request->only(['search']),
            'flash' => [ // Mengirim pesan flash ke frontend
                'message' => session('message'),
            ],
        ]);
    }

    /**
     * Menyimpan produk baru ke dalam database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'nullable|string|max:255|unique:products,kode_barang',
            'harga_jual' => 'required|integer|min:0',
            'jumlah_stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        Product::create($validated);

        return redirect()->route('stok.index')->with('message', 'Produk berhasil ditambahkan.');
    }

    /**
     * Memperbarui data produk yang ada.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products')->ignore($product->id), // Abaikan produk ini saat cek unique
            ],
            'harga_jual' => 'required|integer|min:0',
            'jumlah_stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        $product->update($validated);

        return redirect()->route('stok.index')->with('message', 'Produk berhasil diperbarui.');
    }

    /**
     * Menghapus produk dari database.
     */
    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('stok.index')->with('message', 'Produk berhasil dihapus.');
    }
}