<?php

namespace App\Domain;

use RuntimeException;

/** Une action refusée (réservation, publication…), avec le message à montrer tel quel. */
class Refused extends RuntimeException {}
