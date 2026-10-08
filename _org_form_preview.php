<?php
require __DIR__ . '/server/csu_programs.php';
$orgRegCatalog = csuCollegeCatalog();
$orgRegError = '';
$orgRegNotice = '';
$orgRegOld = [];
$orgRegRows = [];
$counts = [];
foreach ($orgRegCatalog as $code => $college) {
    $counts[$code] = count($college['programs']);
}
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Organization form preview</title>
<link rel="stylesheet" href="css/shared/event_configuration.css?v=1.6">
</head>
<body>
<pre id="catalog-counts"><?php echo htmlspecialchars(json_encode($counts)); ?></pre>
<?php include __DIR__ . '/views/shared/organization_registration_main.php'; ?>
</body>
</html>
