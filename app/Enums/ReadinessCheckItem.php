<?php

namespace App\Enums;

enum ReadinessCheckItem: string
{
    case ROOM_TEMPERATURE = 'room_temperature';
    case RADIO_DEVICES = 'radio_devices';
    case MONITORS = 'monitors';
    case CAMERA_VIEWS = 'camera_views';

    public function label(): string
    {
        return match ($this) {
            self::ROOM_TEMPERATURE => 'Suhu Monitoring Ruangan',
            self::RADIO_DEVICES => 'Perangkat Radio Komunikasi',
            self::MONITORS => 'Monitor / Video Wall',
            self::CAMERA_VIEWS => 'View Camera CCTV',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ROOM_TEMPERATURE => 'Pemeriksaan suhu AC & pendingin ruang kontrol (standar 18°C - 22°C)',
            self::RADIO_DEVICES => 'Pemeriksaan fungsi transmit, receive, dan audio radio HT/Base',
            self::MONITORS => 'Pemeriksaan tampilan monitor dinding dan workstation kontrol',
            self::CAMERA_VIEWS => 'Pemeriksaan kejernihan visual, PTZ, dan feed aktif kamera CCTV',
        };
    }

    public function defaultPriority(): WorkOrderPriority
    {
        return match ($this) {
            self::ROOM_TEMPERATURE => WorkOrderPriority::HIGH,
            self::RADIO_DEVICES => WorkOrderPriority::MEDIUM,
            self::MONITORS => WorkOrderPriority::HIGH,
            self::CAMERA_VIEWS => WorkOrderPriority::HIGH,
        };
    }
}
