<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case RECEIPT = 'RECEIPT';
    case ISSUE = 'ISSUE';
    case RETURN = 'RETURN';
    case DAMAGED_RECEIPT = 'DAMAGED_RECEIPT';
    case TRANSFER = 'TRANSFER';
    case ADJUSTMENT = 'ADJUSTMENT';

    public function label(): string
    {
        return match ($this) {
            self::RECEIPT => 'Penerimaan Stok (Receipt)',
            self::ISSUE => 'Pengeluaran Spare Part (Issue)',
            self::RETURN => 'Pengembalian Stok (Return)',
            self::DAMAGED_RECEIPT => 'Penerimaan Barang Rusak (Damaged Receipt)',
            self::TRANSFER => 'Transfer Antar Gudang (Transfer)',
            self::ADJUSTMENT => 'Penyesuaian Stok (Adjustment)',
        };
    }
}
