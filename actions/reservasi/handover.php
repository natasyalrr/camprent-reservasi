<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/staff_remaining.php';

remaining_post(['staff', 'admin']);

$back = staff_reservation_detail_back();

remaining_run($back, function (PDO $pdo): string {

    $id = remaining_id();
    $decision = remaining_input('decision');

    if (!in_array($decision, ['generate', 'handover'], true)) {
        throw new DomainException('Aksi pickup tidak valid.');
    }

    $user = current_user();

    // Mengunci booking selama proses transaksi.
    $stmt = $pdo->prepare(
        'SELECT * FROM bookings
         WHERE id = ? FOR UPDATE'
    );

    $stmt->execute([$id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        throw new DomainException(
            'Reservasi tidak ditemukan.'
        );
    }

    if ($booking['booking_status'] !== 'confirmed') {
        throw new DomainException(
            'Hanya reservasi confirmed yang dapat diproses.'
        );
    }

    if ($booking['payment_status'] !== 'paid') {
        throw new DomainException(
            'Pembayaran belum lunas.'
        );
    }

    // Memastikan tidak ada pembatalan aktif.
    $stmt = $pdo->prepare(
        "SELECT id FROM cancellations
         WHERE booking_id = ?
         AND status IN ('pending', 'approved')
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    if ($stmt->fetch()) {
        throw new DomainException(
            'Reservasi memiliki pengajuan pembatalan aktif.'
        );
    }

    // Mengambil data pickup yang sudah tersedia.
    $stmt = $pdo->prepare(
        'SELECT * FROM pickup_records
         WHERE booking_id = ? FOR UPDATE'
    );

    $stmt->execute([$id]);
    $records = $stmt->fetchAll();

    if (count($records) > 1) {
        throw new DomainException(
            'Ditemukan data pickup ganda.'
        );
    }

    $pickup = $records[0] ?? null;

    if ($pickup &&
        $pickup['pickup_status'] === 'handed_over') {
        throw new DomainException(
            'Alat sudah diserahkan sebelumnya.'
        );
    }

    // Membuat kode pickup untuk booking lama
    // yang belum memiliki pickup record.
    if ($decision === 'generate') {
        if ($booking['end_date'] < date('Y-m-d')) {
            throw new DomainException('Jadwal sewa telah berakhir. Kode baru tidak dapat dibuat.');
        }

        if ($pickup) {
            throw new DomainException(
                'Kode pickup sudah tersedia.'
            );
        }

        $code = 'PU-' . strtoupper(
            bin2hex(random_bytes(16))
        );

        $stmt = $pdo->prepare(
            "INSERT INTO pickup_records (
                booking_id,
                pickup_code,
                pickup_status,
                checklist_confirmed,
                notes
            ) VALUES (?, ?, 'pending', 0, ?)"
        );

        $stmt->execute([
            $id,
            $code,
            'Kode pickup dibuat oleh petugas.'
        ]);

        $pickupId = (int) $pdo->lastInsertId();

        log_action(
            $pdo,
            'pickup.generate',
            'pickup_records',
            $pickupId,
            [],
            [
                'booking_id' => $id,
                'pickup_status' => 'pending'
            ]
        );

        return 'Kode pickup berhasil dibuat.';
    }

    // Validasi serah terima.
    if (!$pickup) {
        throw new DomainException(
            'Kode pickup belum tersedia.'
        );
    }

    if (!in_array(
        $pickup['pickup_status'],
        ['pending', 'verified'],
        true
    )) {
        throw new DomainException(
            'Status pickup tidak valid.'
        );
    }

    $code = strtoupper(
        remaining_input('pickup_code')
    );

    if ($code === '' ||
        !hash_equals($pickup['pickup_code'], $code)) {
        throw new DomainException(
            'Kode pengambilan tidak sesuai.'
        );
    }

    if (remaining_input('checklist_confirmed') !== '1') {
        throw new DomainException(
            'Checklist alat wajib dikonfirmasi.'
        );
    }

    // Serah terima hanya dalam periode sewa.
    $today = date('Y-m-d');

    if ($today < $booking['start_date'] ||
        $today > $booking['end_date']) {
        throw new DomainException(
            'Tanggal pengambilan di luar jadwal sewa.'
        );
    }

    $note = remaining_input('note');

    if (strlen($note) > 1000) {
        throw new DomainException(
            'Catatan maksimal 1000 karakter.'
        );
    }

    $notes = trim(
        (string) ($pickup['notes'] ?? '') .
        "\nSerah terima: " . $note
    );

    // Menyimpan serah terima alat.
    $stmt = $pdo->prepare(
        "UPDATE pickup_records
         SET pickup_status = 'handed_over',
             picked_up_at = NOW(),
             verified_by = ?,
             checklist_confirmed = 1,
             notes = ?
         WHERE id = ?"
    );

    $stmt->execute([
        $user['id'],
        $notes,
        $pickup['id']
    ]);

    // Memperbarui status booking.
    $stmt = $pdo->prepare(
        "UPDATE bookings
         SET booking_status = 'rented'
         WHERE id = ?
         AND booking_status = 'confirmed'"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() !== 1) {
        throw new DomainException(
            'Status reservasi gagal diperbarui.'
        );
    }

    // Audit aktivitas petugas.
    log_action(
        $pdo,
        'pickup.handover',
        'pickup_records',
        (int) $pickup['id'],
        [
            'pickup_status' => $pickup['pickup_status']
        ],
        [
            'pickup_status' => 'handed_over',
            'verified_by' => $user['id'],
            'checklist_confirmed' => 1
        ]
    );

    log_action(
        $pdo,
        'booking.handover',
        'bookings',
        $id,
        [
            'booking_status' => 'confirmed'
        ],
        [
            'booking_status' => 'rented'
        ]
    );

    return 'Serah terima berhasil. Status reservasi menjadi Sedang Disewa.';
});
