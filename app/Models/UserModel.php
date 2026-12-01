<?php
declare(strict_types=1);

namespace App\Models;

final class UserModel extends Model
{
    protected string $table = 'usuarios';

    public function findByEmail(string $email): ?array
    {
        return $this->first(['email' => mb_strtolower(trim($email))]);
    }

    public function withProfile(int $id): ?array
    {
        return $this->rawOne(
            'SELECT u.*, p.slug AS perfil_slug, p.nome AS perfil_nome
             FROM usuarios u JOIN perfis p ON p.id = u.perfil_id WHERE u.id = ? LIMIT 1',
            [$id]
        );
    }

    public function permissions(int $userId): array
    {
        return array_column($this->raw(
            'SELECT pe.slug FROM usuarios_permissoes up
             JOIN permissoes pe ON pe.id = up.permissao_id WHERE up.usuario_id = ?',
            [$userId]
        ), 'slug');
    }
}
