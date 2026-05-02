<?php
include("config_db.php");
$r=$conn->query("SELECT * FROM quiz_questions");
while($row=$r->fetch_assoc()){
echo "<p>".$row['question']."</p>";
}
?>