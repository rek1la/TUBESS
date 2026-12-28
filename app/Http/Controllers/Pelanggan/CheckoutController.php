<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\Keranjang;
use App\Services\KeranjangPreOrder;
use App\Support\Jarak;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Keranjang $keranjang): View|RedirectResponse
    {
        return $this->tampil('harian', $keranjang);
    }

    public function createPreOrder(KeranjangPreOrder $keranjang): View|RedirectResponse
    {
        return $this->tampil('preorder', $keranjang);
    }

    public function store(Request $request, Keranjang $keranjang): RedirectResponse
    {
        return $this->simpan('harian', $request, $keranjang);
    }

    public function storePreOrder(Request $request, KeranjangPreOrder $keranjang): RedirectResponse
    {
        return $this->simpan('preorder', $request, $keranjang);
    }

    private function halamanMenu(string $jenis): string
    {
        return $jenis === 'preorder' ? 'pelanggan.preorder.index' : 'pelanggan.pesan.index';
    }

    private function tampil(string $jenis, Keranjang $keranjang): View|RedirectResponse
    {
        $items = $keranjang->items();
        if ($items->isEmpty()) {
            return redirect()->route($this->halamanMenu($jenis))->with('error', 'Keranjang masih kosong.');
        }
        if ($jenis === 'preorder' && $items->sum('qty') < KeranjangPreOrder::MINIMAL_MENU) {
            return redirect()->route('pelanggan.preorder.keranjang')
                ->with('error', 'Pre-order minimal ' . KeranjangPreOrder::MINIMAL_MENU . ' menu.');
        }

        return view('pelanggan.pesan.checkout', [
            'jenis' => $jenis,
            'items' => $items,
            'subtotal' => $items->sum('subtotal'),
            'paymentMethods' => PaymentMethod::where('is_active', true)->orderBy('id')->get(),
            'lokasiKedai' => Pengaturan::lokasiKedai(),
            'batasGratisKm' => Pengaturan::batasAntarGratisKm(),
            'tanggalPalingCepat' => Carbon::today()->addDays(KeranjangPreOrder::PALING_CEPAT_HARI),
            'tanggalPalingLambat' => Carbon::today()->addDays(KeranjangPreOrder::PALING_LAMBAT_HARI),
        ]);
    }

    private function simpan(string $jenis, Request $request, Keranjang $keranjang): RedirectResponse
    {
        if ($jenis === 'harian' && Pengaturan::pesanHarianDitutup()) {
            return redirect()->route('pelanggan.pesan.index')
                ->with('error', 'Pesanan hari ini sudah ditutup (batas jam ' . Pengaturan::jamBatasPesan() . ').');
        }

        $items = $keranjang->items();
        if ($items->isEmpty()) {
            return redirect()->route($this->halamanMenu($jenis))->with('error', 'Keranjang masih kosong.');
        }
        if ($jenis === 'preorder' && $items->sum('qty') < KeranjangPreOrder::MINIMAL_MENU) {
            return redirect()->route('pelanggan.preorder.keranjang')
                ->with('error', 'Pre-order minimal ' . KeranjangPreOrder::MINIMAL_MENU . ' menu.');
        }

        $paling = [
            Carbon::today()->addDays(KeranjangPreOrder::PALING_CEPAT_HARI)->toDateString(),
            Carbon::today()->addDays(KeranjangPreOrder::PALING_LAMBAT_HARI)->toDateString(),
        ];

        $data = $request->validate([
            'delivery_date' => $jenis === 'preorder'
                ? ['required', 'date_format:Y-m-d', 'after_or_equal:' . $paling[0], 'before_or_equal:' . $paling[1]]
                : ['prohibited'],
            'pickup_method' => ['required', Rule::in(['pickup', 'kurir_kedai', 'kurir_sendiri'])],
            'address' => ['required_if:pickup_method,kurir_kedai', 'nullable', 'string', 'max:500'],
            'latitude' => ['required_if:pickup_method,kurir_kedai', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:pickup_method,kurir_kedai', 'nullable', 'numeric', 'between:-180,180'],
            'payment_method_id' => ['required', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'delivery_date.required' => 'Pilih tanggal kirim pre-order.',
            'delivery_date.date_format' => 'Format tanggal kirim tidak valid.',
            'delivery_date.after_or_equal' => 'Pre-order minimal ' . KeranjangPreOrder::PALING_CEPAT_HARI . ' hari sebelum tanggal kirim.',
            'delivery_date.before_or_equal' => 'Pre-order paling lambat untuk ' . KeranjangPreOrder::PALING_LAMBAT_HARI . ' hari ke depan.',
            'pickup_method.required' => 'Pilih cara ambil pesanan.',
            'address.required_if' => 'Alamat pengantaran wajib diisi.',
            'latitude.required_if' => 'Tentukan titik lokasi pengantaran dulu.',
            'longitude.required_if' => 'Tentukan titik lokasi pengantaran dulu.',
            'latitude.numeric' => 'Titik lokasi tidak valid.',
            'longitude.numeric' => 'Titik lokasi tidak valid.',
            'payment_method_id.required' => 'Pilih metode pembayaran.',
            'payment_method_id.exists' => 'Metode pembayaran tidak tersedia.',
            'payment_proof.image' => 'Bukti bayar harus berupa gambar.',
            'payment_proof.mimes' => 'Bukti bayar harus berformat JPG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        // Hitung jarak & ongkir
        $diantar = $data['pickup_method'] === 'kurir_kedai';
        $jarak = $diantar ? Jarak::dariKedai((float) $data['latitude'], (float) $data['longitude']) : null;
        $ongkir = 0;
        if ($diantar && $jarak > Pengaturan::batasAntarGratisKm()) {
            $ongkir = null; // akan diisi staf setelah cek tarif ojol
        }

        // Transfer / QRIS wajib upload bukti, kecuali ongkir masih dicek (total belum final)
        $metode = PaymentMethod::find($data['payment_method_id']);
        $butuhBukti = $metode->type !== 'cash' && $ongkir !== null;
        if ($butuhBukti && ! $request->hasFile('payment_proof')) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Upload bukti ' . ($metode->type === 'qris' ? 'pembayaran QRIS' : 'transfer') . ' dulu.',
            ]);
        }

        $subtotal = $items->sum('subtotal');

        $tanggalKirim = $jenis === 'preorder' ? Carbon::parse($data['delivery_date']) : Carbon::today();

        $order = DB::transaction(function () use ($request, $data, $items, $diantar, $jarak, $ongkir, $subtotal, $jenis, $tanggalKirim) {
            $order = Order::create([
                'code' => $this->kodeBaru($jenis),
                'user_id' => $request->user()->id,
                'type' => $jenis,
                'delivery_date' => $tanggalKirim,
                'pickup_method' => $data['pickup_method'],
                'address' => $diantar ? $data['address'] : null,
                'latitude' => $diantar ? $data['latitude'] : null,
                'longitude' => $diantar ? $data['longitude'] : null,
                'distance_km' => $jarak,
                'shipping_fee' => $ongkir,
                'total' => $subtotal + ($ongkir ?? 0),
                'payment_method_id' => $data['payment_method_id'],
                'payment_proof' => $request->hasFile('payment_proof')
                    ? $request->file('payment_proof')->store('bukti-bayar', 'public')
                    : null,
                'payment_status' => 'belum_bayar',
                'status' => 'menunggu',
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'menu_id' => $item->menu->id,
                    'qty' => $item->qty,
                    'price' => $item->menu->price, // harga disalin saat pesan
                    'subtotal' => $item->subtotal,
                    'spice_request' => $item->spice_request,
                    'sambal_separate' => $item->sambal_separate,
                    'note' => $item->note,
                ]);
            }

            return $order;
        });

        $keranjang->kosongkan();

        return redirect()->route('pelanggan.pesanan.show', $order)
            ->with('status', ($jenis === 'preorder' ? 'Pre-order ' : 'Pesanan ') . $order->code . ' berhasil dibuat'
                . ($jenis === 'preorder' ? ' untuk ' . $tanggalKirim->translatedFormat('l, d F Y') : '')
                . '. Tunggu konfirmasi dari kedai ya.');
    }

    // Kode unik, contoh: ORD-20261228-K7QX (harian) atau PO-20261228-K7QX (pre-order)
    private function kodeBaru(string $jenis): string
    {
        do {
            $kode = ($jenis === 'preorder' ? 'PO-' : 'ORD-') . Carbon::today()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (Order::where('code', $kode)->exists());

        return $kode;
    }
}
