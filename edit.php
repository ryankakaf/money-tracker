<?php
include "koneksi.php";

$id = $_GET['id'];

$data = mysqli_query($conn,"SELECT * FROM transactions WHERE id='$id'");
$row = mysqli_fetch_assoc($data);

if(isset($_POST['update'])){

$type = $_POST['type'];
$description = $_POST['description'];
$amount = $_POST['amount'];

mysqli_query($conn,"UPDATE transactions SET
type='$type',
description='$description',
amount='$amount'
WHERE id='$id'");

header("Location: index.php");
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Edit Transaction</title>

<style>

body{
font-family: Arial;
margin:40px;
}

input,select,button{
padding:8px;
margin-top:10px;
}

</style>

</head>

<body>

<h2>Edit Transaction</h2>

<form method="POST">

<label>Type</label>
<br>

<select name="type">

<option value="income" <?php if($row['type']=="income") echo "selected"; ?>>Income</option>

<option value="expense" <?php if($row['type']=="expense") echo "selected"; ?>>Expense</option>

</select>

<br><br>

<label>Description</label>
<br>

<input type="text" name="description" value="<?php echo $row['description']; ?>" required>

<br><br>

<label>Amount</label>
<br>

<input type="number" name="amount" value="<?php echo $row['amount']; ?>" required>

<br><br>

<button type="submit" name="update">Update</button>

</form>

</body>
</html>