<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A business rule rejected the requested action (invalid transition,
 * segregation-of-duties violation, duplicate submission, ...).
 */
class BusinessRuleViolation extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public static function conflict(string $message): self
    {
        return new self($message, 409);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => ['code' => $this->status === 409 ? 'conflict' : 'business_rule_violation', 'message' => $this->getMessage()],
            ], $this->status);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
