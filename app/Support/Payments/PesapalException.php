<?php

namespace App\Support\Payments;

use RuntimeException;

/** Pesapal refused a request or could not be reached. The message is safe to show to staff. */
class PesapalException extends RuntimeException {}
