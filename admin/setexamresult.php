<?php
   @session_start();
   include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
} 
    $id=trim($_GET['id']);
    $uid=trim($_GET['uid']);
    $sid=trim($_GET['sid']);
    $fetchdata=mysqli_fetch_array(mysqli_query($conn,"select * from result where id='".$sid."'"));
    if($fetchdata['wrong']!='')
    {
       $query=mysqli_query($conn,"update result set wrong='',correct='correct' where id='".$sid."'");
    }
    else
    {
         $query=mysqli_query($conn,"update result set wrong='wrong',correct='' where id='".$sid."'");
    }
	if($query)
	{
	   if($fetchdata['answer']=='')
	   {
	       mysqli_query($conn,"update result set answer='update by admin' where id='".$sid."'");
	   }
	   echo '<script>alert("Result Update Successfully");</script>';
	   echo '<script>window.location.href = "setexam.php?id='.$id.'&uid='.$uid.'";</script>';
	}
	else
	{
	 echo '<script>alert("Something Wrong..");</script>';
	  echo '<script>window.location.href = "setexam.php?id='.$id.'&uid='.$uid.'";</script>';
	} 
?>	