<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/staff_remaining.php';
remaining_post(['staff', 'admin']);

remaining_run('staff/pengembalian.php', function (PDO $pdo): string {
    $id = remaining_id();
    $decision = remaining_input('decision');
    if (!in_array($decision, ['paid', 'waived'], true)) {
        throw new DomainException('Keputusan klaim tidak valid.');
    }

    // Periksa ulang role aktual, bukan hanya role pada session.
    $actor = $pdo->prepare('SELECT role, is_active FROM users WHERE id = ? FOR UPDATE');
    $actor->execute([current_user()['id']]);
    $account = $actor->fetch(PDO::FETCH_ASSOC);
    if (!$account || !(int) $account['is_active'] || !in_array($account['role'], ['staff', 'admin'], true)) {
        throw new DomainException('Akses ditolak.');
    }
    if ($decision === 'waived' && $account['role'] !== 'admin') {
        throw new DomainException('Hanya Admin yang dapat membebaskan klaim.');
    }

    $stmt = $pdo->prepare('SELECT id, return_id, equipment_id, compensation_status, replacement_amount, resolved_at FROM damage_reports WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $claim = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$claim) {
        throw new DomainException('Klaim tidak ditemukan.');
    }
    if ($claim['compensation_status'] !== 'pending' || $claim['resolved_at'] !== null) {
        throw new DomainException('Klaim sudah diselesaikan atau statusnya tidak konsisten.');
    }
    $amount = (string) $claim['replacement_amount'];
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount) || (float) $amount < 0) {
        throw new DomainException('Nominal klaim tidak valid.');
    }
    if ($decision === 'paid' && (float) $amount <= 0) {
        throw new DomainException('Tidak ada nominal tagihan untuk dikonfirmasi. Hubungi Admin.');
    }

    $update = $pdo->prepare("UPDATE damage_reports SET compensation_status = ?, resolved_at = NOW() WHERE id = ? AND compensation_status = 'pending' AND resolved_at IS NULL");
    $update->execute([$decision, $id]);
    if ($update->rowCount() !== 1) {
        throw new DomainException('Klaim gagal diperbarui. Muat ulang halaman.');
    }
    // Konfirmasi manual, tidak memindahkan uang maupun mengubah stok/deposit.
    log_action($pdo, 'compensation.' . $decision, 'damage_reports', $id,
        ['compensation_status' => 'pending', 'replacement_amount' => $amount],
        ['compensation_status' => $decision, 'replacement_amount' => $amount,
         'return_id' => $claim['return_id'], 'equipment_id' => $claim['equipment_id'],
         'settlement_mode' => $decision === 'paid' ? 'manual_payment_confirmation' : 'admin_waiver']);

    return $decision === 'paid' ? 'Pembayaran ganti rugi dicatat sebagai lunas.' : 'Klaim dibebaskan oleh Admin.';
});
