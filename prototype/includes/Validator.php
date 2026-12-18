<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Validator
 *
 * Server-side form validation. The same rules are mirrored on the client
 * in assets/js/validation.js, but the server check is the one that counts.
 *
 * Usage:
 *   $v = new Validator($_POST);
 *   $v->required('email')->email('email');
 *   if ($v->passes()) { ... } else { $errors = $v->errors(); }
 */
final class Validator
{
    /** Allowed characters for a username. Shared with the JS rule "username". */
    public const USERNAME_PATTERN = '/^[A-Za-z0-9_.]+$/';

    /** @var array<string,mixed> Trimmed input data. */
    private array $data;

    /** @var array<string,string> First error message per field. */
    private array $errors = [];

    /**
     * @param array<string,mixed> $data Raw input (usually $_POST).
     */
    public function __construct(array $data)
    {
        $this->data = array_map(static fn($v) => is_string($v) ? trim($v) : '', $data);
    }

    /**
     * Get a (trimmed) input value.
     *
     * @param string $field
     * @return string
     */
    public function value(string $field): string
    {
        return $this->data[$field] ?? '';
    }

    /** Field must not be empty. */
    public function required(string $field): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, Lang::t('val.required'));
        }
        return $this;
    }

    /** Field must be a valid e-mail address. */
    public function email(string $field): self
    {
        if ($this->value($field) !== '' && filter_var($this->value($field), FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, Lang::t('val.email'));
        }
        return $this;
    }

    /** Field must have at least $min characters. */
    public function min(string $field, int $min): self
    {
        if ($this->value($field) !== '' && mb_strlen($this->value($field)) < $min) {
            $this->addError($field, Lang::t('val.min', $min));
        }
        return $this;
    }

    /** Field must have at most $max characters. */
    public function max(string $field, int $max): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->addError($field, Lang::t('val.max', $max));
        }
        return $this;
    }

    /**
     * Field must match a regular expression.
     *
     * @param string $field
     * @param string $regex   PCRE pattern.
     * @param string $msgKey  Translation key of the error message.
     */
    public function pattern(string $field, string $regex, string $msgKey): self
    {
        if ($this->value($field) !== '' && !preg_match($regex, $this->value($field))) {
            $this->addError($field, Lang::t($msgKey));
        }
        return $this;
    }

    /** Password must contain at least one letter and one digit. */
    public function strongPassword(string $field): self
    {
        return $this->pattern($field, '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'val.password');
    }

    /** Field must equal another field (e.g. password confirmation). */
    public function matches(string $field, string $other): self
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->addError($field, Lang::t('val.match'));
        }
        return $this;
    }

    /**
     * Field must be one of the allowed values.
     *
     * @param string $field
     * @param array<int|string> $allowed
     */
    public function in(string $field, array $allowed): self
    {
        if (!in_array($this->value($field), array_map('strval', $allowed), true)) {
            $this->addError($field, Lang::t('val.in'));
        }
        return $this;
    }

    /**
     * Add an error manually (e.g. "e-mail already registered").
     * Only the first error of every field is kept.
     *
     * @param string $field
     * @param string $message
     * @return void
     */
    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    /** True when no rule failed. */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string,string> Error messages keyed by field.
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
