<?php
// استدعاء ملف الاتصال
require_once '/var/www/secure_config/config.php';


//$host = "localhost";
//$dbname = "radius";
//$dbuser = "radius";
//$dbpass = "Volpone.011235";

//try {
//    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
//    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
//} catch (PDOException $e) {
//    http_response_code(500);
//    die("فشل الاتصال بقاعدة البيانات: " . htmlspecialchars($e->getMessage()));
//}


// جلب أسماء الجداول
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>هيكل قاعدة البيانات</title>
<style>
body { font-family: Tahoma, sans-serif; background: #f4f6f8; padding: 20px; }
h2 { background: #4CAF50; color: white; padding: 8px; border-radius: 4px; }
table { border-collapse: collapse; width: 100%; margin-bottom: 30px; background: white; }
th, td { border: 1px solid #ccc; padding: 6px; text-align: center; font-size: 14px; }
th { background: #4CAF50; color: white; }
tr:nth-child(even) { background: #f9f9f9; }
</style>
</head>
<body>
<h1>📋 هيكل قاعدة البيانات</h1>

<?php
foreach ($tables as $table) {
    echo "<h2>📂 جدول: {$table}</h2>";
    echo "<table>";
    echo "<tr>
            <th>اسم العمود</th>
            <th>نوع البيانات</th>
            <th>الطول/القيمة</th>
            <th>يسمح بـ NULL</th>
            <th>القيمة الافتراضية</th>
            <th>المفتاح</th>
          </tr>";

    $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
    while ($col = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // استخراج الطول من النوع إذا كان موجود
        $type = $col['Type'];
        $length = '';
        if (preg_match('/^([a-zA-Z]+)\\((\\d+)\\)/', $type, $matches)) {
            $type = $matches[1];
            $length = $matches[2];
        }

        echo "<tr>
                <td>{$col['Field']}</td>
                <td>{$type}</td>
                <td>{$length}</td>
                <td>{$col['Null']}</td>
                <td>" . ($col['Default'] === null ? '—' : htmlspecialchars($col['Default'])) . "</td>
                <td>{$col['Key']}</td>
              </tr>";
    }
    echo "</table>";
}
?>

</body>
</html>
