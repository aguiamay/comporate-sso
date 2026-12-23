<?php
/**
 * Safe PSR transport failure.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Infrastructure;

/** Transport failure without sensitive response contents. */
final class HttpFailure extends \RuntimeException implements \Psr\Http\Client\ClientExceptionInterface {}
