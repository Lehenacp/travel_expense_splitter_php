<?php
session_start();
require 'config/database.php';

$user=$_SESSION['user_id'];
$group=$_POST['group_id'];

$stmt=$pdo->prepare("DELETE FROM group_members WHERE user_id=? AND group_id=?");
$stmt->execute([$user,$group]);

header("Location: groups.php");
