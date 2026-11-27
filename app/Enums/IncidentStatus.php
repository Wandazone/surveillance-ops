<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case OPEN = 'open';
    case INVESTIGATING = 'investigating';
    case MONITORING = 'monitoring';
    case ESCALATED = 'escalated';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open',
            self::INVESTIGATING => 'Investigating / In Progress',
            self::MONITORING => 'Monitoring',
            self::ESCALATED => 'Escalated to CM',
            self::RESOLVED => 'Resolved',
            self::CLOSED => 'Closed',
        };
    }

    /**
     * Transitions an operator or supervisor may request directly.
     *
     * @return list<self>
     */
    public function manualTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::INVESTIGATING, self::MONITORING, self::RESOLVED, self::CLOSED],
            self::INVESTIGATING => [self::MONITORING, self::RESOLVED, self::CLOSED],
            self::MONITORING => [self::INVESTIGATING, self::RESOLVED, self::CLOSED],
            self::RESOLVED => [self::CLOSED, self::MONITORING, self::INVESTIGATING],
            self::CLOSED => [self::INVESTIGATING],
            self::ESCALATED => [],
        };
    }

    public function canTransitionManuallyTo(self $target): bool
    {
        return in_array($target, $this->manualTransitions(), true);
    }

    public function canEscalate(): bool
    {
        return in_array($this, [self::OPEN, self::INVESTIGATING, self::MONITORING], true);
    }

    /**
     * Still requires attention and must be carried over at shift handover.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::OPEN, self::INVESTIGATING, self::MONITORING, self::ESCALATED], true);
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [self::OPEN->value, self::INVESTIGATING->value, self::MONITORING->value, self::ESCALATED->value];
    }
}
