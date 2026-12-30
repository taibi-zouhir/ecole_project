<?php
$db = new PDO('sqlite:c:/Users/Administrator/Desktop/srifi/database/school.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec('DROP TABLE IF EXISTS school_years');
$db->exec('DROP TABLE IF EXISTS registration_fees');
$db->exec('DROP TABLE IF EXISTS transport_lines');
$db->exec('DROP TABLE IF EXISTS student_transport');
$db->exec('DROP TABLE IF EXISTS transport_payments');
$db->exec('DROP TABLE IF EXISTS rooms');
$db->exec('DROP TABLE IF EXISTS schedules');
echo "Tables dropped successfully.";
