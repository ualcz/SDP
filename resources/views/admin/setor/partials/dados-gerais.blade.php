{{-- 1. DADOS GERAIS DO SETOR --}}
<div class="secao-bloco">
    <div style="margin-bottom: 16px;">
        <h3 style="margin: 0 0 4px 0; font-size: 1.15rem; font-weight: 700; color: #1e293b;">
            1. Dados Gerais do Setor
        </h3>
    </div>

    @php
        $podeEditarDadosSetor = auth()->user()->isAdmin()
            || auth()->user()->temPermissao('editar_setores');
    @endphp

    @if($podeEditarDadosSetor)
    <form action="{{ route('admin.setores.update', $modelo->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid-dados-gerais">
            {{-- Sigla do Setor --}}
            <div class="form-group col-span-3">
                <label for="setor_sigla">Sigla do Setor:*</label>
                <input type="text" id="setor_sigla" name="setor_sigla" value="{{ old('setor_sigla', $modelo->setor_sigla) }}" placeholder="Ex: CORES" required>
            </div>

            {{-- Nome Completo do Setor --}}
            <div class="form-group col-span-9">
                <label for="setor_nome">Nome Completo do Setor:*</label>
                <input type="text" id="setor_nome" name="setor_nome" value="{{ old('setor_nome', $modelo->setor_nome) }}" placeholder="Ex: Coordenação de Registros Escolares" required>
            </div>

            {{-- Título do Formulário --}}
            <div class="form-group col-span-12">
                <label for="titulo">Título do Formulário:*</label>
                <input type="text" id="titulo" name="titulo" value="{{ old('titulo', $modelo->titulo) }}" placeholder="Ex: Requerimento - Registro Escolar (CORES)" required>
            </div>

            {{-- E-mail de Recebimento --}}
            <div class="form-group col-span-12">
                <label for="email">E-mail Oficial do Setor:*</label>
                <input type="email" id="email" name="email" value="{{ old('email', $modelo->email) }}" placeholder="protocolos.seabra@ifba.edu.br">
            </div>

            @if(auth()->user()->isAdmin())
                {{-- Status Ativo --}}
                <div class="form-group col-span-12" style="margin-top: 4px;">
                    <label class="card-toggle-ativo">
                        <input type="checkbox" name="ativo" value="1" {{ old('ativo', $modelo->ativo) ? 'checked' : '' }} style="width: 18px; height: 18px; cursor: pointer; accent-color: #2563eb;">
                        <div>
                            <strong style="display: block; font-size: 0.875rem; color: #1e293b;">Setor Ativo</strong>
                            <span style="font-size: 0.75rem; color: #64748b;">Quando desmarcado, este formulário não aparecerá para os alunos.</span>
                        </div>
                    </label>
                </div>
            @endif

            @if(auth()->user()->role === 'admin')
                {{-- Matriculas que podem acessar --}}
                <div class="form-group col-span-12" style="margin-top: 4px;">
                    <label class="card-toggle-ativo">
                        <div>
                            <strong style="display: block; font-size: 0.875rem; color: #1e293b;">Matrículas que podem acessar</strong>
                            <span style="font-size: 0.75rem; color: #64748b;">Selecione as matrículas que podem acessar este setor.</span>
                        </div>
                    </label>
                </div>
            @endif

            {{-- Botão de Salvar --}}
            <div class="col-span-12" style="margin-top: 10px;">
                <button type="submit" class="btn-salvar">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Salvar Dados Gerais
                </button>
            </div>
        </div>
    </form>
    @else
        <div style="padding: 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc;">
            <p style="margin: 0 0 12px; color: #475569;">
                Dados gerais em modo de leitura. Você ainda pode gerenciar os requerimentos deste setor abaixo.
            </p>
            <dl style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0;">
                <div>
                    <dt style="font-size: 0.8rem; color: #64748b;">Sigla</dt>
                    <dd style="margin: 2px 0 0; color: #1e293b;">{{ $modelo->setor_sigla }}</dd>
                </div>
                <div>
                    <dt style="font-size: 0.8rem; color: #64748b;">Nome do setor</dt>
                    <dd style="margin: 2px 0 0; color: #1e293b;">{{ $modelo->setor_nome }}</dd>
                </div>
                <div>
                    <dt style="font-size: 0.8rem; color: #64748b;">Título do formulário</dt>
                    <dd style="margin: 2px 0 0; color: #1e293b;">{{ $modelo->titulo }}</dd>
                </div>
                <div>
                    <dt style="font-size: 0.8rem; color: #64748b;">E-mail oficial</dt>
                    <dd style="margin: 2px 0 0; color: #1e293b;">{{ $modelo->email ?: 'Não informado' }}</dd>
                </div>
            </dl>
        </div>
    @endif

    @php
        $responsaveisAtuais = $modelo->responsaveis;
    @endphp
    <section class="responsaveis-setor" aria-labelledby="responsaveis-setor-heading">
        <div class="responsaveis-setor__header">
            <h4 id="responsaveis-setor-heading" class="responsaveis-setor__heading">Responsáveis pelo setor</h4>
            <span class="responsaveis-setor__count">
                {{ $responsaveisAtuais->count() }} {{ $responsaveisAtuais->count() === 1 ? 'pessoa' : 'pessoas' }}
            </span>
        </div>

        @if($responsaveisAtuais->isNotEmpty())
            <ul class="responsaveis-setor__list">
                @foreach($responsaveisAtuais as $responsavel)
                    <li class="responsaveis-setor__item">
                        <strong class="responsaveis-setor__name">{{ $responsavel->nome }}</strong>
                            @if($responsavel->email)
                                <span class="responsaveis-setor__email">{{ $responsavel->email }}</span>
                            @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="responsaveis-setor__empty">Nenhum responsável está vinculado a este setor.</p>
        @endif

        <div class="responsaveis-setor__footer">
            <p class="responsaveis-setor__note">Os vínculos são gerenciados na tela Usuários.</p>
            @if(auth()->user()->temPermissao('gerenciar_usuarios') || auth()->user()->temPermissao('atribuir_servidores_setor'))
                <a href="{{ route('admin.users.index') }}" class="responsaveis-setor__link">Gerenciar usuários</a>
            @endif
        </div>
    </section>
</div>
