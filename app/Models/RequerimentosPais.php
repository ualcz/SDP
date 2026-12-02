<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequerimentosPais extends Model
{
    protected $table = 'requerimentosPais';

    protected $fillable = [
        'nome_responsavel',
        'vinculo',
        'email_responsavel',
        'telefone_responsavel',
        'nome_aluno',
        'turma_aluno',
        'email_aluno',
        'data_recebimento',
        'setor_destino',
        'objeto_requerimento',
        'observacao',
        'email_pdf',
        'anexo_pdf',
    ];
}
