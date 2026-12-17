<?php

namespace App\Enums;

enum IncidentType: string
{
    // 1. Keamanan (Lapor Security / Danru)
    case UNAUTHORIZED_ACCESS = 'unauthorized_access';
    case SUSPICIOUS_ACTIVITY = 'suspicious_activity';
    case THEFT_VANDALISM = 'theft_vandalism';
    case DISTURBANCE = 'disturbance';

    // 2. Keselamatan & SOP (Lapor K3 / Operasional)
    case FIRE_SMOKE = 'fire_smoke';
    case ACCIDENT_MEDICAL = 'accident_medical';
    case SOP_K3_VIOLATION = 'sop_k3_violation';
    case AREA_HAZARD = 'area_hazard';

    // 3. Gangguan CCTV (Eskalasi ke Teknisi)
    case CAMERA_OFFLINE = 'camera_offline';
    case VIEW_OBSTRUCTED = 'view_obstructed';
    case PTZ_ERROR = 'ptz_error';
    case RECORDING_NVR_ERROR = 'recording_nvr_error';
    case NETWORK_POWER_DOWN = 'network_power_down';

    // 4. Lainnya
    case SHIFT_OBSERVATION = 'shift_observation';
    case OTHER_INCIDENT = 'other_incident';

    // Legacy values retained strictly for backward-compatible decoding of historical records
    case SECURITY_BREACH = 'security_breach';
    case SAFETY_HAZARD = 'safety_hazard';
    case OPERATIONAL_OBSERVATION = 'operational_observation';
    case CCTV_MONITORING_EVENT = 'cctv_monitoring_event';
    case PHYSICAL_TAMPERING = 'physical_tampering';
    case VIDEO_LOSS = 'video_loss';
    case PTZ_MALFUNCTION = 'ptz_malfunction';
    case NVR_STORAGE_FAILURE = 'nvr_storage_failure';
    case NETWORK_SWITCH_FAILURE = 'network_switch_failure';
    case POWER_FAILURE = 'power_failure';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            // Active canonical types
            self::UNAUTHORIZED_ACCESS => 'Akses Tanpa Izin / Penerobosan Area',
            self::SUSPICIOUS_ACTIVITY => 'Orang / Kendaraan Mencurigakan',
            self::THEFT_VANDALISM => 'Pencurian / Perusakan Aset',
            self::DISTURBANCE => 'Keributan / Konflik di Lokasi',

            self::FIRE_SMOKE => 'Kebakaran / Asap / Alarm Darurat',
            self::ACCIDENT_MEDICAL => 'Kecelakaan / Darurat Medis',
            self::SOP_K3_VIOLATION => 'Pelanggaran SOP / K3 (APD, Pintu Terbuka, dll.)',
            self::AREA_HAZARD => 'Kondisi Area Bahaya / Gelap / Banjir',

            self::CAMERA_OFFLINE => 'Kamera Mati / No Signal',
            self::VIEW_OBSTRUCTED => 'Gambar Buram / Terhalang / Arah Bergeser / IR Mati',
            self::PTZ_ERROR => 'PTZ Tidak Merespons / Macet',
            self::RECORDING_NVR_ERROR => 'Gagal Rekam / NVR / Storage Bermasalah',
            self::NETWORK_POWER_DOWN => 'Gangguan Jaringan / Listrik / UPS',

            self::SHIFT_OBSERVATION => 'Catatan / Temuan Operasional Shift',
            self::OTHER_INCIDENT => 'Insiden Lainnya',

            // Legacy display fallbacks
            self::SECURITY_BREACH => 'Security / Perimeter Breach (Arsip)',
            self::SAFETY_HAZARD => 'Safety Hazard / Environmental (Arsip)',
            self::OPERATIONAL_OBSERVATION => 'Surveillance / Operational Observation (Arsip)',
            self::CCTV_MONITORING_EVENT => 'CCTV Monitoring Event (Arsip)',
            self::PHYSICAL_TAMPERING => 'Physical Tampering / Vandalism (Arsip)',
            self::VIDEO_LOSS => 'Video Loss (Arsip)',
            self::PTZ_MALFUNCTION => 'PTZ Malfunction (Arsip)',
            self::NVR_STORAGE_FAILURE => 'NVR / Storage Failure (Arsip)',
            self::NETWORK_SWITCH_FAILURE => 'Network / Switch Failure (Arsip)',
            self::POWER_FAILURE => 'Power Failure (Arsip)',
            self::OTHER => 'Other Surveillance Incident (Arsip)',
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::UNAUTHORIZED_ACCESS,
            self::SUSPICIOUS_ACTIVITY,
            self::THEFT_VANDALISM,
            self::DISTURBANCE,
            self::SECURITY_BREACH,
            self::PHYSICAL_TAMPERING => 'security',

            self::FIRE_SMOKE,
            self::ACCIDENT_MEDICAL,
            self::SOP_K3_VIOLATION,
            self::AREA_HAZARD,
            self::SAFETY_HAZARD => 'safety_ops',

            self::CAMERA_OFFLINE,
            self::VIEW_OBSTRUCTED,
            self::PTZ_ERROR,
            self::RECORDING_NVR_ERROR,
            self::NETWORK_POWER_DOWN,
            self::VIDEO_LOSS,
            self::PTZ_MALFUNCTION,
            self::NVR_STORAGE_FAILURE,
            self::NETWORK_SWITCH_FAILURE,
            self::POWER_FAILURE => 'technical',

