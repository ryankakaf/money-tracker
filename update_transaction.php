<?php
include "koneksi.php";

$id = $_POST['id'];
$type = $_POST['type'];
$description = $_POST['description'];
$amount = $_POST['amount'];

mysqli_query($conn,"
UPDATE transactions 
SET type='$type',
description='$description',
amount='$amount'
WHERE id='$id'
");

$data = mysqli_fetch_assoc(
mysqli_query($conn,"SELECT * FROM transactions WHERE id='$id'")
);

echo json_encode($data);