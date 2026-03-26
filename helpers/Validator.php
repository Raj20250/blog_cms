<?php
    // helpers/Validator.php
class Validator {
    public static function required(array $data, array $fields): array
    {
        // Check required fields
        $errors = [];
        foreach ($fields as $field) {
            if (empty($data[$field]) && $data[$field] !== '0') {
                $errors[$field] = 'This field is required';
            }
        }
        return $errors;
    }
// Validate email format
    public static function email(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
// Check minimum length
    public static function minLength(string $value, int $min): bool
    {
        return mb_strlen(trim($value)) >= $min;
    }
// Sanitize input to prevent XSS
    public static function sanitize(string $value): string
    {
        return trim(strip_tags($value));
    }
}
