<?php
require_once __DIR__.'/staff_remaining.php';
function staff_report_data(string $from,string $to): array {
    remaining_role(['staff','admin']);
    foreach([$from,$to] as $d){$v=DateTimeImmutable::createFromFormat('!Y-m-d',$d); if(!$v||$v->format('Y-m-d')!==$d) throw new DomainException('Tanggal tidak valid.');}
    if($from>$to) throw new DomainException('Periode tidak valid.');
    $pdo=db();
    $s=$pdo->prepare("SELECT DATE(created_at) AS day,COUNT(*) AS bookings,SUM(CASE WHEN payment_status='paid' AND booking_status NOT IN ('cancelled','rejected') THEN total_amount ELSE 0 END) AS paid_amount FROM bookings WHERE created_at>=? AND created_at<DATE_ADD(?, INTERVAL 1 DAY) GROUP BY DATE(created_at) ORDER BY day"); $s->execute([$from,$to]); $bookings=$s->fetchAll();
    $s=$pdo->prepare('SELECT status,COUNT(*) AS total,SUM(refund_amount) AS refund_amount FROM cancellations WHERE created_at>=? AND created_at<DATE_ADD(?, INTERVAL 1 DAY) GROUP BY status'); $s->execute([$from,$to]); $cancellations=$s->fetchAll();
    $stock=$pdo->query('SELECT e.name,s.basecamp_id,s.total_units,s.unavailable_units,s.total_units-s.unavailable_units AS serviceable_units FROM equipment_stocks s JOIN equipment e ON e.id=s.equipment_id ORDER BY e.name,s.basecamp_id')->fetchAll();
    return compact('bookings','cancellations','stock');
}
