<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $fillable = ['type', 'name', 'account_number', 'qris_image', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public const JENIS = ['cash' => 'Cash', 'transfer' => 'Transfer bank', 'qris' => 'QRIS'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function qrisUrl(): ?string
    {
        return $this->qris_image ? asset('storage/' . $this->qris_image) : null;
    }
}
