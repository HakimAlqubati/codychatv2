<?php
require(__DIR__ . '/../config.php');
if(!checkToken()){
	echo boomCode(0);
}
else {
	echo boomCode(1);
}
?>