<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RequerimentosPais;

class RequerimentosPaisController extends Controller
{
    public function store(Request $request)
    {
        // Validação dos dados recebidos
        $validatedData = $request->validate([
            'nome_responsavel' => 'required|string|max:255',
            'vinculo' => 'required|string|max:255',
            'email_responsavel' => 'required|email|max:255',
            'telefone_responsavel' => 'required|string|max:20',
            'nome_aluno' => 'required|string|max:255',
            'turma_aluno' => 'required|string|max:50',
            'email_aluno' => 'required|email|max:255',
            'data_recebimento' => 'required|date',
            'setor_destino' => 'required|string|max:255',
            'objeto_requerimento' => 'required|string|max:255',
            'observacao' => 'nullable|string',
            'email_pdf' => 'nullable|file|mimes:pdf|max:2048', // Limite de 2MB para o arquivo PDF
            'anexo_pdf' => 'nullable|file|mimes:pdf|max:2048', // Limite de 2MB para o arquivo PDF
        ]);

        // Criação do novo requerimento
        $requerimentoPais = RequerimentosPais::create($validatedData);

        // Se houver um arquivo PDF, faça o upload
        if ($request->hasFile('anexo_pdf')) {
            $file = $request->file('anexo_pdf');
            $path = $file->store('requerimentos_pais', 'public'); // Armazena no diretório storage/app/public/requerimentos_pais
            $requerimentoPais->anexo_pdf = $path;
            $requerimentoPais->save();
        }

        return redirect()->back()->with('success', 'Requerimento enviado com sucesso!');
    }
}
