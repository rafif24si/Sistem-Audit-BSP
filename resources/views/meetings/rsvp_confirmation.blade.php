<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Kehadiran Rapat — Dewan Komisaris PT Bumi Siak Pusako</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 32px 16px;
            color: #1e293b;
        }
        .card {
            max-width: 560px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: #194f2b;
            color: #ffffff;
            padding: 24px 28px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #d1fae5;
        }
        .body {
            padding: 28px;
            text-align: center;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .badge-attending {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .badge-declined {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .info-box {
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin: 20px 0;
            font-size: 13px;
            line-height: 1.6;
        }
        .info-row {
            margin-bottom: 6px;
        }
        .info-label {
            color: #64748b;
            font-weight: 600;
            display: inline-block;
            width: 115px;
        }
        .switch-btn {
            display: inline-block;
            margin-top: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            color: #334155;
            background: #ffffff;
        }
        .switch-btn:hover {
            background: #f8fafc;
        }
        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 16px;
            text-align: center;
            font-size: 11px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h1>DEWAN KOMISARIS PT BUMI SIAK PUSAKO</h1>
            <p>Sistem Integrasi Dewan Komisaris • Konfirmasi Kehadiran (RSVP)</p>
        </div>
        <div class="body">
            @if($attendance->status === 'attending')
                <div class="status-badge badge-attending">&#10003; Konfirmasi: HADIR</div>
                <h2 style="margin: 0 0 8px; font-size: 18px; color: #0f172a;">Terima Kasih Atas Konfirmasi Anda</h2>
                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    Status kehadiran Anda sebagai <strong>Hadir</strong> telah tercatat secara otomatis di Sekretariat Dewan Komisaris.
                </p>
            @else
                <div class="status-badge badge-declined">&#10007; Konfirmasi: TIDAK HADIR</div>
                <h2 style="margin: 0 0 8px; font-size: 18px; color: #0f172a;">Konfirmasi Ketidakhadiran Tercatat</h2>
                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    Pemberitahuan bahwa Anda <strong>Berhalangan Hadir</strong> telah dicatat dan diteruskan ke Sekretariat Dewan Komisaris.
                </p>
            @endif

            @if($meeting)
                <div class="info-box">
                    <div class="info-row"><span class="info-label">Agenda Rapat</span>: <strong>{{ $meeting->title }}</strong></div>
                    <div class="info-row"><span class="info-label">Peserta</span>: {{ $attendance->name ? "{$attendance->name} ({$attendance->email})" : $attendance->email }}</div>
                    <div class="info-row">
                        <span class="info-label">Tanggal</span>:
                        {{ \Carbon\Carbon::parse($meeting->meeting_date_start)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </div>
                    <div class="info-row">
                        <span class="info-label">Waktu</span>:
                        {{ substr($meeting->start_time, 0, 5) }} WIB s.d. {{ $meeting->end_time ? substr($meeting->end_time, 0, 5) . ' WIB' : 'Selesai' }}
                    </div>
                    <div class="info-row"><span class="info-label">Lokasi / Mode</span>: {{ $meeting->location }} ({{ $meeting->meeting_mode }})</div>
                </div>
            @endif

            <div style="margin-top: 12px;">
                @if($attendance->status === 'attending')
                    <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'declined']) }}" class="switch-btn">
                        Ubah Konfirmasi Menjadi Tidak Hadir
                    </a>
                @else
                    <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'attending']) }}" class="switch-btn">
                        Ubah Konfirmasi Menjadi Hadir
                    </a>
                @endif
            </div>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Sekretariat Dewan Komisaris PT Bumi Siak Pusako. Anda dapat menutup halaman ini.
        </div>
    </div>
</body>
</html>
