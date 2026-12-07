<?php
/** Jalankan: php tests/payment_validation.php (tidak membutuhkan database). */
require_once __DIR__ . '/../includes/payment_validation.php';
date_default_timezone_set('Asia/Jakarta');
$b=['booking_status'=>'confirmed','payment_status'=>'pending','end_date'=>date('Y-m-d',strtotime('+1 day')),'total_amount'=>'90000.00'];
$p=['id'=>1,'payment_method'=>'dummy','payment_status'=>'pending','amount'=>'90000.00'];
$cases=[
 ['Dummy valid',$b,[$p],false,true],
 ['Belum confirmed',array_replace($b,['booking_status'=>'pending']),[$p],false,false],
 ['Sudah dibayar',array_replace($b,['payment_status'=>'paid']),[$p],false,false],
 ['Booking dibatalkan',array_replace($b,['booking_status'=>'cancelled']),[$p],false,false],
 ['Pembatalan aktif',$b,[$p],true,false],
 ['Tanggal berakhir',array_replace($b,['end_date'=>date('Y-m-d',strtotime('-1 day'))]),[$p],false,false],
 ['Record tidak ada',$b,[],false,false],
 ['Record ganda',$b,[$p,$p],false,false],
 ['Bukan dummy',$b,[array_replace($p,['payment_method'=>'bank_transfer'])],false,false],
 ['Pembayaran sudah paid',$b,[array_replace($p,['payment_status'=>'paid'])],false,false],
 ['Nominal berbeda satu sen',$b,[array_replace($p,['amount'=>'89999.99'])],false,false],
 ['Nominal nol',array_replace($b,['total_amount'=>'0.00']),[array_replace($p,['amount'=>'0.00'])],false,false],
 ['Nominal salah format',$b,[array_replace($p,['amount'=>'9e4'])],false,false],
];
$pass=0;
foreach ($cases as [$label,$booking,$payments,$cancel,$expected]) {
    try { dummy_payment_candidate($booking,$payments,$cancel); $actual=true; }
    catch (DomainException $e) { $actual=false; }
    $ok=$actual===$expected; $pass+=(int)$ok;
    echo ($ok?'[PASS] ':'[FAIL] ').$label.PHP_EOL;
}
echo "$pass/".count($cases)." PASS".PHP_EOL;
exit($pass===count($cases)?0:1);
