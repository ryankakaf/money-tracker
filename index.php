<?php
include "koneksi.php";

/* ================= TOTAL ================= */

$income = mysqli_query($conn,"SELECT SUM(amount) total FROM transactions WHERE type='income'");
$expense = mysqli_query($conn,"SELECT SUM(amount) total FROM transactions WHERE type='expense'");

$income_total = mysqli_fetch_assoc($income)['total'] ?? 0;
$expense_total = mysqli_fetch_assoc($expense)['total'] ?? 0;
$balance = $income_total - $expense_total;

/* ================= FILTER ================= */

$where=[];

if(!empty($_GET['search'])){
    $search=$_GET['search'];
    $where[]="description LIKE '%$search%'";
}

if(!empty($_GET['month'])){
    $month=$_GET['month'];
    $where[]="DATE_FORMAT(created_at,'%Y-%m')='$month'";
}

$whereSQL=count($where)?"WHERE ".implode(" AND ",$where):"";

$data=mysqli_query($conn,"SELECT * FROM transactions $whereSQL ORDER BY id DESC");

/* ================= CATEGORY CHART ================= */

$catQuery=mysqli_query($conn,"
SELECT category,SUM(amount) total
FROM transactions
WHERE type='expense'
GROUP BY category
");

$labels=[];
$values=[];

while($c=mysqli_fetch_assoc($catQuery)){
    $labels[]=$c['category'];
    $values[]=$c['total'];
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Money Tracker</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

body{
font-family:Arial;
margin:40px;
background:#f4f4f4;
transition:.3s;
}

.dark{
background:#121212;
color:white;
}

.dark table{
background:#1e1e1e;
color:white;
}

.dashboard{
display:flex;
gap:20px;
margin-bottom:30px;
}

.card{
padding:20px;
border-radius:10px;
color:white;
width:200px;
}

.income{background:green;}
.expense{background:red;}
.balance{background:blue;}

table{
border-collapse:collapse;
width:100%;
background:white;
}

th,td{
padding:10px;
border:1px solid #ddd;
}

.pie-wrapper{
width:350px;
height:350px;
margin-top:20px;
position:relative;
}

.charts{
width:700px;
margin-bottom:40px;
}

input,select,button{
padding:8px;
margin:5px;
}

.modal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,.5);
justify-content:center;
align-items:center;
}

.modal-content{
background:white;
padding:20px;
border-radius:10px;
width:300px;
}

.dark .modal-content{
background:#222;
}

</style>
</head>

<body>

<h1>Money Tracker</h1>

<button onclick="toggleDark()">🌙 Dark Mode</button>

<!-- DASHBOARD -->
<div class="dashboard">

<div class="card income">
<h3>Total Income</h3>
<p>Rp <?=number_format($income_total,0,',','.')?></p>
</div>

<div class="card expense">
<h3>Total Expense</h3>
<p>Rp <?=number_format($expense_total,0,',','.')?></p>
</div>

<div class="card balance">
<h3>Balance</h3>
<p>Rp <?=number_format($balance,0,',','.')?></p>
</div>

</div>

<!-- CHART -->
<div class="charts">
<canvas id="financeChart"></canvas>
</div>

<h3>Expense by Category</h3>
<div class="pie-wrapper">
    <canvas id="categoryChart"></canvas>
</div>

<!-- ADD -->
<h2>Add Transaction</h2>

<form id="transactionForm">

<select name="type">
<option value="income">Income</option>
<option value="expense">Expense</option>
</select>

<select name="category">
<option>Food</option>
<option>Transport</option>
<option>Salary</option>
<option>Education</option>
<option>Entertainment</option>
<option>Other</option>
</select>

<input type="text" name="description" placeholder="Description" required>
<input type="number" name="amount" placeholder="Amount" required>

<button type="submit">Save</button>

</form>

<!-- SEARCH -->
<form method="GET">
<input name="search" placeholder="Search"
value="<?= $_GET['search']??'' ?>">
<button>Search</button>
</form>

<!-- MONTH FILTER -->
<form method="GET">
<input type="month" name="month"
value="<?= $_GET['month']??'' ?>">
<button>Filter</button>
<a href="index.php">Reset</a>
</form>

