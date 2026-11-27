<?php

namespace App\Enums;

/**
 * Operational readiness checks captured inside the HandOver Shift form.
 * This replaces the standalone readiness form as the operator-facing entry point.
 */
enum OperationalReadinessItem: string
{
    case WORKSTATION = 'workstation';
    case VMS_APPLICATION = 'vms_application';
    case LIVE_VIEW = 'live_view';
    case COMMUNICATION = 'communication';

    public function label(): string
    {
        return match ($this) {
            self::WORKSTATION => 'Kesiapan Workstation Operator',
            self::VMS_APPLICATION => 'Kesiapan Aplikasi VMS',
            self::LIVE_VIEW => 'Kondisi Live View & Tampilan Kamera',
            self::COMMUNICATION => 'Kesiapan Komunikasi Operasional',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::WORKSTATION => 'Workstation, monitor, keyboard, dan kursi operator siap digunakan.',
            self::VMS_APPLICATION => 'VMS/NVR terbuka, login aktif, dan recording berjalan.',
            self::LIVE_VIEW => 'Feed live view tampil jelas tanpa black screen atau freeze.',
            self::COMMUNICATION => 'Radio HT, telepon, dan kanal komunikasi shift siap.',
        };
    }

    /**
     * Derived operational items are read directly from live modules and are
     * therefore never re-entered by the operator.
     *
     * @return array<string, string>
     */
    public static function derivedItems(): array
    {
        return [
            'outstanding_incident' => 'Outstanding Incident (otomatis dari Incident Log)',
            'pending_follow_up' => 'Pending Follow-up (otomatis dari WO/Ticket aktif)',
            'equipment_condition' => 'Kondisi Perangkat yang Perlu Dipantau',
        ];
    }
}
