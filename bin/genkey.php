<?php
declare(strict_types=1);
/** Generate a 32-byte hex APP_KEY for .env. */
echo bin2hex(random_bytes(32)), "\n";
