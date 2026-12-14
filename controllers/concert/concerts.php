<?php

$concerts = $ticketService->getAllConcertsWithAvailability();
require "views/concert/concerts.view.php";