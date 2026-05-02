<?php
include("config_db.php");
$r=$conn->query("SELECT chapter_id,COUNT(*) c FROM quiz_questions GROUP BY chapter_id");
$data=[];
while($row=$r->fetch_assoc()){
$data[]=$row;
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<canvas id="c"></canvas>
<script>
let d = <?=json_encode($data)?>;
new Chart(document.getElementById('c'),{
type:'bar',
data:{labels:d.map(x=>'Ch'+x.chapter_id),datasets:[{data:d.map(x=>x.c)}]}
});
</script>
