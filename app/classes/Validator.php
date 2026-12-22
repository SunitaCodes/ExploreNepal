<?php
/**
 * Validator - server-side input validation.
 *
 * Usage:
 *   $v = (new Validator($_POST))
 *          ->required('name', 'Name')
 *          ->email('email')
 *          ->min('password', 8, 'Password')
 *          ->matches('password_confirm', 'password', 'Passwords');
 *   if ($v->fails()) { ... $v->errors() ... }
 */

declare(strict_types=1);

class Validator
{
    private array $data;
    private array $errors = [];
    private array $labels = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_string($v) ? trim($v) : (string) $v;
    }

    private function label(string $field, ?string $label): string
    {
        return $label ?? ($this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field)));
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function required(string $field, ?string $label = null): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, $this->label($field, $label) . ' is required.');
        }
        return $this;
    }

    public function email(string $field, ?string $label = null): self
    {
        $v = $this->value($field);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, $this->label($field, $label) . ' must be a valid email address.');
        }
        return $this;
    }

    public function min(string $field, int $length, ?string $label = null): self
    {
        $v = $this->value($field);
        if ($v !== '' && mb_strlen($v) < $length) {
            $this->addError($field, sprintf('%s must be at least %d characters.', $this->label($field, $label), $length));
        }
        return $this;
    }

    public function max(string $field, int $length, ?string $label = null): self
    {
        if (mb_strlen($this->value($field)) > $length) {
            $this->addError($field, sprintf('%s must not exceed %d characters.', $this->label($field, $label), $length));
        }
        return $this;
    }

    public function matches(string $field, string $other, ?string $label = null): self
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->addError($field, $this->label($field, $label) . ' do not match.');
        }
        return $this;
    }

    public function in(string $field, array $allowed, ?string $label = null): self
    {
        if (!in_array($this->value($field), $allowed, true)) {
            $this->addError($field, $this->label($field, $label) . ' is not a valid option.');
        }
        return $this;
    }

    public function numeric(string $field, ?string $label = null): self
    {
        $v = $this->value($field);
        if ($v !== '' && !is_numeric($v)) {
            $this->addError($field, $this->label($field, $label) . ' must be a number.');
        }
        return $this;
    }

    public function between(string $field, float $min, float $max, ?string $label = null): self
    {
        $v = $this->value($field);
        if ($v !== '' && (!is_numeric($v) || (float) $v < $min || (float) $v > $max)) {
            $this->addError($field, sprintf('%s must be between %s and %s.', $this->label($field, $label), $min, $max));
        }
        return $this;
    }

    public function regex(string $field, string $pattern, string $message): self
    {
        $v = $this->value($field);
        if ($v !== '' && !preg_match($pattern, $v)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Password strength: at least one letter and one number (min length checked separately). */
    public function strongPassword(string $field, ?string $label = 'Password'): self
    {
        $v = $this->value($field);
        if ($v !== '' && !preg_match('/[A-Za-z]/', $v)) {
            $this->addError($field, $this->label($field, $label) . ' must contain at least one letter.');
        } elseif ($v !== '' && !preg_match('/\d/', $v)) {
            $this->addError($field, $this->label($field, $label) . ' must contain at least one number.');
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }
}
