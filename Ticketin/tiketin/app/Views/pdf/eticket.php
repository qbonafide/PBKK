<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px; }
    body { font-family: Helvetica, Arial, sans-serif; color: #1c1917; font-size: 11px; }
    .ticket { border: 1px solid #d6d3d1; border-radius: 12px; margin-bottom: 24px; page-break-inside: avoid; }
    .head { background: #1c1917; color: #fff; padding: 16px 20px; border-radius: 12px 12px 0 0; }
    .head .k { color: #e6d3b3; font-size: 9px; text-transform: uppercase; letter-spacing: 2px; }
    .head h1 { margin: 4px 0 0; font-size: 18px; }
    .body { padding: 18px 20px; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 4px 0; }
    .l { color: #78716c; font-size: 9px; text-transform: uppercase; }
    .v { font-weight: bold; font-size: 12px; }
    .qr { text-align: center; border-left: 1px dashed #d6d3d1; padding-left: 16px; width: 190px; }
    .code { font-family: Courier, monospace; font-weight: bold; letter-spacing: 2px; font-size: 13px; margin-top: 6px; }
    .status { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
    .valid { background: #d1fae5; color: #047857; } .used { background: #e0f2fe; color: #0369a1; } .cancelled { background: #ffe4e6; color: #be123c; }
    .note { color: #78716c; font-size: 9px; padding: 10px 20px; border-top: 1px solid #e7e5e4; }
    .brand { color: #bc4529; font-weight: bold; }
</style>
</head>
<body>
<?php foreach ($tickets as $t): ?>
<div class="ticket">
    <div class="head">
        <div class="k">E-Ticket · <?= esc($t['category_name']) ?></div>
        <h1><?= esc($t['event_name']) ?></h1>
    </div>
    <div class="body">
        <table>
            <tr>
                <td>
                    <table>
                        <tr><td style="width:50%"><div class="l">Tanggal</div><div class="v"><?= tgl($t['event_date'], 'long') ?></div></td>
                            <td><div class="l">Waktu</div><div class="v"><?= substr($t['start_time'], 0, 5) ?><?= $t['end_time'] ? ' – ' . substr($t['end_time'], 0, 5) : '' ?> WIB</div></td></tr>
                        <tr><td colspan="2"><div class="l">Lokasi</div><div class="v"><?= esc($t['venue']) ?></div><div><?= esc($t['address']) ?></div></td></tr>
                        <tr><td><div class="l">Nama peserta</div><div class="v"><?= esc($t['attendee_name']) ?></div></td>
                            <td><div class="l">Kategori tiket</div><div class="v"><?= esc($t['tier']) ?></div></td></tr>
                        <tr><td><div class="l">No. booking</div><div class="v"><?= esc($t['booking_code']) ?></div></td>
                            <td><div class="l">Status</div><span class="status <?= $t['status'] ?>"><?= ['valid' => 'VALID', 'used' => 'SUDAH DIGUNAKAN', 'cancelled' => 'DIBATALKAN'][$t['status']] ?></span></td></tr>
                    </table>
                </td>
                <td class="qr">
                    <img src="<?= \App\Services\TicketService::qrDataUri($t['qr_token']) ?>" style="width:170px;height:170px" alt="QR">
                    <div class="code"><?= esc($t['ticket_code']) ?></div>
                </td>
            </tr>
        </table>
    </div>
    <div class="note">Tunjukkan QR Code ini ke petugas saat masuk. Satu tiket berlaku untuk satu orang dan satu kali check-in. · <span class="brand">tiketin.</span></div>
</div>
<?php endforeach ?>
</body>
</html>
