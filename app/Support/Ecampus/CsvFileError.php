<?php

namespace App\Support\Ecampus;

use RuntimeException;

/**
 * A problem with an e-Campus file as a whole (missing column, another
 * session, unknown session). The message is written for the admin and is
 * shown on the page. Any other exception is logged, never shown.
 */
final class CsvFileError extends RuntimeException
{
}
