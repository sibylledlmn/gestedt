<?php
session_start();
session_unset();
session_destroy();

header("Location: vue_connexion.php");
exit();