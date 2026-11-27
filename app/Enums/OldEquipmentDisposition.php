<?php

namespace App\Enums;

enum OldEquipmentDisposition: string
{
    case AWAITING_INSPECTION = 'awaiting_inspection';
    case REPAIR_APPROVED = 'repair_approved';
    case IN_REPAIR = 'in_repair';
    case RETURNED_TO_STOCK = 'returned_to_stock';
    case DISPOSAL_APPROVED = 'disposal_approved';
    case DISPOSED = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_INSPECTION => 'Menunggu Inspeksi (Awaiting Inspection)',
            self::REPAIR_APPROVED => 'Perbaikan Disetujui (Repair Approved)',
            self::IN_REPAIR => 'Sedang Diperbaiki (In Repair)',
            self::RETURNED_TO_STOCK => 'Kembali ke Stok Layak (Returned to Stock)',
            self::DISPOSAL_APPROVED => 'Afkir/Pemusnahan Disetujui (Disposal Approved)',
            self::DISPOSED => 'Selesai Dimusnahkan / Afkir (Disposed)',
        };
    }
}
