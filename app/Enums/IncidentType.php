<?php

namespace App\Enums;

enum IncidentType: string
{
    // Surveillance & Security Incidents (Operational / Non-hardware)
    case SECURITY_BREACH = 'security_breach';
    case SUSPICIOUS_ACTIVITY = 'suspicious_activity';
    case UNAUTHORIZED_ACCESS = 'unauthorized_access';
    case SAFETY_HAZARD = 'safety_hazard';
    case OPERATIONAL_OBSERVATION = 'operational_observation';
    case CCTV_MONITORING_EVENT = 'cctv_monitoring_event';
    case PHYSICAL_TAMPERING = 'physical_tampering';

    // Hardware & System Disruption Events (Observed from control room)
    case CAMERA_OFFLINE = 'camera_offline';
    case VIDEO_LOSS = 'video_loss';
    case PTZ_MALFUNCTION = 'ptz_malfunction';
    case NVR_STORAGE_FAILURE = 'nvr_storage_failure';
    case NETWORK_SWITCH_FAILURE = 'network_switch_failure';
    case POWER_FAILURE = 'power_failure';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SECURITY_BREACH => 'Security / Perimeter Breach',
            self::SUSPICIOUS_ACTIVITY => 'Suspicious Activity / Person',
            self::UNAUTHORIZED_ACCESS => 'Unauthorized Access Attempt',
            self::SAFETY_HAZARD => 'Safety Hazard / Environmental',
            self::OPERATIONAL_OBSERVATION => 'Surveillance / Operational Observation',
            self::CCTV_MONITORING_EVENT => 'CCTV Monitoring Event',
            self::PHYSICAL_TAMPERING => 'Physical Tampering / Vandalism',
            self::CAMERA_OFFLINE => 'Camera Offline',
            self::VIDEO_LOSS => 'Video Loss',
            self::PTZ_MALFUNCTION => 'PTZ Malfunction',
            self::NVR_STORAGE_FAILURE => 'NVR / Storage Failure',
            self::NETWORK_SWITCH_FAILURE => 'Network / Switch Failure',
            self::POWER_FAILURE => 'Power Failure',
            self::OTHER => 'Other Surveillance Incident',
        };
    }
}
