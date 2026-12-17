<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Insiden Lengkap {{ $incident->incident_number }}</title>
    <style>
        @page {
            margin: 18mm 15mm 20mm 15mm;
        }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #0f172a;
        }
        .header-bar {
            border-bottom: 2px solid #1d4ed8;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #1d4ed8;
        }
        h1 {
            margin: 4px 0 2px 0;
            font-size: 14.5pt;
            color: #0f172a;
        }
        .subtitle {
            margin: 0;
            font-size: 8.5pt;
            color: #475569;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 8.5pt;
        }
        .meta-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            vertical-align: top;
        }
        .meta-label {
            width: 18%;
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }
        .section-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 14px 0 8px 0;
        }
        .prose-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 10px;
            font-size: 8.8pt;
            margin-bottom: 10px;
        }
        .resolution-box {
            border: 1px solid #a7f3d0;
            background-color: #ecfdf5;
            color: #064e3b;
            padding: 8px 10px;
            font-size: 8.8pt;
            margin-bottom: 10px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.3pt;
            margin-bottom: 12px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 6px 8px;
            font-size: 7.8pt;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            vertical-align: top;
        }
        .time-col {
            width: 17%;
            white-space: nowrap;
        }
        .detail-col {
            width: 48%;
        }
        .visual-col {
            width: 35%;
        }
        .time-main {
            font-weight: bold;
            color: #1d4ed8;
            font-size: 9pt;
        }
        .tag {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 5px;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 7.3pt;
            font-weight: bold;
            color: #334155;
        }
        .cam-title {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .evidence-img {
            max-width: 100%;
            max-height: 150px;
            border: 1px solid #cbd5e1;
            display: block;
            margin-bottom: 4px;
        }
        .ref-file {
            font-family: DejaVu Sans Mono, Courier, monospace;
            font-size: 7.4pt;
            color: #334155;
            word-break: break-all;
        }
        .muted {
            color: #64748b;
            font-size: 7.8pt;
        }
        .photo-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .photo-grid td {
            width: 50%;
            border: 1px solid #cbd5e1;
            padding: 8px;
            vertical-align: top;
        }
        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 7.5pt;
            color: #475569;
        }
        .footer table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>SRV Operation · Laporan Insiden Lengkap · {{ $incident->incident_number }}</td>
                <td class="text-right">Dicetak oleh: {{ $printedBy->name }} · {{ $printedAt->format('d M Y H:i:s') }}</td>
            </tr>
        </table>
    </div>

    <div class="header-bar">
        <div class="brand">SRV Operation · Surveillance &amp; Security Operations</div>
        <h1>Laporan Insiden &amp; Kronologi Visual</h1>
        <p class="subtitle">Dokumen Resmi Operasional Control Room · Siap Distribusi Manajemen</p>
    </div>

    {{-- 1. Metadata Insiden --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Kode Insiden</td>
            <td><strong>{{ $incident->incident_number }}</strong></td>
            <td class="meta-label">Status</td>
            <td><strong>{{ $incident->status->label() }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Judul Insiden</td>
            <td colspan="3"><strong>{{ $incident->title }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Jenis Insiden</td>
            <td>{{ $incident->incident_type->label() }}</td>
            <td class="meta-label">Severity</td>
            <td>{{ $incident->severity->label() }}</td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Kejadian</td>
            <td>{{ $incident->occurred_at?->format('d M Y H:i') ?? '-' }}</td>
            <td class="meta-label">Lokasi / Site</td>
            <td>{{ $incident->location?->name ?? 'Unspecified Location' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Shift / Pelapor</td>
            <td>{{ $incident->shift?->name ?? '-' }} · {{ $incident->reporter?->name ?? 'System' }}</td>
            <td class="meta-label">Verifikasi SPV</td>
            <td>
                @if ($incident->supervisor_verified_at)
                    {{ $incident->supervisorVerifier?->name ?? 'Supervisor' }} ({{ $incident->supervisor_verified_at->format('d M Y H:i') }})
                @else
                    Belum diverifikasi
                @endif
            </td>
        </tr>
        @if ($incident->footage_availability || $incident->footage_storage_location || $incident->footage_reference || $incident->footage_time_range)
            <tr>
                <td class="meta-label">Referensi CCTV</td>
                <td colspan="3">
                    <strong>{{ $incident->footage_availability?->label() ?? 'Unavailable' }}</strong>
                    @if ($incident->footage_storage_location) · Lokasi: {{ $incident->footage_storage_location }} @endif
                    @if ($incident->footage_reference) · Ref: {{ $incident->footage_reference }} @endif
                    @if ($incident->footage_time_range) · Rentang: {{ $incident->footage_time_range }} @endif
                </td>
            </tr>
        @endif
        @if ($incident->technicianTicket || $incident->workOrder)
            <tr>
                <td class="meta-label">Tindak Lanjut CM</td>
                <td colspan="3">
                    @if ($incident->technicianTicket)
                        CM Ticket <strong>{{ $incident->technicianTicket->ticket_number }}</strong> ({{ $incident->technicianTicket->status->label() }}) · PIC: {{ $incident->technicianTicket->assignee?->name ?? 'Unassigned' }}
                    @elseif ($incident->workOrder)
                        Work Order <strong>{{ $incident->workOrder->wo_number }}</strong> ({{ $incident->workOrder->status->label() }}) · PIC: {{ $incident->workOrder->assignee?->name ?? 'Unassigned' }}
                    @endif
                </td>
            </tr>
        @endif
    </table>

    {{-- 2. Uraian & Catatan Resolusi --}}
    <div class="section-title">Uraian Kejadian</div>
    <div class="prose-box">{!! nl2br(e($incident->description)) !!}</div>

    @if ($incident->resolution_notes)
        <div class="section-title">Catatan Resolusi Keseluruhan</div>
        <div class="resolution-box">{!! nl2br(e($incident->resolution_notes)) !!}</div>
    @endif

    {{-- 3. Urutan Kronologi Visual --}}
    <div class="section-title">Urutan Kronologi Kejadian ({{ count($entries) }} Entri)</div>

    @if (count($entries) === 0)
        <p class="muted">Tidak ada entri kronologi yang ditandai untuk disertakan pada laporan PDF ini.</p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th class="time-col">Waktu Kejadian</th>
                    <th class="detail-col">Kamera / Lokasi &amp; Uraian Kejadian</th>
                    <th class="visual-col">Bukti Visual &amp; Referensi NAS</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $item)
                    <tr>
                        <td class="time-col">
                            <div>{{ $item['event_time']->format('d M Y') }}</div>
                            <div class="time-main">{{ $item['event_time']->format('H:i') }}</div>
                            @if ($item['action_tag'])
                                <span class="tag">{{ $item['action_tag'] }}</span>
                            @endif
                        </td>
                        <td class="detail-col">
                            <div class="cam-title">{{ $item['camera_or_location'] ?: 'Catatan Non-Kamera' }}</div>
                            <div>{!! nl2br(e($item['description'])) !!}</div>
                            <div class="muted" style="margin-top: 5px;">Dicatat oleh: {{ $item['creator_name'] }}</div>
                        </td>
                        <td class="visual-col">
                            @if ($item['image_data_uri'])
                                <img src="{{ $item['image_data_uri'] }}" alt="{{ $item['reference_filename'] }}" class="evidence-img">
                            @endif

                            @if ($item['reference_filename'])
                                <div class="ref-file">Ref File: {{ $item['reference_filename'] }}</div>
                                @if ($item['media_type'] === 'video')
                                    <div class="muted">
                                        {{ $item['has_snapshot'] ? 'Sumber: Video Snapshot Frame' : 'Video NAS (belum ada snapshot frame)' }}
                                    </div>
                                @endif
                            @else
                                <div class="muted">Catatan non-rekaman CCTV</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- 4. Eskalasi & Status Stakeholder --}}
    @if (isset($activeStakeholders) && $activeStakeholders->isNotEmpty())
        <div class="section-title">Eskalasi &amp; Status Stakeholder ({{ $activeStakeholders->count() }} Departemen Terlibat)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 22%;">Departemen</th>
                    <th style="width: 16%;">Status</th>
                    <th style="width: 20%;">PIC &amp; Kontak</th>
                    <th style="width: 42%;">Ringkasan Aksi &amp; Resolusi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($activeStakeholders as $stk)
                    <tr>
                        <td><strong>{{ $stk->department }}</strong></td>
                        <td>{{ $stk->status->label() }}</td>
                        <td>
                            {{ $stk->pic_name ?: '-' }}
                            @if ($stk->pic_contact)
                                <div class="muted">{{ $stk->pic_contact }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($stk->action_summary)
                                <div>{{ $stk->action_summary }}</div>
                            @endif
                            @if ($stk->resolution_notes)
                                <div style="margin-top: 3px; color: #065f46;"><strong>Resolusi:</strong> {{ $stk->resolution_notes }}</div>
                            @endif
                            @if (! $stk->action_summary && ! $stk->resolution_notes)
                                <span class="muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- 5. Lampiran Foto Dokumentasi Tambahan (jika ada di galeri lama) --}}
    @if (! empty($legacyPhotos))
        <div class="section-title">Lampiran Foto Dokumentasi Tambahan ({{ count($legacyPhotos) }} Foto)</div>
        <table class="photo-grid">
            @foreach (array_chunk($legacyPhotos, 2) as $pair)
                <tr>
                    @foreach ($pair as $lp)
                        <td>
                            <img src="{{ $lp['data_uri'] }}" alt="{{ $lp['filename'] }}" class="evidence-img">
                            <div class="ref-file">{{ $lp['filename'] }}</div>
                            @if ($lp['caption'])
                                <div class="muted">{{ $lp['caption'] }}</div>
                            @endif
                        </td>
                    @endforeach
                    @if (count($pair) === 1)
                        <td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
