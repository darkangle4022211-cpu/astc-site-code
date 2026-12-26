<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    private array $errors = [];

    public static function make(array $data, array $rules): self
    {
        $v = new self();
        foreach ($rules as $field => $ruleStr) {
            $rulesList = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $value = $data[$field] ?? null;
            foreach ($rulesList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }
                $v->apply($field, $value, $rule, $params, $data);
                if (isset($v->errors[$field])) {
                    break;
                }
            }
        }
        return $v;
    }

    private function apply(string $field, mixed $value, string $rule, array $params, array $data): void
    {
        $label = ucwords(str_replace(['_', '.'], ' ', $field));
        $required = !isset($data[$field]) || $data[$field] === null || $data[$field] === '';

        switch ($rule) {
            case 'required':
                if ($required) {
                    $this->errors[$field] = "$label is required.";
                }
                break;
            case 'email':
                if (!$required && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = "$label must be a valid email address.";
                }
                break;
            case 'min':
                if (!$required && mb_strlen((string)$value) < (int)$params[0]) {
                    $this->errors[$field] = "$label must be at least {$params[0]} characters.";
                }
                break;
            case 'max':
                if (!$required && mb_strlen((string)$value) > (int)$params[0]) {
                    $this->errors[$field] = "$label must not exceed {$params[0]} characters.";
                }
                break;
            case 'numeric':
                if (!$required && !is_numeric($value)) {
                    $this->errors[$field] = "$label must be numeric.";
                }
                break;
            case 'integer':
                if (!$required && !is_numeric($value)) {
                    $this->errors[$field] = "$label must be an integer.";
                }
                break;
            case 'min_value':
                if (!$required && is_numeric($value) && (float)$value < (float)$params[0]) {
                    $this->errors[$field] = "$label must be at least {$params[0]}.";
                }
                break;
            case 'max_value':
                if (!$required && is_numeric($value) && (float)$value > (float)$params[0]) {
                    $this->errors[$field] = "$label must not exceed {$params[0]}.";
                }
                break;
            case 'in':
                if (!$required && !in_array($value, $params, true)) {
                    $this->errors[$field] = "$label must be one of: " . implode(', ', $params) . '.';
                }
                break;
            case 'regex':
                if (!$required && !preg_match($params[0], (string)$value)) {
                    $this->errors[$field] = "$label is invalid.";
                }
                break;
            case 'date':
                if (!$required && !strtotime((string)$value)) {
                    $this->errors[$field] = "$label must be a valid date.";
                }
                break;
            case 'confirmed':
                if (!$required && $value !== ($data[$field . '_confirmation'] ?? null)) {
                    $this->errors[$field] = "$label confirmation does not match.";
                }
                break;
            case 'phone':
                if (!$required && !preg_match('/^[0-9+\-\s()]{7,20}$/', (string)$value)) {
                    $this->errors[$field] = "$label must be a valid phone number.";
                }
                break;
            case 'alpha_num':
                if (!$required && !preg_match('/^[a-zA-Z0-9]+$/', (string)$value)) {
                    $this->errors[$field] = "$label must contain only letters and numbers.";
                }
                break;
        }
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
