<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    // Label status untuk ditampilkan di layar
    public const STATUS = [
        'menunggu'     => 'Menunggu konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'diproses'     => 'Diproses',
        'siap_diambil' => 'Siap diambil',
        'diantar'      => 'Diantar',
        'selesai'      => 'Selesai',
        'dibatalkan'   => 'Dibatalkan',
    ];

    public const BATAS_ANTAR_GRATIS_KM = 3;

    // Warna label status (class Tailwind) untuk tampilan
    public const WARNA_STATUS = [
        'menunggu'     => 'bg-amber-100 text-amber-800',
        'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses'     => 'bg-indigo-100 text-indigo-800',
        'siap_diambil' => 'bg-teal-100 text-teal-800',
        'diantar'      => 'bg-violet-100 text-violet-800',
        'selesai'      => 'bg-green-100 text-green-800',
        'dibatalkan'   => 'bg-red-100 text-red-800',
    ];

    public const CARA_AMBIL = [
        'pickup'        => 'Ambil sendiri',
        'kurir_kedai'   => 'Diantar kurir',
        'kurir_sendiri' => 'Ojol pelanggan',
    ];

    // Status berikutnya yang boleh dipilih staf dari status sekarang
    public const ALUR = [
        'menunggu'     => ['dikonfirmasi', 'dibatalkan'],
        'dikonfirmasi' => ['diproses', 'dibatalkan'],
        'diproses'     => ['siap_diambil', 'diantar'],
        'siap_diambil' => ['selesai'],
        'diantar'      => ['selesai'],
        'selesai'      => [],
        'dibatalkan'   => [],
    ];

    protected $fillable = [
        'code', 'user_id', 'type', 'delivery_date', 'pickup_method', 'address',
        'latitude', 'longitude', 'distance_km', 'shipping_fee', 'total',
        'payment_method_id', 'payment_proof', 'payment_status', 'status', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'distance_km' => 'float',
            'shipping_fee' => 'integer',
            'total' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Pesanan yang tidak dibatalkan
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', '!=', 'dibatalkan');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    // Pilihan status berikutnya, disesuaikan dengan cara ambil
    public function statusBerikutnya(): array
    {
        return array_values(array_filter(self::ALUR[$this->status] ?? [], function ($status) {
            if ($status === 'diantar') {
                return $this->pickup_method === 'kurir_kedai';
            }
            if ($status === 'siap_diambil') {
                return $this->pickup_method !== 'kurir_kedai';
            }

            return true;
        }));
    }

    // Antar > 3 km yang ongkirnya belum diisi staf
    public function ongkirBelumDicek(): bool
    {
        return $this->pickup_method === 'kurir_kedai' && $this->shipping_fee === null;
    }

    public function sudahBerakhir(): bool
    {
        return in_array($this->status, ['selesai', 'dibatalkan']);
    }
}
