<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Capaian Kinerja (KPI) Komisaris - Tahun {{ $year }}</title>
    <style>
        @page {
            margin: 150px 45px 50px 45px;
            size: A4 portrait;
        }

        body {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -125px;
            left: 0px;
            right: 0px;
            height: 115px;
        }

        footer {
            position: fixed;
            bottom: -32px;
            left: 0px;
            right: 0px;
            height: 25px;
            font-size: 8pt;
            color: #222222;
            border-top: 1px solid #000000;
            padding-top: 4px;
        }

        .title-block {
            text-align: center;
            margin-top: 5px;
            margin-bottom: 16px;
        }

        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .doc-subtitle {
            font-size: 10.5pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 2px;
        }

        .doc-period {
            font-size: 9.5pt;
            color: #000000;
        }

        /* Section Headings */
        .section-header {
            font-size: 10.5pt;
            font-weight: bold;
            color: #000000;
            margin-top: 14px;
            margin-bottom: 6px;
            padding-bottom: 2px;
            border-bottom: 1.5px solid #000000;
        }

        /* Tables */
        .formal-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            font-size: 8.5pt;
            margin-bottom: 14px;
        }

        .formal-table th {
            background-color: #f0f0f0;
            color: #000000;
            font-weight: bold;
            padding: 6px 6px;
            border: 1px solid #000000;
            font-size: 8pt;
            text-transform: uppercase;
        }

        .formal-table td {
            padding: 5px 6px;
            border: 1px solid #000000;
            vertical-align: top;
            color: #000000;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }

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
            color: #000000;
        }
    </style>
