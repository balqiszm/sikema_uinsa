<?php
/**
 * Live HTTP Cross-Role Integration Check:
 * Pengaju (HIMA) -> Prodi approves -> Pengaju sees Fakultas/Akademik -> Fakultas approves -> Pengaju sees Disetujui/Pelaksanaan
 * + UKM Univ -> Wakil Rektor route verification
 */
$base = 'http://localhost:8080';
$cookieFile = __DIR__ . '/e2e_role_cookie.txt';
@unlink($cookieFile);

function req(string $url, ?array $post = null): array {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_RESOLVE        => ['localhost:8080:127.0.0.1'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hdrSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $eff = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return ['code' => $code, 'body' => substr((string)$raw, $hdrSize), 'url' => $eff];
}

function csrfFrom(string $html): array {
    if (preg_match('/name="(csrf_[^"]+)"\s+value="([^"]+)"/', $html, $m)) return [$m[1], $m[2]];
    return ['csrf_test_name', ''];
}

function loginUser(string $base, string $u, string $p): bool {
    $g = req($base . '/login');
    [$cn, $cv] = csrfFrom($g['body']);
    $r = req($base . '/login/proses', [$cn => $cv, 'username_email' => $u, 'password' => $p]);
    return $r['code'] === 200 && strpos($r['url'], '/login') === false;
}

$db = new mysqli('localhost', 'root', '', 'sikema_uinsa');
$db->query("DELETE FROM pengajuan_kegiatan WHERE kode_pengajuan LIKE 'PRP-INT-%' OR kode_pengajuan LIKE 'PRP-UNIV-%'");

$kode = 'PRP-INT-' . time();
$db->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
    VALUES (1, 1, '$kode', 'Uji Integrasi Role HIMA', '2026-12-28', 'Aula', 'Uji integrasi', 'Diajukan', 'Prodi', NOW(), NOW())");
$idPk = (int) $db->insert_id;

// Find a UKM/DEMA Universitas user (jenis_organisasi = 'UKM/DEMA Universitas' or similar)
$univOrg = $db->query("SELECT o.id_organisasi, o.jenis_organisasi, p.id_pengguna, p.username_email FROM organisasi o JOIN pengguna p ON p.id_organisasi = o.id_organisasi WHERE o.jenis_organisasi LIKE '%Univ%' AND p.id_role = 1 LIMIT 1")->fetch_assoc();
$idOrgUniv = (int) ($univOrg['id_organisasi'] ?? 3);
$idUserUniv = (int) ($univOrg['id_pengguna'] ?? 3);
$emailUniv = $univOrg['username_email'] ?? 'citra@demo.uinsa.ac.id';

$kodeUniv = 'PRP-UNIV-' . time();
$db->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
    VALUES ($idOrgUniv, $idUserUniv, '$kodeUniv', 'Uji Jalur UKM Univ', '2026-12-29', 'GSG', 'Uji UKM Univ', 'Diajukan', 'Fakultas/Akademik', NOW(), NOW())");
$idPkUniv = (int) $db->insert_id;

try {
    // 1. Prodi login & approve HIMA proposal
    loginUser($base, 'prodi@demo.uinsa.ac.id', 'pemeriksa123');
    $prodiDetail = req($base . '/pemeriksa/proposal/' . $idPk);
    [$cn, $cv] = csrfFrom($prodiDetail['body']);
    req($base . '/pemeriksa/proposal/' . $idPk . '/keputusan', [
        $cn         => $cv,
        'keputusan' => 'Setuju',
        'catatan'   => 'Disetujui Prodi (E2E)',
    ]);
    req($base . '/logout');

    // 2. Pengaju Alya cek detail tracking setelah keputusan Prodi
    loginUser($base, 'alya@demo.uinsa.ac.id', 'pengaju123');
    $alyaAfterProdi = req($base . '/pengaju/kegiatan/detail/' . $idPk);
    $rowAfterProdi  = $db->query("SELECT status_pengajuan, tahap_saat_ini FROM pengajuan_kegiatan WHERE id_pengajuan = $idPk")->fetch_assoc();
    req($base . '/logout');

    // 3. Fakultas/Akademik approve -> Pengaju harus melihat Disetujui & Pelaksanaan + muncul di LPJ
    loginUser($base, 'fakultas@demo.uinsa.ac.id', 'pemeriksa123');
    $fakDetail = req($base . '/pemeriksa/proposal/' . $idPk);
    [$cn, $cv] = csrfFrom($fakDetail['body']);
    req($base . '/pemeriksa/proposal/' . $idPk . '/keputusan', [
        $cn         => $cv,
        'keputusan' => 'Setuju',
        'catatan'   => 'Disetujui Fakultas (E2E)',
    ]);
    req($base . '/logout');

    loginUser($base, 'alya@demo.uinsa.ac.id', 'pengaju123');
    $alyaFinal = req($base . '/pengaju/kegiatan/detail/' . $idPk);
    $alyaLpj   = req($base . '/pengaju/lpj');
    $rowFinal  = $db->query("SELECT status_pengajuan, tahap_saat_ini FROM pengajuan_kegiatan WHERE id_pengajuan = $idPk")->fetch_assoc();
    req($base . '/logout');

    // 4. UKM Univ (emailUniv) cek jalur pemeriksa memuat Wakil Rektor, dan Warek bisa melihat tugas tersebut setelah Fakultas approve
    loginUser($base, $emailUniv, 'pengaju123');
    $univDet = req($base . '/pengaju/kegiatan/detail/' . $idPkUniv);
    req($base . '/logout');

    loginUser($base, 'fakultas@demo.uinsa.ac.id', 'pemeriksa123');
    $fakUniv = req($base . '/pemeriksa/proposal/' . $idPkUniv);
    [$cn, $cv] = csrfFrom($fakUniv['body']);
    req($base . '/pemeriksa/proposal/' . $idPkUniv . '/keputusan', [
        $cn         => $cv,
        'keputusan' => 'Setuju',
        'catatan'   => 'Lanjut ke Warek (E2E)',
    ]);
    req($base . '/logout');

    $rowUnivAfterFak = $db->query("SELECT status_pengajuan, tahap_saat_ini FROM pengajuan_kegiatan WHERE id_pengajuan = $idPkUniv")->fetch_assoc();

    loginUser($base, 'warek@demo.uinsa.ac.id', 'pemeriksa123');
    $warekTask = req($base . '/pemeriksa/proposal/' . $idPkUniv);
    req($base . '/logout');

    echo json_encode([
        'hima_after_prodi'          => $rowAfterProdi,
        'alya_sees_fakultas_stage'  => strpos($alyaAfterProdi['body'], 'Fakultas/Akademik') !== false,
        'hima_after_fakultas'       => $rowFinal,
        'alya_sees_lpj_ready'       => strpos($alyaLpj['body'], $kode) !== false && strpos($alyaFinal['body'], 'Lanjut ke LPJ') !== false,
        'univ_org'                  => $univOrg['jenis_organisasi'] ?? '-',
        'ukm_univ_sees_warek'       => strpos($univDet['body'], 'Wakil Rektor') !== false,
        'ukm_univ_after_fakultas'   => $rowUnivAfterFak,
        'warek_can_open_proposal'   => $warekTask['code'] === 200 && strpos($warekTask['body'], $kodeUniv) !== false,
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} finally {
    $db->query("DELETE FROM riwayat_status WHERE id_pengajuan IN ($idPk, $idPkUniv)");
    $db->query("DELETE FROM keputusan WHERE id_pengajuan IN ($idPk, $idPkUniv)");
    $db->query("DELETE FROM notifikasi WHERE id_pengajuan IN ($idPk, $idPkUniv)");
    $db->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan IN ($idPk, $idPkUniv)");
    @unlink($cookieFile);
}
