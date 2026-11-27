<?php

namespace App\Enums;

enum ReplacementStatus: string
{
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case STOCK_ISSUED = 'stock_issued';
    case INSTALLED = 'installed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_APPROVAL => 'Menunggu Persetujuan SPV',
            self::APPROVED => 'Disetujui SPV (Approved)',
            self::REJECTED => 'Ditolak (Rejected)',
            self::STOCK_ISSUED => 'Stok Dikeluarkan (Issued)',
            self::INSTALLED => 'Selesai Terpasang (Installed)',
            self::CANCELLED => 'Dibatalkan (Cancelled)',
        };
    }
}