</head>
<body>

    <!-- 1. KOP SURAT RESMI (MUNCUL DI SETIAP HALAMAN) -->
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle" style="width: 16%; text-align: left; vertical-align: middle;">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="72" style="height: 72px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="width: 68%; text-align: center; vertical-align: middle;">
                    <span style="font-size: 13.5pt; font-weight: bold; white-space: nowrap; color: #000000; letter-spacing: 0.2px;">KOMISARIS</span>
                    <div style="font-size: 11pt; font-weight: bold; color: #000000; margin-top: 1px;">PT BUMI SIAK PUSAKO</div>
                    <div style="font-size: 9pt; font-weight: normal; line-height: 1.35; margin-top: 2px; color: #000000;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395, Pekanbaru 28116<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765 | Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="width: 16%; text-align: right; vertical-align: middle;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="82" style="height: 82px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #000000; margin-top: 7px; margin-bottom: 0;">
    </header>

    <!-- FOOTER RESMI -->
    <footer>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="60%" align="left">
                    Sistem Integrasi Komisaris PT BSP | Dokumen Resmi Eksekutif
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
        <div class="doc-subtitle">Komisaris &amp; Komite Audit PT Bumi Siak Pusako</div>
        <div class="doc-period">Periode Evaluasi: Tahun Kalender {{ $year }}</div>
    </div>

    <!-- METRICS OVERVIEW (TABEL FORMAL MONOKROMATIK) -->
    <table class="formal-table" cellpadding="0" cellspacing="0" style="margin-bottom: 16px;">
        <thead>
            <tr>
                <th width="25%" class="text-center" style="font-size: 8.5pt;">TOTAL INDIKATOR</th>
                <th width="25%" class="text-center" style="font-size: 8.5pt;">RATA-RATA CAPAIAN</th>
                <th width="25%" class="text-center" style="font-size: 8.5pt;">TERCAPAI (100%)</th>
                <th width="25%" class="text-center" style="font-size: 8.5pt;">DALAM PROSES / PERHATIAN</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="padding: 10px 4px;">
                    <div style="font-size: 15pt; font-weight: bold; color: #000000;">{{ $totalKpis }}</div>
                    <div style="font-size: 7.5pt; color: #333333; margin-top: 2px;">Target Ditetapkan</div>
                </td>
                <td class="text-center" style="padding: 10px 4px;">
                    <div style="font-size: 15pt; font-weight: bold; color: #000000;">{{ $avgAchievement }}%</div>
                    <div style="font-size: 7.5pt; color: #333333; margin-top: 2px;">Seluruh Indikator</div>
                </td>
                <td class="text-center" style="padding: 10px 4px;">
                    <div style="font-size: 15pt; font-weight: bold; color: #000000;">{{ $achievedKpis }}</div>
                    <div style="font-size: 7.5pt; color: #333333; margin-top: 2px;">Memenuhi Target</div>
                </td>
                <td class="text-center" style="padding: 10px 4px;">
                    <div style="font-size: 15pt; font-weight: bold; color: #000000;">{{ $inProgressKpis + $needAttentionKpis }}</div>
                    <div style="font-size: 7.5pt; color: #333333; margin-top: 2px;">Perlu Tindak Lanjut</div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- SECTION I: REKAPITULASI PER KATEGORI -->
    <div class="section-header">I. Rekapitulasi Capaian per Kategori Kinerja</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="47%">Kategori Indikator</th>
                <th width="16%" class="text-center">Total Target</th>
                <th width="16%" class="text-center">Tercapai</th>
                <th width="16%" class="text-right">Rata-rata Capaian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categoryStats as $idx => $cat)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td style="font-weight: bold; color: #000000;">{{ $cat['name'] }}</td>
                    <td class="text-center">{{ $cat['total'] }} Indikator</td>
                    <td class="text-center" style="font-weight: bold; color: #000000;">{{ $cat['achieved'] }} / {{ $cat['total'] }}</td>
                    <td class="text-right" style="font-weight: bold; color: #000000;">{{ $cat['avgPct'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="color: #444444; padding: 12px; font-style: italic;">Belum ada kategori indikator pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- SECTION II: RINCIAN CAPAIAN SELURUH INDIKATOR -->
    <div class="section-header">II. Rincian Capaian Seluruh Indikator Kinerja (KPI)</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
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
                        <div style="font-weight: bold; color: #000000;">{{ $kpi->title }}</div>
                        @if($kpi->notes)
                            <div style="font-size: 7.5pt; color: #444444; margin-top: 2px;">
                                <em>Catatan: {{ $kpi->notes }}</em>
                            </div>
                        @endif
                    </td>
                    <td style="color: #000000;">{{ $kpi->category }}</td>
                    <td class="text-center" style="white-space: nowrap; color: #000000;">
                        {{ $kpi->target_value }} {{ $kpi->unit }}
                    </td>
                    <td class="text-center" style="white-space: nowrap; font-weight: bold; color: #000000;">
                        {{ $kpi->realization_value }} {{ $kpi->unit }}
                    </td>
                    <td class="text-center" style="font-weight: bold; color: #000000;">
                        {{ $kpi->achievement_percentage }}%
                    </td>
                    <td class="text-center" style="font-weight: bold; color: #000000;">
                        {{ $kpi->status }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color: #444444; padding: 16px; font-style: italic;">Belum ada target indikator kinerja yang tercatat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- SIGNATURE SECTION (RESMI & FORMAL) -->
    <div style="page-break-inside: avoid; margin-top: 20px;">
        <table class="signature-table">
            <tr>
                <td class="signature-cell" style="width: 50%;">
                    <!-- Spacer -->
                </td>
                <td class="signature-cell" style="width: 50%;">
                    <div>Pekanbaru, {{ now()->locale('id')->isoFormat('D MMMM Y') }}</div>
                    <div style="font-weight: bold; margin-top: 3px; color: #000000;">{{ $signerTitle ?? 'Komisaris' }}</div>
                    <div style="font-weight: bold; color: #000000;">PT Bumi Siak Pusako</div>
                    <div style="height: 60px;"></div>
                    <div style="font-weight: bold; text-decoration: underline; color: #000000;">{{ $printedBy ?? 'Komisaris PT Bumi Siak Pusako' }}</div>
                    <div style="font-size: 8.5pt; color: #222222;">{{ $signerTitle ?? 'Komisaris' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- NOMOR HALAMAN RESMI -->
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $font = $fontMetrics->get_font("sans-serif", "normal");
            $size = 8.5;
            $color = array(0.2, 0.2, 0.2);
            $pdf->page_text(495, 810, $text, $font, $size, $color);
        }
    </script>
</body>
</html>