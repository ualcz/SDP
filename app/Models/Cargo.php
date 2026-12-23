<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cargo extends Model
{
    protected $table = 'cargos';

    protected $fillable = [
        'nome',
        'descricao',
        'is_admin',
        'permissoes',
    ];

    protected $casts = [
        'is_admin' => 'boolean',
        'permissoes' => 'array',
    ];

    public const PERMISSOES_DISPONIVEIS = [
        'editar_setores' => 'Editar setores',
        'criar_objeto_requerimento' => 'Criar objeto de requerimento',
        'gerenciar_usuarios' => 'Gerenciar usuários',
        'gerenciar_cargos' => 'Criar e editar cargos',
        'atribuir_servidores_setor' => 'Atribuir servidores aos setores',
    ];

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'cargo_id');
    }

    public function temPermissao(string $permissao): bool
    {
        if ($this->is_admin) {
            return true;
        }

        if (!array_key_exists($permissao, self::PERMISSOES_DISPONIVEIS)) {
            return false;
        }

        return in_array($permissao, $this->permissoes ?? [], true);
    }

    public function isDefaultAdmin(): bool
    {
        return strtolower(trim($this->nome)) === 'admin';
    }
}
