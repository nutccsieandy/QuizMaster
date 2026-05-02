<?php
include("config_db.php");
if($_FILES){
$file=fopen($_FILES['csv']['tmp_name'],'r');
fgetcsv($file);
while(($d=fgetcsv($file))!==FALSE){
$stmt=$conn->prepare("INSERT INTO quiz_questions(chapter_id,question_no,question,option_a,option_b,option_c,option_d,answer) VALUES(?,?,?,?,?,?,?,?)");
$stmt->bind_param("iissssss",$d[0],$d[1],$d[2],$d[3],$d[4],$d[5],$d[6],$d[7]);
$stmt->execute();
}
echo "OK";
}
?>