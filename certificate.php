<?php
// Winner certificate: seedha PDF banata hai, koi library nahi
require __DIR__ . '/auth.php';
$user = requireLogin();

const INSTRUCTOR = 'Muhammad Anees Raza';
const CENTRE = 'Aptech Learning Korangi';
const SIGNATURE = __DIR__ . '/private/singature.png'; // 8-bit RGB PNG, safed background
// Har font ki letter width (ASCII 32-126), center karne ke liye
const WIDTHS = [
    'F1' => [278,278,355,556,556,889,667,222,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,222,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584],
    'F2' => [278,333,474,556,556,889,722,278,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,278,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584],
    'F3' => [250,389,555,500,500,833,778,333,333,333,500,570,250,333,250,278,500,500,500,500,500,500,500,500,500,500,333,333,570,570,570,500,832,667,667,667,722,667,667,722,778,389,500,667,611,889,722,722,611,722,667,556,611,722,667,889,667,611,611,333,278,333,570,500,333,500,500,444,500,444,333,500,556,278,278,500,278,778,556,500,500,500,389,389,278,556,444,667,500,444,389,348,220,348,570],
];

$win = query("SELECT r.id, r.quiz_title, r.finished_at, p.user_id, p.nickname, p.final_score FROM rooms r
    JOIN players p ON p.room_id = r.id AND p.final_rank = 1
    WHERE r.id = ? AND r.phase = 'finished' AND p.final_score > 0", [(int) ($_GET['room'] ?? 0)])->fetch();
if (!$win || !((int) $win['user_id'] === (int) $user['id'] || ($user['role'] === 'admin' && isLocalhost()))) {
    http_response_code(403);
    exit('Certificate is only for the winner of this game.');
}

$orange = '0.961 0.627 0.114';
$ink = '0.12 0.12 0.135';
$gray = '0.42 0.43 0.45';
$page = '';

// Background, frame aur corner design
$page .= "1 1 1 rg 0 0 842 595 re f\n";
$page .= "$ink rg 0 595 m 250 595 l 0 420 l f 842 0 m 672 0 l 842 118 l f\n";
$page .= "$orange rg 250 595 m 310 595 l 0 378 l 0 420 l f 672 0 m 626 0 l 842 150 l 842 118 l f\n";
$page .= "$ink RG 2 w 22 22 798 551 re S $orange RG 0.8 w 30 30 782 535 re S\n";

$width = function (string $s, string $font, float $size): float {
    $sum = 0;
    foreach (str_split($s) as $c) {
        $sum += WIDTHS[$font][ord($c) - 32] ?? 556;
    }
    return $sum * $size / 1000;
};
// $cx par center; lambi line khud choti ho jati hai
$text = function (string $s, float $cx, float $y, float $size, string $font, string $color, float $max = 640, float $spacing = 0) use (&$page, $width) {
    $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) ?: '?';
    $w = $width($s, $font, $size) + $spacing * (strlen($s) - 1);
    if ($w > $max) {
        $size *= $max / $w;
        $spacing *= $max / $w;
        $w = $max;
    }
    $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    $page .= sprintf("BT /%s %.2f Tf %.2f Tc %s rg %.1f %.1f Td (%s) Tj ET\n", $font, $size, $spacing, $color, $cx - $w / 2, $y, $s);
};

$text('APTECH QUIZRUSH', 421, 522, 19, 'F2', $ink, 500, 3);
$text(strtoupper(CENTRE), 421, 504, 10, 'F1', $gray, 500, 2);
$text('CERTIFICATE', 421, 448, 46, 'F2', $ink, 600, 8);
$text('OF ACHIEVEMENT', 421, 423, 15, 'F2', $orange, 600, 6);
$text('This certificate is proudly presented to', 421, 382, 14, 'F1', $gray);
$text($win['nickname'], 421, 328, 48, 'F3', $ink, 600);
$page .= "$orange RG 2 w 181 312 m 661 312 l S\n";
$text('for securing FIRST PLACE in the live quiz competition', 421, 284, 14, 'F1', $gray);
$text($win['quiz_title'], 421, 249, 26, 'F2', $ink);
$text('with a score of ' . (int) $win['final_score'] . ' points', 421, 224, 13, 'F1', $gray);

