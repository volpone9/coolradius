<?php
require_once '/var/www/secure_config/config.php';
require_once 'vendor/autoload.php';

use Picqer\Barcode\BarcodeGeneratorPNG;
use TCPDF;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codes'])) {
    $codes = $_POST['codes'];

    // إعداد ملف PDF
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Voucher Generator');
    $pdf->SetAuthor('عبدالوكيل');
    $pdf->SetTitle('فاوتشرات مطبوعة');
    $pdf->SetMargins(10, 10, 10);
    $pdf->AddPage();

    $generator = new BarcodeGeneratorPNG();
    $x = 10;
    $y = 10;
    $cardWidth = 90;
    $cardHeight = 50;
    $count = 0;

    foreach ($codes as $code) {
        // جلب بيانات الفاوتشر من قاعدة البيانات
        $stmt = $pdo->prepare("SELECT v.code, s.plan_name FROM vouchers v JOIN service_plans s ON v.plan_id = s.id WHERE v.code = ?");
        $stmt->execute([$code]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$voucher) continue;

        $barcodeData = $generator->getBarcode($voucher['code'], $generator::TYPE_CODE_128);
        $barcodeFile = tempnam(sys_get_temp_dir(), 'barcode') . '.png';
        file_put_contents($barcodeFile, $barcodeData);

        // رسم البطاقة
        $pdf->SetXY($x, $y);
        $pdf->SetFont('dejavusans', 'B', 10);
        $pdf->Cell($cardWidth, 6, 'كود: ' . $voucher['code'], 0, 1, 'C');
        $pdf->Cell($cardWidth, 6, 'الخطة: ' . $voucher['plan_name'], 0, 1, 'C');
        $pdf->Image($barcodeFile, $x + 15, $y + 15, 60, 15, 'PNG');

        unlink($barcodeFile); // حذف الملف المؤقت

        $count++;
        if ($count % 2 == 0) {
            $x = 10;
            $y += $cardHeight + 10;
        } else {
            $x += $cardWidth + 10;
        }

        // إضافة صفحة جديدة إذا امتلأت
        if ($y + $cardHeight > 270) {
            $pdf->AddPage();
            $x = 10;
            $y = 10;
        }
    }

    // إخراج الملف مباشرة
    $pdf->Output('vouchers.pdf', 'I');
    exit;
} else {
    echo "<h3 style='text-align:center; color:red;'>لم يتم إرسال أي أكواد فاوتشر.</h3>";
}
