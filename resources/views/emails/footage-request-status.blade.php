<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Permohonan Footage CCTV</title>
</head>
<body style="margin:0;padding:24px;background-color:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
        <div style="background:#ea580c;color:#ffffff;padding:18px 24px;">
            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">SRV Operation — CCTV Control Room</p>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:700;">Notifikasi Permohonan Footage CCTV</h1>
        </div>

        <div style="padding:24px;font-size:13px;line-height:1.6;">
            <p style="margin-top:0;">Yth. <strong>{{ $footageRequest->requester_name }}</strong>,</p>
            <p>Permohonan rekaman (footage) CCTV Anda telah diperbarui dengan rincian berikut:</p>

            <div style="background:#f1f5f9;border-left:4px solid #ea580c;padding:14px 16px;border-radius:6px;margin:16px 0;">
                <p style="margin:0 0 6px;"><strong>ID Permohonan:</strong> <span style="font-family:monospace;">{{ $footageRequest->request_number }}</span></p>
                <p style="margin:0 0 6px;"><strong>Status Alur:</strong> <strong>{{ $footageRequest->status->label() }}</strong></p>
                <p style="margin:0 0 6px;"><strong>Status Persetujuan:</strong> <strong style="text-transform:uppercase;">{{ $footageRequest->approval_status }}</strong></p>
                <p style="margin:0;"><strong>Lokasi &amp; Rentang Rekaman:</strong> {{ $footageRequest->incident_location }} ({{ $footageRequest->footage_start_at?->format('d M Y H:i') }} s/d {{ $footageRequest->footage_end_at?->format('d M Y H:i') }})</p>
            </div>

            @if ($notes)
                <p><strong>Catatan Petugas:</strong> {{ $notes }}</p>
            @endif
        </div>
    </div>
</body>
</html>

