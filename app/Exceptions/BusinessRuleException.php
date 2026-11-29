<?php

namespace App\Exceptions;

use DomainException;

/**
 * A broken business rule whose message is written for the end user
 * (in Spanish) and is safe to show as-is.
 *
 * It extends DomainException so existing `catch (DomainException)` blocks
 * keep working. Anything not caught locally is turned into a danger
 * notification for Livewire/Filament requests (see AppServiceProvider)
 * or into a 422 response for regular HTTP/API requests (see bootstrap/app.php),
 * instead of a 500 error page.
 */
class BusinessRuleException extends DomainException {}
