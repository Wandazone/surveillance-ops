<?php

namespace App\Enums;

enum EquipmentType: string
{
    case CAMERA = 'camera';
    case SWITCH = 'switch';
    case RADIO = 'radio';
    case MONITOR = 'monitor';
    case ADAPTER = 'adapter';
    case SERVER = 'server';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CAMERA => 'Kamera CCTV',
            self::SWITCH => 'Switch Network PoE',
            self::RADIO => 'Radio Komunikasi / HT',
            self::MONITOR => 'Monitor / Video Wall',
            self::ADAPTER => 'Adapter / Power Supply',
            self::SERVER => 'Server / Storage NVR',
            self::OTHER => 'Perangkat Lainnya',
        };
    }
}
