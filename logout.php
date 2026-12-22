<?php
session_start();
session_destroy();
header('Location: /masjidly/index.php');
