<?php

namespace App\Libraries;

/**
 * Generates a multi-page A4 PDF document for SI-KEMA LPJ directly from database records.
 */
final class LpjPdfGenerator
{
    /**
     * @param array{
     *   pengajuan: array<string, mixed>,
     *   lpj: array<string, mixed>,
     *   rab: ?array<string, mixed>,
     *   dana: ?array<string, mixed>,
     *   sk: ?array<string, mixed>,
     *   nodin: ?array<string, mixed>,
     *   realisasi: list<array<string, mixed>>,
     *   documents: list<array<string, mixed>>,
     *   verifikator: string
     * } $data
     */
    public static function buildPdf(array $data): string
    {
        $p      = $data['pengajuan'];
        $lpj    = $data['lpj'];
        $rab    = $data['rab'] ?? null;
        $dana   = $data['dana'] ?? null;
        $sk     = $data['sk'] ?? null;
        $nodin  = $data['nodin'] ?? null;
        $items  = $data['realisasi'] ?? [];
        $docs   = $data['documents'] ?? [];
        $verif  = $data['verifikator'] ?? '-';

        $totalRab       = (float) ($rab['total_anggaran'] ?? 0);
        $nominalCair    = (float) ($dana['nominal'] ?? 0);
        $totalRealisasi = (float) ($lpj['total_realisasi'] ?? 0);
        $basisDana      = $nominalCair > 0 ? $nominalCair : $totalRab;
        $sisaDana       = $basisDana - $totalRealisasi;

        $lines = [];
        $lines[] = 'UNIVERSITAS ISLAM NEGERI SUNAN AMPEL SURABAYA';
        $lines[] = 'SISTEM INFORMASI KEGIATAN MAHASISWA (SI-KEMA)';
        $lines[] = str_repeat('=', 74);
        $lines[] = 'LAPORAN PERTANGGUNGJAWABAN (LPJ) KEGIATAN';
        $lines[] = 'Kode Pengajuan : ' . ($p['kode_pengajuan'] ?? '-');
        $lines[] = 'Status LPJ     : ' . ($lpj['status_verifikasi'] ?? 'Draft') . ' (Versi ' . (int) ($lpj['versi_revisi'] ?? 1) . ')';
        $lines[] = str_repeat('-', 74);
        $lines[] = '';

        $lines[] = 'A. IDENTITAS KEGIATAN';
        self::addWrapped($lines, 'Nama Kegiatan      : ' . ($p['nama_kegiatan'] ?? '-'));
        self::addWrapped($lines, 'Organisasi         : ' . ($p['nama_organisasi'] ?? '-') . ' (' . ($p['jenis_organisasi'] ?? '-') . ')');
        self::addWrapped($lines, 'Tanggal Rencana    : ' . ($p['tanggal_kegiatan'] ?? '-'));
        self::addWrapped($lines, 'Tanggal Pelaksanaan: ' . ($lpj['tanggal_pelaksanaan'] ?: ($p['tanggal_kegiatan'] ?? '-')));
        self::addWrapped($lines, 'Lokasi Pelaksanaan : ' . ($lpj['lokasi_pelaksanaan'] ?: ($p['lokasi_kegiatan'] ?: '-')));
        self::addWrapped($lines, 'Peserta Hadir      : ' . ($lpj['jumlah_peserta_hadir'] ?? $p['estimasi_peserta'] ?? '-') . ' orang (Rencana: ' . ($p['estimasi_peserta'] ?? '-') . ')');
        self::addWrapped($lines, 'Ketua Pelaksana    : ' . ($lpj['ketua_pelaksana'] ?: ($p['nama_pengaju'] ?? '-')));
        self::addWrapped($lines, 'Bendahara          : ' . ($lpj['bendahara'] ?: '-'));
        self::addWrapped($lines, 'Nomor SK           : ' . ($sk['nomor_dokumen'] ?? 'Belum/Tidak ada'));
        self::addWrapped($lines, 'Nomor Nota Dinas   : ' . ($nodin['nomor_dokumen'] ?? 'Tidak ada'));
        self::addWrapped($lines, 'Verifikator LPJ    : ' . $verif);
        $lines[] = '';

        $lines[] = 'B. LAPORAN PELAKSANAAN & CAPAIAN KEGIATAN';
        self::addWrapped($lines, $lpj['ringkasan_pelaksanaan'] ?: ($p['deskripsi_konsep'] ?? '-'));
        $lines[] = '';

        if (!empty($lpj['realisasi_susunan_acara'])) {
            $lines[] = 'C. REALISASI SUSUNAN ACARA';
            foreach (preg_split('/\r\n|\r|\n/', (string) $lpj['realisasi_susunan_acara']) as $rowLine) {
                self::addWrapped($lines, $rowLine);
            }
            $lines[] = '';
        }

        if (!empty($lpj['kendala_evaluasi'])) {
            $lines[] = 'D. EVALUASI & KENDALA PELAKSANAAN';
            foreach (preg_split('/\r\n|\r|\n/', (string) $lpj['kendala_evaluasi']) as $rowLine) {
                self::addWrapped($lines, $rowLine);
            }
            $lines[] = '';
        }

        $lines[] = 'E. LAPORAN REALISASI ANGGARAN';
        $lines[] = 'Total RAB Disetujui   : Rp ' . number_format($totalRab, 0, ',', '.');
        $lines[] = 'Nominal Dana Cair     : Rp ' . number_format($nominalCair, 0, ',', '.') . (!empty($dana['tanggal_pencairan']) ? ' (Tgl: ' . $dana['tanggal_pencairan'] . ')' : '');
        $lines[] = 'Total Realisasi Biaya : Rp ' . number_format($totalRealisasi, 0, ',', '.');
        $lines[] = 'Sisa / Selisih Dana   : Rp ' . number_format($sisaDana, 0, ',', '.');
        $lines[] = '';

        if (!empty($items)) {
            $lines[] = 'Rincian Pengeluaran:';
            foreach ($items as $idx => $item) {
                $no   = $idx + 1;
                $rabV = number_format((float) ($item['anggaran_rab'] ?? 0), 0, ',', '.');
                $realV = number_format((float) ($item['realisasi_biaya'] ?? 0), 0, ',', '.');
                $ket  = !empty($item['keterangan']) ? ' [' . $item['keterangan'] . ']' : '';
                self::addWrapped($lines, "{$no}. {$item['uraian_pengeluaran']} | RAB: Rp {$rabV} | Realisasi: Rp {$realV}{$ket}");
            }
            $lines[] = '';
        }

        if (!empty($docs)) {
            $lines[] = 'F. DAFTAR DOKUMENTASI & BUKTI PENDUKUNG';
            foreach ($docs as $idx => $doc) {
                $no = $idx + 1;
                self::addWrapped($lines, "{$no}. {$doc['nama_file']} (" . number_format((float) ($doc['ukuran_kb'] ?? 0), 1) . ' KB)');
            }
            $lines[] = '';
        }

        if (!empty($lpj['catatan_penutup'])) {
            $lines[] = 'G. PENUTUP';
            self::addWrapped($lines, (string) $lpj['catatan_penutup']);
            $lines[] = '';
        }

        $lines[] = str_repeat('-', 74);
        $lines[] = 'Dicetak dari SI-KEMA UINSA pada ' . date('d-m-Y H:i:s');

        return self::renderPages($lines);
    }

