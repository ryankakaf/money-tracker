<?php
include "koneksi.php";

if($_SERVER['REQUEST_METHOD'] == 'POST'){

$type = $_POST['type'];
$description = $_POST['description'];
$amount = $_POST['amount'];

mysqli_query($conn,"
INSERT INTO transactions(type,description,amount)
VALUES('$type','$description','$amount')
");

/* ambil data terakhir */
$id = mysqli_insert_id($conn);

$result = mysqli_query($conn,"
SELECT * FROM transactions WHERE id='$id'
");

$data = mysqli_fetch_assoc($result);

echo json_encode($data);
$category = $_POST['category'];

mysqli_query($conn,"
INSERT INTO transactions(type,description,amount,category)
VALUES('$type','$description','$amount','$category')
");
}