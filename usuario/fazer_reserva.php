<?php
session_start();

if (!isset($_SESSION['nome'])) {
	header('Location: ../login/login.php');
	exit;
}

header('Location: ../reserva/reserva.php');
exit;