<h2>Transaction List</h2>

<table>

<tr>
<th>Type</th>
<th>Category</th>
<th>Description</th>
<th>Amount</th>
<th>Date</th>
<th>Action</th>
</tr>

<tbody id="transactionTable">

<?php while($row=mysqli_fetch_assoc($data)){ ?>

<tr id="row-<?=$row['id']?>">

<td style="color:<?=$row['type']=='income'?'green':'red'?>">
<?=$row['type']?>
</td>

<td><?=$row['category']?></td>

<td><?=$row['description']?></td>

<td>Rp <?=number_format($row['amount'],0,',','.')?></td>

<td><?=$row['created_at']?></td>

<td>
<a href="#" class="editBtn"
data-id="<?=$row['id']?>"
data-type="<?=$row['type']?>"
data-category="<?=$row['category']?>"
data-description="<?=$row['description']?>"
data-amount="<?=$row['amount']?>">Edit</a>
|
<a href="#" class="deleteBtn" data-id="<?=$row['id']?>">Delete</a>
</td>

</tr>

<?php } ?>

</tbody>
</table>

<!-- EDIT MODAL -->
<div id="editModal" class="modal">
<div class="modal-content">

<h3>Edit Transaction</h3>

<form id="editForm">

<input type="hidden" name="id" id="edit_id">

<select name="type" id="edit_type">
<option value="income">Income</option>
<option value="expense">Expense</option>
</select>

<input type="text" name="description" id="edit_description">
<input type="number" name="amount" id="edit_amount">

<br><br>

<button>Update</button>
<button type="button" onclick="closeModal()">Cancel</button>

</form>

</div>
</div>

<script>

/* DARK MODE */
function toggleDark(){
document.body.classList.toggle("dark");
localStorage.setItem("theme",
document.body.classList.contains("dark"));
}

if(localStorage.getItem("theme")=="true")
document.body.classList.add("dark");

/* STATE */
let incomeValue=<?=$income_total?>;
let expenseValue=<?=$expense_total?>;
let balanceValue=incomeValue-expenseValue;

/* COMBO CHART */
const financeChart=new Chart(
document.getElementById('financeChart'),
{
data:{
labels:['Financial'],
datasets:[
{type:'bar',label:'Income',data:[incomeValue],backgroundColor:'green'},
{type:'bar',label:'Expense',data:[expenseValue],backgroundColor:'red'},
{type:'line',label:'Balance',data:[balanceValue],borderColor:'blue',borderWidth:3}
]},
options:{responsive:true,scales:{y:{beginAtZero:true}}}
});

/* CATEGORY CHART */
const categoryChart = new Chart(
document.getElementById('categoryChart'),
{
type:'doughnut',
data:{
labels: <?=json_encode($labels)?>,
datasets:[{
data: <?=json_encode($values)?>
}]
},
options:{
responsive:true,
maintainAspectRatio:false
}
});

/* ADD AJAX */
transactionForm.addEventListener("submit",e=>{
e.preventDefault();

fetch("add_transaction.php",{method:"POST",body:new FormData(e.target)})
.then(r=>r.json())
.then(()=>location.reload());
});

/* DELETE */
document.addEventListener("click",e=>{
if(!e.target.classList.contains("deleteBtn"))return;

e.preventDefault();

if(!confirm("Delete?"))return;

fetch("delete.php",{
method:"POST",
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:"id="+e.target.dataset.id
}).then(()=>location.reload());
});

/* EDIT OPEN */
document.addEventListener("click",e=>{
if(!e.target.classList.contains("editBtn"))return;

edit_id.value=e.target.dataset.id;
edit_type.value=e.target.dataset.type;
edit_description.value=e.target.dataset.description;
edit_amount.value=e.target.dataset.amount;

editModal.style.display="flex";
});

function closeModal(){
editModal.style.display="none";
}

/* UPDATE */
editForm.addEventListener("submit",e=>{
e.preventDefault();

fetch("update_transaction.php",{
method:"POST",
body:new FormData(e.target)
}).then(()=>location.reload());
});

</script>

</body>
</html>