    /**
     * @param list<string> $lines
     */
    private static function addWrapped(array &$lines, string $text, int $width = 76): void
    {
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', str_replace(["\r", "\n"], ' ', $text)) ?? '';
        $wrapped = wordwrap(trim($clean), $width, "\n", true);
        foreach (explode("\n", $wrapped) as $line) {
            $lines[] = $line;
        }
    }

    /**
     * @param list<string> $lines
     */
    private static function renderPages(array $lines): string
    {
        $linesPerPage = 48;
        $pages        = array_chunk($lines, $linesPerPage);
        if (empty($pages)) {
            $pages = [['']];
        }

        // Object layout:
        // 1: Catalog, 2: Pages, 3: Font, then per page: (pageObj, contentObj)
        $pageCount  = count($pages);
        $pageObjIds = [];
        $objects    = [];

        $objects[1] = ''; // placeholder
        $objects[2] = ''; // placeholder
        $objects[3] = "3 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";

        $nextId = 4;
        foreach ($pages as $pageLines) {
            $pageId    = $nextId++;
            $contentId = $nextId++;
            $pageObjIds[] = $pageId;

            $stream = "BT\n/F1 10 Tf\n45 785 Td\n15 TL\n";
            foreach ($pageLines as $idx => $line) {
                $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $stream .= $idx === 0 ? "({$safe}) Tj\n" : "T* ({$safe}) Tj\n";
            }
            $stream .= "ET\n";

            $objects[$pageId] = "{$pageId} 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >> endobj\n";
            $objects[$contentId] = "{$contentId} 0 obj << /Length " . strlen($stream) . " >> stream\n{$stream}endstream\nendobj\n";
        }

        $kids = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageObjIds));
        $objects[1] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";
        $objects[2] = "2 0 obj << /Type /Pages /Kids [{$kids}] /Count {$pageCount} >> endobj\n";
        ksort($objects);

        $pdf     = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
