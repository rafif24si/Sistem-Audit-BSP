<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Capaian KPI SPI - Tahun {{ $year }}</title>
    <style>
        @page {
            margin: 145px 45px 55px 45px;
            size: A4 portrait;
        }

        body {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -120px;
            left: 0px;
            right: 0px;
            height: 110px;
        }

        footer {
            position: fixed;
            bottom: -35px;
            left: 0px;
            right: 0px;
            height: 30px;
            font-size: 8pt;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
        }

        .title-block {
            text-align: center;
            margin-top: 5px;
            margin-bottom: 18px;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #194f2b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .doc-subtitle {
            font-size: 10pt;
            font-weight: bold;
            color: #374151;
            margin-bottom: 2px;
        }

        .doc-period {
            font-size: 9.5pt;
            color: #4b5563;
        }

        /* Metric Cards Table */
        .metrics-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            margin-bottom: 16px;
        }

        .metric-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            text-align: center;
        }

        .metric-card.success {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
        }

        .metric-card.primary {
            background-color: #eff6ff;
            border-color: #bfdbfe;
        }

        .metric-card.warning {
            background-color: #fffbeb;
            border-color: #fde68a;
        }

        .metric-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #475569;
        }

        .metric-value {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }

        .metric-card.success .metric-value {
            color: #047857;
        }

        .metric-card.primary .metric-value {
            color: #1d4ed8;
        }

        .metric-card.warning .metric-value {
            color: #b45309;
        }

        .metric-sub {
            font-size: 7pt;
            color: #64748b;
        }

        /* Section Headings */
        .section-header {
            font-size: 10.5pt;
            font-weight: bold;
            color: #194f2b;
            margin-top: 14px;
            margin-bottom: 6px;
            padding-bottom: 2px;
            border-bottom: 1.5px solid #194f2b;
        }

        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 14px;
        }

        .data-table th {
            background-color: #194f2b;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #194f2b;
            font-size: 8pt;
            text-transform: uppercase;
        }

        .data-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
            text-align: center;
        }

        .badge-success { background-color: #d1fae5; color: #065f46; border: 0.5px solid #a7f3d0; }
        .badge-progress { background-color: #dbeafe; color: #1e40af; border: 0.5px solid #bfdbfe; }
        .badge-warning { background-color: #fef3c7; color: #92400e; border: 0.5px solid #fde68a; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; border: 0.5px solid #fecaca; }

        .signature-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
            border: none;
            page-break-inside: avoid;
        }

        .signature-cell {
            text-align: center;
            vertical-align: top;
            width: 45%;
            font-size: 9.5pt;
        }
    </style>
</head>
<body>

    <!-- 1. KOP SURAT (MUNCUL DI SETIAP HALAMAN) -->
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle" style="width: 16%; text-align: left; vertical-align: middle;">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="70" style="height: 70px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="width: 68%; text-align: center; vertical-align: middle;">
                    <span style="font-size: 13.5pt; font-weight: bold; white-space: nowrap; color: #000000; letter-spacing: 0.2px;">SATUAN PENGAWASAN INTERN (SPI)</span>
                    <div style="font-size: 11pt; font-weight: bold; color: #194f2b; margin-top: 1px;">PT BUMI SIAK PUSAKO</div>
                    <div style="font-size: 9pt; font-weight: normal; line-height: 1.3; margin-top: 2px; color: #374151;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395, Pekanbaru 28116<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765 | Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="width: 16%; text-align: right; vertical-align: middle;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="80" style="height: 80px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #194f2b; margin-top: 6px; margin-bottom: 0;">
    </header>

    <!-- FOOTER -->
    <footer>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%;">
            <tr>
                <td width="60%" align="left">
                    Sistem Integrasi SPI PT BSP | Dokumen Resmi Eksekutif
                </td>
                <td width="40%" align="right">
                    Dicetak pada: {{ $printedAt }}
                </td>
            </tr>
        </table>
    </footer>

    <!-- TITLE & METADATA -->
    <div class="title-block">
        <div class="doc-title">Laporan Ringkasan Capaian Kinerja (KPI)</div>
        <div class="doc-subtitle">Satuan Pengawasan Intern (SPI) PT Bumi Siak Pusako</div>
        <div class="doc-period">Periode Evaluasi: Tahun Kalender {{ $year }}</div>
    </div>

    <!-- METRICS OVERVIEW -->
    <table class="metrics-table" cellpadding="0" cellspacing="0">
        <tr>
            <td width="25%">
                <div class="metric-card">
                    <div class="metric-label">Total Indikator</div>
                    <div class="metric-value">{{ $totalKpis }}</div>
                    <div class="metric-sub">Target Ditetapkan</div>
                </div>
            </td>
            <td width="25%">
                <div class="metric-card success">
                    <div class="metric-label">Rata-rata Capaian</div>
                    <div class="metric-value">{{ $avgAchievement }}%</div>
                    <div class="metric-sub">Seluruh Indikator</div>
                </div>
            </td>
            <td width="25%">
                <div class="metric-card primary">
                    <div class="metric-label">Tercapai (100%)</div>
                    <div class="metric-value">{{ $achievedKpis }}</div>
                    <div class="metric-sub">Memenuhi Target</div>
                </div>
            </td>
            <td width="25%">
                <div class="metric-card warning">
                    <div class="metric-label">Dalam Proses / Perhatian</div>
                    <div class="metric-value">{{ $inProgressKpis + $needAttentionKpis }}</div>
                    <div class="metric-sub">Perlu Tindak Lanjut</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- SECTION I: REKAPITULASI PER KATEGORI -->
    <div class="section-header">I. Rekapitulasi Capaian per Kategori Kinerja</div>
    <table class="data-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="45%">Kategori Indikator</th>
                <th width="15%" class="text-center">Total Target</th>
                <th width="15%" class="text-center">Tercapai</th>
                <th width="20%" class="text-right">Rata-rata Capaian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categoryStats as $idx => $cat)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td style="font-weight: bold; color: #111827;">{{ $cat['name'] }}</td>
                    <td class="text-center">{{ $cat['total'] }} Indikator</td>
                    <td class="text-center" style="font-weight: bold; color: #047857;">{{ $cat['achieved'] }} / {{ $cat['total'] }}</td>
                    <td class="text-right" style="font-weight: bold; color: #194f2b;">{{ $cat['avgPct'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="color: #9ca3af; padding: 12px;">Belum ada kategori indikator pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- SECTION II: RINCIAN CAPAIAN SELURUH INDIKATOR -->
    <div class="section-header">II. Rincian Capaian Seluruh Indikator Kinerja SPI</div>
    <table class="data-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="32%">Indikator Kinerja</th>
                <th width="18%">Kategori</th>
                <th width="12%" class="text-center">Target</th>
                <th width="12%" class="text-center">Realisasi</th>
                <th width="10%" class="text-center">Capaian</th>
                <th width="12%" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kpis as $kpi)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        <div style="font-weight: bold; color: #111827;">{{ $kpi->title }}</div>
                        @if($kpi->notes)
                            <div style="font-size: 7.5pt; color: #6b7280; margin-top: 2px;">
                                <em>Catatan: {{ $kpi->notes }}</em>
                            </div>
                        @endif
                    </td>
                    <td style="color: #4b5563;">{{ $kpi->category }}</td>
                    <td class="text-center" style="white-space: nowrap;">{{ $kpi->target_value }} {{ $kpi->unit }}</td>
                    <td class="text-center" style="white-space: nowrap; font-weight: bold;">{{ $kpi->realization_value }} {{ $kpi->unit }}</td>
                    <td class="text-center" style="font-weight: bold; color: #194f2b;">{{ $kpi->achievement_percentage }}%</td>
                    <td class="text-center">
                        @if($kpi->status === 'Tercapai')
                            <span class="badge badge-success">Tercapai</span>
                        @elseif($kpi->status === 'Dalam Proses')
                            <span class="badge badge-progress">Dalam Proses</span>
                        @elseif($kpi->status === 'Perlu Perhatian')
                            <span class="badge badge-warning">Perhatian</span>
                        @else
                            <span class="badge badge-danger">Belum Capai</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color: #9ca3af; padding: 16px;">Belum ada target indikator kinerja yang tercatat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- SIGNATURE SECTION -->
    <table class="signature-table">
        <tr>
            <td class="signature-cell" style="width: 50%;">
                <!-- Blank for spacing -->
            </td>
            <td class="signature-cell" style="width: 50%;">
                <div>Pekanbaru, {{ now()->locale('id')->isoFormat('D MMMM Y') }}</div>
                <div style="font-weight: bold; margin-top: 3px; color: #194f2b;">Kepala Satuan Pengawasan Intern (SPI)</div>
                <div style="font-weight: bold; color: #111827;">PT Bumi Siak Pusako</div>
                <div style="height: 60px;"></div>
                <div style="font-weight: bold; text-decoration: underline; color: #111827;">Manager SPI</div>
                <div style="font-size: 8.5pt; color: #4b5563;">NIP / Jabatan Resmi</div>
            </td>
        </tr>
    </table>

</body>
</html>

