<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $name, array $data = [], string $layout = 'dashboard'): void
    {
        View::render($name, $data, $layout);
    }

    protected function json(array $data, int $status = 200): never
    {
        jsonResponse($data, $status);
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    protected function validate(string $path, array $rules): array
    {
        $errors = [];
        $data = [];
        foreach ($rules as $field => $rule) {
            $value = input($field);
            $data[$field] = is_string($value) ? trim($value) : $value;
            foreach (explode('|', $rule) as $item) {
                if ($item === 'required' && ($data[$field] === '' || $data[$field] === null)) {
                    $errors[$field] = 'Campo obrigatório.';
                }
                if ($item === 'email' && $data[$field] !== '' && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'E-mail inválido.';
                }
                if (str_starts_with($item, 'min:') && mb_strlen((string) $data[$field]) < (int) substr($item, 4)) {
                    $errors[$field] = 'Muito curto.';
                }
            }
        }
        if ($errors !== []) {
            setOld($data);
            flash('danger', 'Corrija os erros destacados no formulário.');
            $_SESSION['errors'] = $errors;
            $this->redirect((string) input('_redirect', $_SERVER['HTTP_REFERER'] ?? '/'));
        }
        return $data;
    }
}
