<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Permohonan Akses Ruangan CCTV</title>
</head>
<body style="margin:0;padding:24px;background-color:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
        <div style="background:#ea580c;color:#ffffff;padding:18px 24px;">
            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">SRV Operation — CCTV Control Room</p>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:700;">Notifikasi Permohonan Akses Ruangan CCTV</h1>
        </div>

        <div style="padding:24px;font-size:13px;line-height:1.6;">
            <p style="margin-top:0;">Yth. <strong>{{ $accessRequest->requester_name }}</strong>,</p>
            <p>
                Berikut adalah pembaruan status permohonan akses Anda ke <strong>{{ $accessRequest->room_area ?: 'CCTV Operator Room' }}</strong>:
            </p>

            <div style="background:#f1f5f9;border-left:4px solid #ea580c;padding:14px 16px;border-radius:6px;margin:16px 0;">
                <p style="margin:0 0 6px;"><strong>ID Permohonan:</strong> <span style="font-family:monospace;">{{ $accessRequest->request_number }}</span></p>
                <p style="margin:0 0 6px;"><strong>Kode Pelacakan (Tracking Ref):</strong> <span style="font-family:monospace;">{{ $accessRequest->tracking_token }}</span></p>
                <p style="margin:0 0 6px;"><strong>Status Saat Ini:</strong> <strong>{{ $accessRequest->status->label() }}</strong></p>
                @if ($accessRequest->qr_token)
                    <p style="margin:0;color:#047857;"><strong>Kode QR Akses (Approved Pass):</strong> <span style="font-family:monospace;font-weight:700;">{{ $accessRequest->qr_token }}</span></p>
                @endif
            </div>

            <h2 style="font-size:14px;font-weight:700;margin:20px 0 8px;border-bottom:1px solid #e2e8f0;padding-bottom:6px;">
                Jadwal &amp; Waktu Kunjungan ke Ruangan CCTV
            </h2>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <tr>
                    <td style="padding:6px 0;color:#64748b;width:42%;">Tanggal Kunjungan</td>
                    <td style="padding:6px 0;font-weight:600;">{{ $accessRequest->planned_check_in_at?->format('d M Y') ?: $accessRequest->visit_date?->format('d M Y') }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Waktu Masuk (Check-in)</td>
                    <td style="padding:6px 0;font-weight:700;color:#0f172a;">{{ $accessRequest->planned_check_in_at?->format('d M Y, H:i') }} WIB</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Waktu Selesai (Check-out)</td>
                    <td style="padding:6px 0;font-weight:700;color:#0f172a;">{{ $accessRequest->planned_check_out_at?->format('d M Y, H:i') }} WIB</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Lokasi / Ruangan</td>
                    <td style="padding:6px 0;font-weight:600;">{{ $accessRequest->room_area ?: 'CCTV Operator Room' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Host / PIC Internal</td>
                    <td style="padding:6px 0;font-weight:600;">{{ $accessRequest->internal_host_name }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b;">Tujuan Kunjungan</td>
                    <td style="padding:6px 0;">{{ $accessRequest->visit_purpose }}</td>
                </tr>
            </table>

            @if ($operatorNotes || $accessRequest->approval_notes || $accessRequest->rejection_reason)
                <div style="margin-top:16px;padding:12px 14px;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;">
                    <p style="margin:0;font-weight:700;font-size:12px;color:#92400e;">Catatan Operator:</p>
                    <p style="margin:4px 0 0;color:#78350f;">{{ $operatorNotes ?: ($accessRequest->rejection_reason ?: $accessRequest->approval_notes) }}</p>
                </div>
            @endif

            <div style="margin-top:22px;text-align:center;">
                <a href="{{ route('public.access-request.track', ['request_number' => $accessRequest->request_number, 'tracking_token' => $accessRequest->tracking_token]) }}"
                   style="display:inline-block;background:#ea580c;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;padding:10px 20px;border-radius:6px;">
                    Lihat Status &amp; Tiket QR Kunjungan
                </a>
            </div>

            <p style="margin-top:20px;font-size:11px;color:#64748b;">
                Harap hadir sesuai jadwal kunjungan di atas dan tunjukkan Kode QR Akses kepada Operator CCTV yang bertugas saat memasuki ruangan.
            </p>
        </div>
    </div>
</body>
</html>

