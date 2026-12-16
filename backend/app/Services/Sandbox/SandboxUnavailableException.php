<?php

namespace App\Services\Sandbox;

use RuntimeException;

/** La base bac à sable n'est pas joignable (PostgreSQL arrêté, droits manquants…). */
final class SandboxUnavailableException extends RuntimeException {}