            self::SHIFT_OBSERVATION,
            self::OTHER_INCIDENT,
            self::OPERATIONAL_OBSERVATION,
            self::CCTV_MONITORING_EVENT,
            self::OTHER => 'other',
        };
    }

    public function defaultSeverity(): IncidentSeverity
    {
        return match ($this) {
            self::FIRE_SMOKE,
            self::ACCIDENT_MEDICAL,
            self::RECORDING_NVR_ERROR,
            self::NVR_STORAGE_FAILURE => IncidentSeverity::CRITICAL,

            self::UNAUTHORIZED_ACCESS,
            self::THEFT_VANDALISM,
            self::DISTURBANCE,
            self::NETWORK_POWER_DOWN,
            self::SECURITY_BREACH,
            self::PHYSICAL_TAMPERING,
            self::NETWORK_SWITCH_FAILURE,
            self::POWER_FAILURE => IncidentSeverity::HIGH,

            self::SUSPICIOUS_ACTIVITY,
            self::AREA_HAZARD,
            self::CAMERA_OFFLINE,
            self::PTZ_ERROR,
            self::OTHER_INCIDENT,
            self::SAFETY_HAZARD,
            self::VIDEO_LOSS,
            self::PTZ_MALFUNCTION,
            self::OTHER => IncidentSeverity::MEDIUM,

            self::SOP_K3_VIOLATION,
            self::VIEW_OBSTRUCTED,
            self::SHIFT_OBSERVATION,
            self::OPERATIONAL_OBSERVATION,
            self::CCTV_MONITORING_EVENT => IncidentSeverity::LOW,
        };
    }

    public function suggestsWorkOrder(): bool
    {
        return $this->category() === 'technical';
    }

    public function isLegacy(): bool
    {
        return match ($this) {
            self::SECURITY_BREACH,
            self::SAFETY_HAZARD,
            self::OPERATIONAL_OBSERVATION,
            self::CCTV_MONITORING_EVENT,
            self::PHYSICAL_TAMPERING,
            self::VIDEO_LOSS,
            self::PTZ_MALFUNCTION,
            self::NVR_STORAGE_FAILURE,
            self::NETWORK_SWITCH_FAILURE,
            self::POWER_FAILURE,
            self::OTHER => true,
            default => false,
        };
    }

    /**
     * @return list<self>
     */
    public static function activeCases(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type): bool => ! $type->isLegacy()
        ));
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_map(
            fn (self $type): string => $type->value,
            self::activeCases()
        );
    }

    /**
     * @return list<array{key: string, label: string, suggest_work_order: bool}>
     */
    public static function categories(): array
    {
        return [
            [
                'key' => 'security',
                'label' => 'Keamanan (Lapor Security / Danru)',
                'suggest_work_order' => false,
            ],
            [
                'key' => 'safety_ops',
                'label' => 'Keselamatan & SOP (Lapor K3 / Operasional)',
                'suggest_work_order' => false,
            ],
            [
                'key' => 'technical',
                'label' => 'Gangguan CCTV (Eskalasi ke Teknisi)',
                'suggest_work_order' => true,
            ],
            [
                'key' => 'other',
                'label' => 'Lainnya',
                'suggest_work_order' => false,
            ],
        ];
    }

    /**
     * Structured groups ready for Blade <optgroup> rendering.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     suggest_work_order: bool,
     *     options: list<array{
     *         value: string,
     *         label: string,
     *         default_severity: string,
     *         suggest_work_order: bool,
     *     }>
     * }>
     */
    public static function groupedOptions(): array
    {
        $byCategory = [];
        foreach (self::activeCases() as $type) {
            $byCategory[$type->category()][] = [
                'value' => $type->value,
                'label' => $type->label(),
                'default_severity' => $type->defaultSeverity()->value,
                'suggest_work_order' => $type->suggestsWorkOrder(),
            ];
        }

        $groups = [];
        foreach (self::categories() as $cat) {
            $groups[] = [
                'key' => $cat['key'],
                'label' => $cat['label'],
                'suggest_work_order' => $cat['suggest_work_order'],
                'options' => $byCategory[$cat['key']] ?? [],
            ];
        }

        return $groups;
    }

    /**
     * Flat lookup map for Alpine.js auto-default severity and technical hints.
     *
     * @return array<string, array{default_severity: string, suggest_work_order: bool, category: string, label: string}>
     */
    public static function frontendMetaMap(): array
    {
        $map = [];
        foreach (self::cases() as $type) {
            $map[$type->value] = [
                'default_severity' => $type->defaultSeverity()->value,
                'suggest_work_order' => $type->suggestsWorkOrder(),
                'category' => $type->category(),
                'label' => $type->label(),
            ];
        }

        return $map;
    }

    /**
     * Safe display label resolver for active enum cases, legacy values, or unrecognized raw strings.
     */
    public static function labelFor(self|string|null $value): string
    {
        if ($value instanceof self) {
            return $value->label();
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return '-';
        }

        $matched = self::tryFrom($raw);
        if ($matched !== null) {
            return $matched->label();
        }

        return ucwords(str_replace(['_', '-'], ' ', $raw));
    }
}
