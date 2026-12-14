<?php
session_start();

require_once "functions.php";
require_once "Database.php";
require_once "TicketService.php";

$config = require "config.php";
$db = new Database($config["database"]);
$ticketService = new TicketService($db);

require "router.php";