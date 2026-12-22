<?php

namespace App\Support\Settings;

use Illuminate\Validation\Rule;

/**
 * One setting: how it is stored, edited and checked. Built in Catalogue.
 *
 * Types: text, textarea, email, url, number, bool, select, multiselect,
 * color, image, font, phone, secret.
 */
final class Field
{
    /** @var list<string|object> */
    public array $rules = [];

    /** @var array<string, string> */
    public array $options = [];

    public ?string $hint = null;

    /** Config key this setting overrides when the app boots (config('app.name') …). */
    public ?string $config = null;

    public ?string $suffix = null;

    public ?float $min = null;

    public ?float $max = null;

    public int $decimals = 0;

    /** For image settings: the shape the editor crops to ([w, h] ratio) and the smallest size. */
    public ?array $aspect = null;

    public array $minSize = [16, 16];

    public string $key = '';

    public string $group = '';

    private function __construct(public string $type, public string $label, public mixed $default) {}

    public static function text(string $label, ?string $default = '', int $max = 255): self
    {
        return (new self('text', $label, $default))->rules(['nullable', 'string', 'max:'.$max]);
    }

    public static function textarea(string $label, ?string $default = '', int $max = 2000): self
    {
        return (new self('textarea', $label, $default))->rules(['nullable', 'string', 'max:'.$max]);
    }

    public static function email(string $label, ?string $default = ''): self
    {
        return (new self('email', $label, $default))->rules(['nullable', 'email:rfc', 'max:255']);
    }

    public static function url(string $label, ?string $default = ''): self
    {
        return (new self('url', $label, $default))->rules(['nullable', 'url:https', 'max:255']);
    }

    public static function phone(string $label, ?string $default = ''): self
    {
        return (new self('phone', $label, $default))->rules(['nullable', 'phone:INTERNATIONAL']);
    }

    public static function number(string $label, int|float $default, float $min, float $max, ?string $suffix = null, int $decimals = 0): self
    {
        $field = (new self('number', $label, $default))
            ->rules(['required', 'numeric', 'min:'.$min, 'max:'.$max, ...($decimals ? [] : ['integer'])]);
        [$field->min, $field->max, $field->suffix, $field->decimals] = [$min, $max, $suffix, $decimals];

        return $field;
    }

    /**
     * A password or API key. Stored encrypted with the app key, never sent back to the
     * browser: the form shows whether one is saved, and an empty field keeps it.
     */
    public static function secret(string $label, int $max = 500): self
    {
        return (new self('secret', $label, null))->rules(['nullable', 'string', 'max:'.$max]);
    }

    public static function bool(string $label, bool $default): self
    {
        return (new self('bool', $label, $default))->rules(['boolean']);
    }

    /** @param array<string, string> $options value => label */
    public static function select(string $label, string $default, array $options): self
    {
        // Rule::in, not "in:a,b": option values can be commas or empty (separators).
        $field = (new self('select', $label, $default))->rules(['present', 'nullable', 'string', Rule::in(array_map('strval', array_keys($options)))]);
        $field->options = $options;

        return $field;
    }

    /** @param array<string, string> $options value => label */
    public static function multiselect(string $label, array $default, array $options, int $min = 0): self
    {
        $field = (new self('multiselect', $label, $default))->rules(['array', 'min:'.$min]);
        $field->options = $options;

        return $field;
    }

    public static function color(string $label, string $default): self
    {
        return (new self('color', $label, $default))->rules(['required', 'regex:/^#[0-9a-f]{6}$/i']);
    }

    /** An uploaded picture, stored as media on the Setting row. The value is the media URL or null. */
    public static function image(string $label, ?array $aspect = null, array $minSize = [16, 16]): self
    {
        $field = new self('image', $label, null);
        [$field->aspect, $field->minSize] = [$aspect, $minSize];

        return $field;
    }

    public static function font(string $label, string $default, string $kind = 'sans'): self
    {
        $options = Fonts::options($kind);
        $field = (new self('font', $label, $default))->rules(['required', Rule::in(array_keys($options))]);
        $field->options = $options;

        return $field;
    }

    public function hint(string $hint): self
    {
        $this->hint = $hint;

        return $this;
    }

    public function config(string $key): self
    {
        $this->config = $key;

        return $this;
    }

    /** @param list<string|object> $rules */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    public function required(): self
    {
        $this->rules = ['required', ...array_filter($this->rules, fn ($r) => $r !== 'nullable')];

        return $this;
    }

    /** Turn a stored or submitted value into this field's PHP type. */
    public function cast(mixed $value): mixed
    {
        return match ($this->type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL),
            'number' => $this->decimals ? (float) $value : (int) $value,
            'multiselect' => array_values(array_filter((array) $value, fn ($v) => isset($this->options[$v]))),
            'color' => strtolower((string) $value),
            'select' => (string) ($value ?? ''),
            default => $value === null ? null : (string) $value,
        };
    }
}
