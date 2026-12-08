<?php
/** Pure rules tests, not a database integration test. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../includes/payment_validation.php';
date_default_timezone_set('Asia/Jakarta');
$booking = ['booking_status'=>'confirmed','payment_status'=>'pending','end_date'=>date('Y-m-d'),'total_amount'=>'176000.00'];
$payment = ['payment_method'=>'dummy','payment_status'=>'pending','amount'=>'176000.00','notes'=>'Catatan lama'];
$t1 = str_repeat('a', 32); $t2 = str_repeat('b', 32);
$submitted = $payment; $submitted['notes'] = dummy_payment_note($payment,'submitted','qris',$t1);
$rejected = $submitted; $rejected['notes'] = dummy_payment_note($submitted,'rejected','qris',$t1);
$resubmitted = $rejected; $resubmitted['notes'] = dummy_payment_note($rejected,'submitted','transfer',$t2);
$approved = $resubmitted; $approved['notes'] = dummy_payment_note($resubmitted,'approved','transfer',$t2); $approved['payment_status']='paid';
$expired = array_replace($booking,['end_date'=>'2000-01-01']);
function rejects(callable $fn): bool { try { $fn(); return false; } catch (DomainException $e) { return true; } }
function allows(callable $fn): bool { try { $fn(); return true; } catch (DomainException $e) { return false; } }
$cases = [
    'Legacy pending belum konfirmasi'=>dummy_payment_submission($payment) === null,
    'Pengajuan pertama diperbolehkan'=>allows(fn()=>dummy_payment_require_new_submission($payment)),
    'Metode QRIS tersimpan'=>dummy_payment_submission($submitted)['method'] === 'qris',
    'Catatan lama dipertahankan'=>str_starts_with($submitted['notes'],'Catatan lama'),
    'Status menunggu verifikasi'=>dummy_payment_display_label($booking,[$submitted]) === 'Menunggu Verifikasi Staff',
    'Pending tidak otomatis lunas'=>$submitted['payment_status'] === 'pending',
    'Staff tanpa konfirmasi ditolak'=>rejects(fn()=>dummy_payment_require_submission($payment,$t1)),
    'Staff token benar diterima'=>dummy_payment_require_submission($submitted,$t1)['state']==='submitted',
    'Pengajuan ganda ditolak'=>rejects(fn()=>dummy_payment_require_new_submission($submitted)),
    'Penolakan tampil'=>dummy_payment_display_label($booking,[$rejected]) === 'Konfirmasi Pembayaran Ditolak',
    'Pengajuan ulang diperbolehkan'=>allows(fn()=>dummy_payment_require_new_submission($rejected)),
    'Token lama tidak berlaku'=>rejects(fn()=>dummy_payment_require_submission($resubmitted,$t1)),
    'Metode transfer terbaru terbaca'=>dummy_payment_require_submission($resubmitted,$t2)['method']==='transfer',
    'Konfirmasi aktif memblokir pembatalan'=>dummy_payment_awaiting([$submitted]),
    'Penolakan melepas blokir'=>!dummy_payment_awaiting([$rejected]),
    'Pembatalan aktif memblokir pembayaran'=>rejects(fn()=>dummy_payment_candidate($booking,[$payment],true)),
    'Booking belum dikonfirmasi ditolak'=>rejects(fn()=>dummy_payment_candidate(array_replace($booking,['booking_status'=>'pending']),[$payment],false)),
    'Jadwal lewat tidak dapat disetujui'=>rejects(fn()=>dummy_payment_candidate($expired,[$submitted],false)),
    'Jadwal lewat tetap dapat ditolak'=>allows(fn()=>dummy_payment_candidate($expired,[$submitted],false,true)),
    'Metode tidak dikenal ditolak'=>rejects(fn()=>dummy_payment_note($payment,'submitted','cash',$t1)),
    'Non-dummy tidak membaca marker'=>dummy_payment_submission(array_replace($submitted,['payment_method'=>'bank_transfer']))===null,
    'Pembayaran lunas tidak dapat diajukan ulang'=>rejects(fn()=>dummy_payment_require_new_submission($approved)),
    'Pembayaran lunas tidak dapat diverifikasi ulang'=>rejects(fn()=>dummy_payment_candidate(array_replace($booking,['payment_status'=>'paid']),[$approved],false)),
    'Lunas setelah keputusan'=>dummy_payment_display_label(array_replace($booking,['payment_status'=>'paid']),[$approved])==='Lunas',
    'Booking batal tidak perlu bayar'=>dummy_payment_display_label(array_replace($booking,['booking_status'=>'cancelled']),[$payment])==='Tidak perlu dibayar',
];
$pass = 0;
foreach ($cases as $name=>$ok) { echo ($ok?'[PASS] ':'[FAIL] ').$name.PHP_EOL; if ($ok) $pass++; }
echo "$pass/".count($cases)." PASS\n";
exit($pass===count($cases)?0:1);
