<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../includes/refund_policy.php';
$b = ['booking_status'=>'confirmed','payment_status'=>'paid','total_amount'=>'176000.00'];
$p = ['payment_status'=>'paid','payment_method'=>'dummy','amount'=>'176000.00'];
$unpaid = array_replace($b,['payment_status'=>'pending']);
$pending = array_replace($p,['payment_status'=>'pending']);
$active = array_replace($pending,['notes'=>dummy_payment_note($pending,'submitted','qris',str_repeat('a',32))]);
$rejected = array_replace($pending,['notes'=>dummy_payment_note($pending,'rejected','qris',str_repeat('a',32))]);
$cancelled = array_replace($b,['booking_status'=>'cancelled']);
$c = ['status'=>'approved','refund_status'=>'pending','refund_amount'=>'132000.00'];
function rejects_refund(callable $fn): bool { try { $fn(); return false; } catch (DomainException $e) { return true; } }
$cases = [
 'Refund 176000 = 132000'=>refund_policy($b,[$p])['refund'] === 13200000,
 'Potongan 44000'=>refund_policy($b,[$p])['deduction'] === 4400000,
 'Belum bayar nol'=>refund_policy($unpaid,[$pending])['refund'] === 0,
 'Tanpa record pembayaran nol'=>refund_policy(array_replace($b,['payment_status'=>'unpaid']),[])['refund'] === 0,
 'Konfirmasi ditolak nol'=>refund_policy($unpaid,[$rejected])['refund'] === 0,
 'Verifikasi aktif ditolak'=>rejects_refund(fn()=>refund_policy($unpaid,[$active])),
 'Paid tanpa record ditolak'=>rejects_refund(fn()=>refund_policy($b,[])),
 'Paid nominal kurang ditolak'=>rejects_refund(fn()=>refund_policy($b,[array_replace($p,['amount'=>'100.00'])])),
 'Paid nominal lebih ditolak'=>rejects_refund(fn()=>refund_policy($b,[$p,$p])),
 'Pending dengan record paid ditolak'=>rejects_refund(fn()=>refund_policy($unpaid,[$p])),
 'Sudah refunded ditolak'=>rejects_refund(fn()=>refund_policy(array_replace($b,['payment_status'=>'refunded']),[])),
 'Pembulatan setengah sen'=>refund_policy(array_replace($b,['total_amount'=>'1.02']),[array_replace($p,['amount'=>'1.02'])])['refund'] === 77,
 'Format desimal'=>refund_decimal(13200000)==='132000.00',
 'Format rupiah'=>refund_rupiah(13200000)==='Rp132.000',
 'Format pecahan'=>refund_rupiah(77)==='Rp0,77',
 'Penyelesaian 75 persen tidak mengubah paid'=>refund_completion($cancelled,$c,[$p])===['refund'=>13200000,'full'=>false],
 'Refund lama penuh tetap bisa diselesaikan'=>refund_completion($cancelled,array_replace($c,['refund_amount'=>'176000.00']),[$p])['full'],
 'Refund lama parsial dipertahankan'=>refund_completion($cancelled,array_replace($c,['refund_amount'=>'100000.00']),[$p])['refund']===10000000,
 'Refund ganda ditolak'=>rejects_refund(fn()=>refund_completion($cancelled,array_replace($c,['refund_status'=>'processed']),[$p])),
 'Pembatalan belum disetujui ditolak'=>rejects_refund(fn()=>refund_completion($cancelled,array_replace($c,['status'=>'pending']),[$p])),
 'Booking belum batal ditolak'=>rejects_refund(fn()=>refund_completion($b,$c,[$p])),
 'Refund nol tidak diproses'=>rejects_refund(fn()=>refund_completion($cancelled,array_replace($c,['refund_amount'=>'0']),[$p])),
 'Refund lebih dari pembayaran ditolak'=>rejects_refund(fn()=>refund_completion($cancelled,array_replace($c,['refund_amount'=>'176000.01']),[$p])),
 'Refund tanpa paid ditolak'=>rejects_refund(fn()=>refund_completion($cancelled,$c,[$pending])),
];
$pass=0; foreach($cases as $name=>$ok){echo ($ok?'[PASS] ':'[FAIL] ').$name.PHP_EOL; $pass+=(int)$ok;}
echo $pass.'/'.count($cases).' PASS'.PHP_EOL; exit($pass===count($cases)?0:1);
