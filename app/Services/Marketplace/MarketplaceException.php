<?php

namespace App\Services\Marketplace;

use RuntimeException;

/** A business-rule failure whose message is safe to show to the user. */
class MarketplaceException extends RuntimeException {}
