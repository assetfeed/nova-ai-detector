<?php

namespace AssetFeed\NovaAiDetector;

use RuntimeException;

/**
 * The detector could not give an answer. status is the API's HTTP status, 0 when it was not reached.
 */
final class DetectorException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}
