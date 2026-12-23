<?php

namespace App\Support\Prices\Sources;

use RuntimeException;

/** A price source could not be read. The message is safe to show to staff. */
class PriceSourceException extends RuntimeException {}