// Seal (ribbon + circle)
$circle = function (float $x, float $y, float $r) use (&$page) {
    $k = $r * 0.5523;
    $page .= sprintf("%.1f %.1f m %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c ",
        $x + $r, $y, $x + $r, $y + $k, $x + $k, $y + $r, $x, $y + $r, $x - $k, $y + $r, $x - $r, $y + $k, $x - $r, $y,
        $x - $r, $y - $k, $x - $k, $y - $r, $x, $y - $r, $x + $k, $y - $r, $x + $r, $y - $k, $x + $r, $y);
};
$page .= "$ink rg 401 120 m 381 62 l 397 70 l 408 56 l 421 110 l f 441 120 m 461 62 l 445 70 l 434 56 l 421 110 l f\n";
$page .= "$orange rg ";
$circle(421, 135, 43);
$page .= "f 1 1 1 RG 1.5 w ";
$circle(421, 135, 35);
$page .= "S\n";
$text('1st', 421, 133, 24, 'F2', $ink, 60);
$text('WINNER', 421, 118, 9, 'F2', $ink, 60, 1);

// Date (left), signature (right)
$page .= "$ink RG 1 w 100 104 m 280 104 l S 560 104 m 750 104 l S\n";
$text(date('d F Y', strtotime($win['finished_at'])), 190, 112, 14, 'F1', $ink, 180);
$text('Date', 190, 88, 11, 'F1', $gray);
$text(INSTRUCTOR, 655, 88, 12, 'F2', $ink, 190);
$text('Instructor', 655, 73, 10, 'F1', $gray);
$text('Certificate No: AQR-' . str_pad($win['id'], 5, '0', STR_PAD_LEFT), 421, 39, 9, 'F1', $gray);

// Signature PNG ko PDF image banana (IDAT data seedha lagta hai)
$image = null;
$png = is_file(SIGNATURE) ? file_get_contents(SIGNATURE) : '';
if (substr($png, 0, 8) === "\x89PNG\r\n\x1a\n") {
    $head = unpack('Nw/Nh/Cdepth/Ctype/Ccomp/Cfilter/Cinterlace', substr($png, 16, 13));
    $data = '';
    for ($at = 8; $at + 8 <= strlen($png); $at += 12 + $len) {
        $len = unpack('N', substr($png, $at, 4))[1];
        if (substr($png, $at + 4, 4) === 'IDAT') {
            $data .= substr($png, $at + 8, $len);
        }
    }
    if ($head['depth'] === 8 && $head['type'] === 2 && $head['interlace'] === 0) {
        $image = "<< /Type /XObject /Subtype /Image /Width {$head['w']} /Height {$head['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8"
            . " /Mask [245 255 245 255 245 255] /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent 8 /Columns {$head['w']} >>"
            . ' /Length ' . strlen($data) . " >>\nstream\n$data\nendstream";
        $scale = min(150 / $head['w'], 100 / $head['h']);
        $page .= sprintf("q %.2f 0 0 %.2f %.2f 103 cm /Sig Do Q\n", $head['w'] * $scale, $head['h'] * $scale, 655 - $head['w'] * $scale / 2);
    }
}

$font = fn(string $name) => "<< /Type /Font /Subtype /Type1 /BaseFont /$name /Encoding /WinAnsiEncoding >>";
$xobject = $image ? '/XObject << /Sig 8 0 R >>' : '';
$objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> $xobject >> /Contents 4 0 R >>",
    '<< /Length ' . strlen($page) . " >>\nstream\n$page\nendstream",
    $font('Helvetica'), $font('Helvetica-Bold'), $font('Times-BoldItalic'),
];
if ($image) {
    $objects[] = $image;
}
$pdf = "%PDF-1.4\n";
$offsets = [];
foreach ($objects as $i => $obj) {
    $offsets[] = strlen($pdf);
    $pdf .= ($i + 1) . " 0 obj\n$obj\nendobj\n";
}
$xref = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
foreach ($offsets as $o) {
    $pdf .= sprintf("%010d 00000 n \n", $o);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Aptech-QuizRush-Certificate-' . (int) $win['id'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
