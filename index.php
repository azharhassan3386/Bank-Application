<?php
require "config.php";
if(isset($_GET["logout"])){session_destroy();header("Location:index.php");exit;}
if(isset($_POST["login"])){
$u=$conn->real_escape_string($_POST["username"]);$p=hash("sha256",$_POST["password"]);
$q=$conn->query("SELECT * FROM users WHERE username='$u' AND password_hash='$p' AND status='active'");
if($q&&$q->num_rows){$_SESSION["user"]=$u;header("Location:index.php");exit;}$error="Invalid login";
}
if(!isset($_SESSION["user"])){?><!doctype html><html><head><title>Bank</title><link rel="stylesheet" href="style.css"></head><body class="login"><div class="loginbox"><h1>🏦 Bank Management</h1><?php if(isset($error))echo"<div class=err>$error</div>";?><form method=post><input name=username placeholder=Username required><input type=password name=password placeholder=Password required><button>Login</button></form><small>admin / admin123</small></div></body></html><?php exit;}
$mods=["customers","branches","accounts","deposits","withdrawals","transfers","transactions","loans","loan_payments","employees","beneficiaries"];
$page=$_GET["page"]??"dashboard";$msg="";
if($_SERVER["REQUEST_METHOD"]==="POST"&&isset($_POST["entity"])){
$e=$_POST["entity"];unset($_POST["entity"]);if(in_array($e,$mods)){
$c=[];$v=[];foreach($_POST as $k=>$x){$c[]=$k;$v[]="'".$conn->real_escape_string($x)."'";}
if($c&&$conn->query("INSERT INTO `$e` (`".implode("`,`",$c)."`) VALUES(".implode(",",$v).")"))$msg="Record saved successfully.";
}}
$counts=[];foreach(["customers","accounts","loans","employees"] as $t){$r=$conn->query("SELECT COUNT(*) c FROM $t");$counts[$t]=$r->fetch_assoc()["c"];}
$r=$conn->query("SELECT COALESCE(SUM(balance),0) t FROM accounts");$balance=$r->fetch_assoc()["t"];
?><!doctype html><html><head><meta charset=utf-8><title>Bank Management</title><link rel=stylesheet href=style.css></head><body><aside><h2>🏦 BANK</h2><a href="?page=dashboard">Dashboard</a><?php foreach($mods as $m)echo"<a href='?page=$m'>".ucwords(str_replace("_"," ",$m))."</a>";?><a href="?logout=1">Logout</a></aside><main><header><h1><?=htmlspecialchars(ucwords(str_replace("_"," ",$page)))?></h1><span>👤 <?=htmlspecialchars($_SESSION["user"])?></span></header><?php if($msg)echo"<div class=ok>$msg</div>";
if($page==="dashboard"){echo"<div class=grid>";foreach($counts as $k=>$v)echo"<div class=stat><b>$v</b><span>".ucwords($k)."</span></div>";echo"<div class=stat><b>Rs ".number_format($balance,2)."</b><span>Total Balance</span></div></div><div class=panel><h2>Complete Bank Dashboard</h2><p>Customers, accounts, deposits, withdrawals, transfers, loans, employees and transaction records.</p></div>";
}elseif(in_array($page,$mods)){
echo"<div class=panel><h2>Add Record</h2><form class=form method=post><input type=hidden name=entity value='$page'>";
$s=$conn->query("DESCRIBE `$page`");while($x=$s->fetch_assoc()){$f=$x["Field"];if(in_array($f,["id","created_at"]))continue;$l=ucwords(str_replace("_"," ",$f));
if($f==="status")echo"<label>$l<select name=$f><option>active</option><option>pending</option><option>approved</option><option>closed</option><option>rejected</option></select></label>";
elseif(in_array($f,["amount","balance","interest_rate","salary"]))echo"<label>$l<input type=number step=0.01 name=$f required></label>";
elseif(str_contains($f,"date"))echo"<label>$l<input type=date name=$f required></label>";
else echo"<label>$l<input name=$f required></label>";}
echo"<button>Save</button></form></div><div class=panel><h2>Recent Records</h2><div class=tablewrap><table><tr>";
$q=$conn->query("SELECT * FROM `$page` ORDER BY id DESC LIMIT 50");foreach($q->fetch_fields() as $f)echo"<th>{$f->name}</th>";echo"</tr>";$q->data_seek(0);while($row=$q->fetch_assoc()){echo"<tr>";foreach($row as $v)echo"<td>".htmlspecialchars($v)."</td>";echo"</tr>";}echo"</table></div></div>";
}else echo"<div class=panel>Page not found.</div>";?></main></body></html>