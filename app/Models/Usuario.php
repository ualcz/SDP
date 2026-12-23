<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Endereco;

class Usuario extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'matricula',
        'nome',
        'cpf',
        'email',
        'email_pessoal',
        'password',
        'senha_suap',
        'telefone',
        'turma_codigo',
        'data_nascimento',
        'role',
        'cargo_id',
        'ativo',
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'ativo' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS DE PAPEL
    |--------------------------------------------------------------------------
    */

    public function cargo()
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    public function isAdmin(): bool
    {
        return !$this->isAluno()
            && (
                strtolower(trim((string) $this->role)) === 'admin'
                || (bool) $this->cargo?->is_admin
            );
    }

    public function temPermissao(string $permissao): bool
    {
        if ($this->isAluno()) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return $this->cargo ? $this->cargo->temPermissao($permissao) : false;
    }

    public function isAluno(): bool
    {
        return strtolower(trim((string) $this->role)) === 'aluno';
    }

    public function isMenorDeIdade(): bool
    {
        return $this->data_nascimento !== null && $this->data_nascimento->age < 18;
    }

    public function isProfessor(): bool
    {
        return $this->role === 'professor';
    }

    public function isServidor(): bool
    {
        return in_array(strtolower(trim((string) $this->role)), ['professor', 'servidor'], true);
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSABILIDADE DE SETOR
    |--------------------------------------------------------------------------
    */

    /**
     * Retorna os setores vinculados a este responsável.
     */
    public function setoresSobResponsabilidade(): BelongsToMany
    {
        return $this->belongsToMany(Setor::class, 'setor_responsavel', 'usuario_id', 'setor_id');
    }

    public function ehResponsavel(): bool
    {
        return $this->setoresSobResponsabilidade()->exists();
    }

    public function ehResponsavelDoSetor($setorId): bool
    {
        return $this->setoresSobResponsabilidade()->where('setores.id', $setorId)->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | OUTROS RELACIONAMENTOS
    |--------------------------------------------------------------------------
    */

    public function requerimentos()
    {
        return $this->hasMany(Requerimento::class, 'usuario_id');
    }
    public function historicos()
    {
        return $this->hasMany(HistoricoRequerimento::class, 'user_id');
    }

    public function endereco()
    {
        return $this->hasOne(Endereco::class, 'usuario_id');
    }
    public function reportRecipient(): HasOne
    {
        return $this->hasOne(ReportRecipient::class, 'usuario_id', 'id');
    }
}
