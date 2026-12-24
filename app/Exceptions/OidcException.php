<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The identity provider returned something missing, malformed or untrustworthy.
 */
class OidcException extends RuntimeException {}
