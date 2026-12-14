<?php
session_start();

require_once "functions.php";
require_once "Database.php";
require_once "TicketService.php";
require_once "AdminAuth.php";

$config = require "config.php";
$db = new Database($config["database"]);
$ticketService = new TicketService($db);
$adminAuth = new AdminAuth(
    $config["admin"]["username"],
    $config["admin"]["password_hash"]
);

require "router.php";