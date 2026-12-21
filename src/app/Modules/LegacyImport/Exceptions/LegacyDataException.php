<?php

namespace App\Modules\LegacyImport\Exceptions;

use RuntimeException;

/**
 * A legacy value cannot be read. The message never contains the value
 * itself or the key: it may be written to the terminal or the log.
 */
class LegacyDataException extends RuntimeException {}
