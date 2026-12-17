<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Insiden {{ $incident->incident_number }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#f4f6f9;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">
    <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;">
        <div style="background:#1d4ed8;color:#ffffff;padding:18px 24px;">
            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">SRV Operation · Surveillance &amp; Security Operations</p>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:700;">{{ $incident->incident_number }}: {{ $incident->title }}</h1>
        </div>

        <div style="padding:24px;font-size:13px;line-height:1.55;">
            @if ($introNotes)
                <div style="background:#f1f5f9;border-left:3px solid #1d4ed8;padding:12px 14px;margin:0 0 18px;">
                    <p style="margin:0 0 4px;font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;">Catatan Pengantar ({{ $sentBy->name }})</p>
                    <p style="margin:0;white-space:pre-line;">{{ $introNotes }}</p>
                </div>
            @endif

            <table style="width:100%;border-collapse:collapse;margin-bottom:18px;font-size:12px;">
                <tr>
                    <td style="width:24%;padding:7px 10px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:700;color:#475569;">Status / Severity</td>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;"><strong>{{ $incident->status->label() }}</strong> · {{ $incident->severity->label() }}</td>
                </tr>
                <tr>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:700;color:#475569;">Jenis Insiden</td>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;">{{ $incident->incident_type->label() }}</td>
                </tr>
                <tr>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:700;color:#475569;">Waktu &amp; Lokasi</td>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;">{{ $incident->occurred_at?->format('d M Y H:i') ?? '-' }} · {{ $incident->location?->name ?? 'Unspecified Location' }}</td>
                </tr>
                <tr>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:700;color:#475569;">Pelapor / Shift</td>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;">{{ $incident->reporter?->name ?? 'System' }} ({{ $incident->shift?->name ?? 'General Shift' }})</td>
                </tr>
                <tr>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;background:#f8fafc;font-weight:700;color:#475569;">Verifikasi SPV</td>
                    <td style="padding:7px 10px;border:1px solid #e2e8f0;">
                        @if ($incident->supervisor_verified_at)
                            {{ $incident->supervisorVerifier?->name ?? 'Supervisor' }} ({{ $incident->supervisor_verified_at->format('d M Y H:i') }})
                        @else
                            Belum diverifikasi
                        @endif
                    </td>
                </tr>
            </table>

            <h2 style="margin:0 0 8px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Uraian Kejadian</h2>
            <p style="margin:0 0 18px;white-space:pre-line;color:#1e293b;">{{ $incident->description }}</p>

            @if ($chronologies->isNotEmpty())
                <h2 style="margin:0 0 8px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Kronologi Kejadian ({{ $chronologies->count() }} Entri)</h2>
                <table style="width:100%;border-collapse:collapse;margin-bottom:18px;font-size:12px;">
                    <thead>
                        <tr style="background:#0f172a;color:#ffffff;">
                            <th style="text-align:left;padding:6px 8px;width:24%;">Waktu</th>
                            <th style="text-align:left;padding:6px 8px;">Kamera / Lokasi &amp; Uraian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chronologies as $entry)
                            <tr>
                                <td style="padding:7px 8px;border:1px solid #e2e8f0;vertical-align:top;font-family:monospace;font-weight:700;color:#1d4ed8;">
                                    {{ $entry->event_time->format('d M Y H:i') }}
                                </td>
                                <td style="padding:7px 8px;border:1px solid #e2e8f0;vertical-align:top;">
                                    <strong>{{ $entry->camera_or_location ?: 'Catatan Non-Kamera' }}</strong>
                                    @if ($entry->action_tag)
                                        <span style="color:#475569;"> [{{ $entry->action_tag }}]</span>
                                    @endif
                                    <div style="margin-top:3px;white-space:pre-line;">{{ $entry->description }}</div>
                                    @if ($entry->evidence && ! $entry->evidence->trashed())
                                        <div style="margin-top:4px;font-family:monospace;font-size:11px;color:#475569;">
                                            Ref File: {{ $entry->evidence->original_filename }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($activeStakeholders->isNotEmpty())
                <h2 style="margin:0 0 8px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Eskalasi &amp; Status Stakeholder</h2>
                <table style="width:100%;border-collapse:collapse;margin-bottom:18px;font-size:12px;">
                    <thead>
                        <tr style="background:#f1f5f9;color:#334155;">
                            <th style="text-align:left;padding:6px 8px;border:1px solid #e2e8f0;">Departemen</th>
                            <th style="text-align:left;padding:6px 8px;border:1px solid #e2e8f0;">Status</th>
                            <th style="text-align:left;padding:6px 8px;border:1px solid #e2e8f0;">PIC &amp; Ringkasan Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeStakeholders as $stk)
                            <tr>
                                <td style="padding:7px 8px;border:1px solid #e2e8f0;font-weight:700;">{{ $stk->department }}</td>
                                <td style="padding:7px 8px;border:1px solid #e2e8f0;">{{ $stk->status->label() }}</td>
                                <td style="padding:7px 8px;border:1px solid #e2e8f0;">
                                    @if ($stk->pic_name)
                                        <div><strong>PIC:</strong> {{ $stk->pic_name }} {{ $stk->pic_contact ? '('.$stk->pic_contact.')' : '' }}</div>
                                    @endif
                                    <div>{{ $stk->action_summary ?: $stk->resolution_notes ?: '-' }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($incident->resolution_notes)
                <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:12px 14px;margin-bottom:18px;">
                    <p style="margin:0 0 4px;font-size:11px;font-weight:700;text-transform:uppercase;color:#065f46;">Catatan Resolusi Keseluruhan</p>
                    <p style="margin:0;white-space:pre-line;color:#064e3b;">{{ $incident->resolution_notes }}</p>
                </div>
            @endif

            <p style="margin:0;font-size:11px;color:#64748b;border-top:1px solid #e2e8f0;padding-top:12px;">
                Dikirim melalui SRV Operation oleh {{ $sentBy->name }}.
                @if ($pdfFilename)
                    Laporan visual lengkap terlampir dalam format PDF ({{ $pdfFilename }}).
                @endif
            </p>
        </div>
    </div>
</body>
</html>
