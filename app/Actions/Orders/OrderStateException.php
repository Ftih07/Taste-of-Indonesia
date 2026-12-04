<?php

namespace App\Actions\Orders;

use RuntimeException;

/**
 * The order or its payment is not in a state that allows the action.
 */
class OrderStateException extends RuntimeException {}
