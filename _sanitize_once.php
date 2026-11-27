<?php
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);
$_SERVER['DOCUMENT_ROOT'] = '/var/www/lorshop.ru/data/www/lorshop.ru';
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

if (!function_exists('lorshopSanitizeHtml')) {
	fwrite(STDERR, "lorshopSanitizeHtml missing\n");
	exit(1);
}

global $DB;
$el = 0;
$sec = 0;

$r = $DB->Query("SELECT ID, NAME, DETAIL_TEXT, PREVIEW_TEXT FROM b_iblock_element WHERE IBLOCK_ID=33 AND (DETAIL_TEXT LIKE '%<%' OR PREVIEW_TEXT LIKE '%<%' OR DETAIL_TEXT LIKE '%#с%' OR PREVIEW_TEXT LIKE '%#с%')");
while ($row = $r->Fetch()) {
	$d = lorshopSanitizeHtml($row['DETAIL_TEXT'], $row['NAME']);
	$p = lorshopSanitizeHtml($row['PREVIEW_TEXT'], $row['NAME']);
	if ($d !== $row['DETAIL_TEXT'] || $p !== $row['PREVIEW_TEXT']) {
		$DB->Query(
			"UPDATE b_iblock_element SET DETAIL_TEXT='".$DB->ForSql($d)."', PREVIEW_TEXT='".$DB->ForSql($p)."' WHERE ID=".(int)$row['ID']
		);
		$el++;
	}
}

$r = $DB->Query("SELECT ID, NAME, DESCRIPTION FROM b_iblock_section WHERE IBLOCK_ID=33 AND DESCRIPTION LIKE '%<%'");
while ($row = $r->Fetch()) {
	$d = lorshopSanitizeHtml($row['DESCRIPTION'], $row['NAME']);
	if ($d !== $row['DESCRIPTION']) {
		$DB->Query(
			"UPDATE b_iblock_section SET DESCRIPTION='".$DB->ForSql($d)."' WHERE ID=".(int)$row['ID']
		);
		$sec++;
	}
}

echo "updated elements=$el sections=$sec\n";

$checks = array(
	"sec_ccc" => "SELECT COUNT(*) AS C FROM b_iblock_section WHERE IBLOCK_ID=33 AND DESCRIPTION LIKE '%#ссс%'",
	"el_ccc" => "SELECT COUNT(*) AS C FROM b_iblock_element WHERE IBLOCK_ID=33 AND DETAIL_TEXT LIKE '%#ссс%'",
	"empty_ul" => "SELECT COUNT(*) AS C FROM b_iblock_element WHERE IBLOCK_ID=33 AND DETAIL_TEXT LIKE '%<ul>%</ul>%' AND DETAIL_TEXT REGEXP '<ul[^>]*>[[:space:]]*</ul>'",
);
foreach ($checks as $name => $sql) {
	$row = $DB->Query($sql)->Fetch();
	echo $name.'='.$row['C']."\n";
}
echo "done\n";
