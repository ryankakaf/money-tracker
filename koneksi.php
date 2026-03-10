<?php

$host = "localhost";
$user = "root";
$pass = "";
$db = "money_tracker";

$conn = mysqli_connect($host,$user,$pass,$db);

if(!$conn){
die("Koneksi gagal");
}

?>