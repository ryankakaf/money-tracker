<?php
include "koneksi.php";

if(isset($_POST['id'])){

$id = $_POST['id'];

/* ambil data dulu (buat update dashboard) */
$get = mysqli_query($conn,"SELECT * FROM transactions WHERE id='$id'");
$data = mysqli_fetch_assoc($get);

mysqli_query($conn,"DELETE FROM transactions WHERE id='$id'");

echo json_encode($data);
}