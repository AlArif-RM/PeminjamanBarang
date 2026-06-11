<?php
// config/auto_expired.php
// ─────────────────────────────────────────────────────────────────────────────
// PERBAIKAN N+1:
//   Versi lama: 1 SELECT + foreach booking → UPDATE + SELECT detail + foreach detail → UPDATE alat + INSERT log
//               = O(N * M) query (N booking, M alat per booking) → ratusan query
//   Versi baru: 1 JOIN query untuk ambil semua, kelompokkan di PHP,
//               lalu 3 bulk query (UPDATE IN, UPDATE IN, batch INSERT)
//               = total 4 query regardless berapa banyak data yang kadaluarsa
// ─────────────────────────────────────────────────────────────────────────────

// ─── [FUNGSI 1] AUTO EXPIRED BOOKING ─────────────────────────────────────────
function autoExpiredBooking($pdo) {
    $now = new DateTime();

    // [QUERY 1] Ambil semua booking aktif BESERTA detail alatnya dalam 1 JOIN
    // Dulu: 1 query booking + N query detail (N+1 problem)
    $stmt = $pdo->query("
        SELECT b.id_booking, b.id_user, b.waktu_mulai, b.waktu_selesai, b.status,
               db.id_alat
        FROM booking b
        LEFT JOIN detail_booking db ON b.id_booking = db.id_booking
        WHERE b.status IN ('PENDING','DISETUJUI')
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kelompokkan di PHP — tanpa query tambahan
    $bookingMap = [];
    foreach ($rows as $row) {
        $id = $row['id_booking'];
        if (!isset($bookingMap[$id])) {
            $bookingMap[$id] = [
                'id_booking'    => $row['id_booking'],
                'id_user'       => $row['id_user'],
                'waktu_mulai'   => $row['waktu_mulai'],
                'waktu_selesai' => $row['waktu_selesai'],
                'id_alat_list'=> [],
            ];
        }
        if ($row['id_alat'] !== null) {
            $bookingMap[$id]['id_alat_list'][] = $row['id_alat'];
        }
    }

    if (empty($bookingMap)) return;

    // Tentukan mana yang expired — hanya kalkulasi PHP, tanpa query
    $expiredIds = [];
    $alatIds  = [];
    $logInserts = [];

    foreach ($bookingMap as $b) {
        $mulai   = new DateTime($b['waktu_mulai']);
        $selesai = new DateTime($b['waktu_selesai']);
        $durasi  = (int)$mulai->diff($selesai)->days;

        // Logika batas expired:
        // < 2 hari → expired saat waktu_selesai
        // >= 2 hari → expired 2 hari setelah waktu_mulai
        if ($durasi < 2) {
            $batas = clone $selesai;
        } else {
            $batas = clone $mulai;
            $batas->modify('+2 days');
        }

        if ($now >= $batas) {
            $expiredIds[] = (int)$b['id_booking'];
            foreach ($b['id_alat_list'] as $idAlat) {
                $alatIds[] = (int)$idAlat;
            }
            $logInserts[] = [
                'id'      => (int)$b['id_booking'],
                'user'    => (int)$b['id_user'],
                'catatan' => 'Auto-expired sistem: batas ' . $batas->format('d M Y H:i'),
            ];
        }
    }

    if (empty($expiredIds)) return;

    // [QUERY 2] Bulk UPDATE booking — 1 query untuk semua
    $ph = implode(',', array_fill(0, count($expiredIds), '?'));
    $pdo->prepare("UPDATE booking SET status='EXPIRED' WHERE id_booking IN ($ph)")
        ->execute($expiredIds);

    // [QUERY 3] Bulk UPDATE alat — 1 query untuk semua
    if (!empty($alatIds)) {
        $uniq = array_unique($alatIds);
        $ph2  = implode(',', array_fill(0, count($uniq), '?'));
        $pdo->prepare("UPDATE alat SET status='tersedia' WHERE id_alat IN ($ph2) AND status='dibooking'")
            ->execute($uniq);
    }

    // [QUERY 4] Batch INSERT log — 1 query untuk semua
    if (!empty($logInserts)) {
        try {
            $vals   = implode(',', array_fill(0, count($logInserts), '(?,?,?,?)'));
            $params = [];
            foreach ($logInserts as $lg) {
                array_push($params, $lg['id'], 'EXPIRED', $lg['user'], $lg['catatan']);
            }
            $pdo->prepare("INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan) VALUES $vals")
                ->execute($params);
        } catch (Exception $e) {
            // Abaikan jika kolom enum tidak support 'EXPIRED'
        }
    }
}

// ─── [FUNGSI 2] AUTO EXPIRED PEMINJAMAN (30 MENIT) ───────────────────────────
function autoExpiredPeminjaman($pdo) {
    $now      = new DateTime();
    $batasStr = (clone $now)->modify('-30 minutes')->format('Y-m-d H:i:s');

    // [QUERY 1] Ambil semua peminjaman PENDING kadaluarsa + detail alatnya (1 JOIN)
    // Dulu: 1 query + N query detail per peminjaman (N+1 problem)
    $stmt = $pdo->prepare("
        SELECT p.id_peminjaman, p.id_user, p.waktu_pinjam,
               dp.id_alat
        FROM peminjaman p
        LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
        WHERE p.status = 'PENDING'
          AND p.waktu_pinjam <= ?
    ");
    $stmt->execute([$batasStr]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kelompokkan di PHP
    $pinjamMap = [];
    foreach ($rows as $row) {
        $id = $row['id_peminjaman'];
        if (!isset($pinjamMap[$id])) {
            $pinjamMap[$id] = [
                'id_peminjaman' => $row['id_peminjaman'],
                'id_user'       => $row['id_user'],
                'waktu_pinjam'  => $row['waktu_pinjam'],
                'id_alat_list'=> [],
            ];
        }
        if ($row['id_alat'] !== null) {
            $pinjamMap[$id]['id_alat_list'][] = $row['id_alat'];
        }
    }

    if (empty($pinjamMap)) return;

    $expiredIds = [];
    $alatIds  = [];
    $logInserts = [];

    foreach ($pinjamMap as $p) {
        $expiredIds[] = (int)$p['id_peminjaman'];
        foreach ($p['id_alat_list'] as $idAlat) {
            $alatIds[] = (int)$idAlat;
        }

        // Hitung menit lewat untuk catatan log (kalkulasi PHP, tanpa query)
        $waktuPinjam = new DateTime($p['waktu_pinjam']);
        $diff        = $waktuPinjam->diff($now);
        $menitLewat  = $diff->days * 1440 + $diff->h * 60 + $diff->i;

        $logInserts[] = [
            'id'      => (int)$p['id_peminjaman'],
            'user'    => (int)$p['id_user'],
            'catatan' => 'Auto-expired sistem: PENDING selama ' . $menitLewat . ' menit (batas 30 menit)',
        ];
    }

    // [QUERY 2] Bulk UPDATE peminjaman — 1 query
    $ph = implode(',', array_fill(0, count($expiredIds), '?'));
    $pdo->prepare("UPDATE peminjaman SET status='EXPIRED' WHERE id_peminjaman IN ($ph)")
        ->execute($expiredIds);

    // [QUERY 3] Bulk UPDATE alat — 1 query
    if (!empty($alatIds)) {
        $uniq = array_unique($alatIds);
        $ph2  = implode(',', array_fill(0, count($uniq), '?'));
        $pdo->prepare("UPDATE alat SET status='tersedia' WHERE id_alat IN ($ph2) AND status IN ('dipinjam','dibooking')")
            ->execute($uniq);
    }

    // [QUERY 4] Batch INSERT log — 1 query
    if (!empty($logInserts)) {
        try {
            $vals   = implode(',', array_fill(0, count($logInserts), '(?,?,?,?)'));
            $params = [];
            foreach ($logInserts as $lg) {
                array_push($params, $lg['id'], 'EXPIRED', $lg['user'], $lg['catatan']);
            }
            $pdo->prepare("INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan) VALUES $vals")
                ->execute($params);
        } catch (Exception $e) {
            // Abaikan jika log gagal
        }
    }
}
