@extends('layouts.app')

@section('title', 'Dashboard - SDP')
@section('tag', 'Administração')

@section('content')
    <style>
        {!! file_get_contents(public_path('css/users-table.css')) !!}
    </style>

<style>
    #modalUser.modal {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.4);
  backdrop-filter: blur(4px); /* desfoca o fundo */
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 999;
}

#modalUser.modal.hidden {
  display: none;
}

.modal-content {
  background: #fff;
  padding: 20px;
  border-radius: 8px;
  max-width: 600px;
  width: 100%;
}

</style>
@if ($errors->any())
    @include('components.users-error-validation')
@endif
@php
    $podeGerenciarUsuarios = auth()->user()->temPermissao('gerenciar_usuarios');
@endphp
<section class="dash-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin: 0; color: #111827;">Usuários</h2>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            @if($podeGerenciarUsuarios)
            <button type="button" class="btn-acao" style="cursor:pointer;" onclick="openModalUser()">
                ＋ Novo usuário
            </button>
            @endif
        </div>
    </div>
        <div style="overflow-x: auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Tipo</th>
                        <th>Cargo</th>
                        <th>Setores</th>
                        <th>Status</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usuarios as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>{{ $user->nome }}</td>
                            <td>{{ $user->email }}</td>
                            @if ($user->role == 'professor')
                                <td>Professor</td>
                            @endif
                            @if ($user->role == 'servidor')
                                <td>Servidor</td>
                            @endif
                            @if ($user->role == 'admin')
                                <td>Administrador</td>
                            @endif
                            <td>
                                <span style="font-size: 0.85rem; color: #374151; font-weight: 600;">
                                    {{ $user->cargo?->nome ?? 'Sem cargo' }}
                                </span>
                            </td>
                            <td>
                                @if($user->setoresSobResponsabilidade->isNotEmpty())
                                    @php
                                        $setoresUsuario = $user->setoresSobResponsabilidade;
                                        $setoresVisiveis = $setoresUsuario->take(2);
                                        $quantidadeOculta = $setoresUsuario->count() - $setoresVisiveis->count();
                                        $nomesSetores = $setoresUsuario
                                            ->pluck('setor_sigla')
                                            ->filter()
                                            ->implode(', ');
                                    @endphp
                                    <div style="display: flex; align-items: center; gap: 6px; min-width: 150px;">
                                        <span title="{{ $nomesSetores }}" style="font-size: 0.82rem; color: #374151;">
                                            {{ $setoresVisiveis->pluck('setor_sigla')->implode(', ') }}
                                        </span>
                                        @if($quantidadeOculta > 0)
                                            @if(auth()->user()->temPermissao('atribuir_servidores_setor'))
                                                <button type="button"
                                                        data-modal-target="modal-setores-usuario-{{ $user->id }}"
                                                        title="{{ $nomesSetores }}"
                                                        style="border: none; background: #eef2ff; color: #4338ca; padding: 3px 7px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; cursor: pointer; white-space: nowrap;">
                                                    +{{ $quantidadeOculta }} outros
                                                </button>
                                            @else
                                                <span title="{{ $nomesSetores }}" style="background: #eef2ff; color: #4338ca; padding: 3px 7px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; white-space: nowrap;">
                                                    +{{ $quantidadeOculta }} outros
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                @else
                                    <span style="font-size: 0.82rem; color: #9ca3af;">Nenhum</span>
                                @endif
                            </td>
                            <td>
                                @if($user->ativo ?? true)
                                    <span style="font-size: 0.78rem; background: #dcfce7; color: #166534; padding: 3px 9px; border-radius: 999px; font-weight: 600;">Ativo</span>
                                @else
                                    <span style="font-size: 0.78rem; background: #fee2e2; color: #991b1b; padding: 3px 9px; border-radius: 999px; font-weight: 600;">Inativo</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px; align-items: center;">
                                    @if($podeGerenciarUsuarios)
                                    @if((int) $user->id === (int) auth()->id())
                                        <button type="button" disabled title="Você não pode alterar o próprio cargo"
                                                style="background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: not-allowed;">
                                            Meu cargo
                                        </button>
                                    @elseif($user->cargo?->isDefaultAdmin())
                                        <button type="button" disabled title="O cargo padrão Admin não pode ser atribuído ou alterado por esta tela"
                                                style="background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: not-allowed;">
                                            Admin protegido
                                        </button>
                                    @else
                                        <button type="button" data-modal-target="modal-cargo-usuario-{{ $user->id }}"
                                                style="display: inline-flex; align-items: center; gap: 5px; background: #2563eb; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.06);">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                            </svg>
                                            Atribuir Cargo
                                        </button>
                                    @endif
                                    @endif
                                    @if(auth()->user()->temPermissao('atribuir_servidores_setor'))
                                        <button type="button" data-modal-target="modal-setores-usuario-{{ $user->id }}"
                                                style="display: inline-flex; align-items: center; gap: 5px; background: #0f766e; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.06);">
                                            Atribuir Setor
                                        </button>
                                    @endif
                                    @if($podeGerenciarUsuarios)
                                    @if((int) $user->id === (int) auth()->id())
                                        <button type="button" disabled title="Você não pode desativar o seu próprio usuário"
                                                style="background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: not-allowed;">
                                            Desativar
                                        </button>
                                    @elseif($user->isAdmin() && ($user->ativo ?? true) && !auth()->user()->isAdmin())
                                        <button type="button" disabled title="Contas administradoras ativas são protegidas contra desativação"
                                                style="background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: not-allowed;">
                                            Admin protegido
                                        </button>
                                    @else
                                        <form action="{{ route('admin.users.toggle-ativo', $user->id) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            @method('PATCH')
                                            @if($user->ativo ?? true)
                                                <button type="submit"
                                                        onclick="return confirm('Deseja desativar este usuário?');"
                                                        style="background: #dc2626; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer;">
                                                    Desativar
                                                </button>
                                            @else
                                                <button type="submit"
                                                        style="background: #16a34a; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer;">
                                                    Ativar
                                                </button>
                                            @endif
                                        </form>
                                    @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
</section>

<script>
    function openModalUser() {
        document.getElementById('modalUser').classList.remove('hidden');
    }

    function closeModalUser() {
        document.getElementById('modalUser').classList.add('hidden');
    }
</script>
@if($podeGerenciarUsuarios)
@include('admin.users.register')
@endif

@if($podeGerenciarUsuarios)
@foreach($usuarios as $user)
    @if((int) $user->id !== (int) auth()->id() && !($user->cargo?->isDefaultAdmin() ?? false))
    <x-modal id="modal-cargo-usuario-{{ $user->id }}" title="Atribuir Cargo: {{ $user->nome }}">
        <form action="{{ route('admin.users.atribuir-cargo', $user->id) }}" method="POST" id="formCargoUsuario{{ $user->id }}">
            @csrf
            @method('PATCH')
            <div>
                <label style="display: block; font-weight: 600; font-size: 0.85rem; color: #374151; margin-bottom: 6px;">Selecione o Cargo</label>
                <select name="cargo_id" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; font-size: 0.9rem;">
                    <option value="">Sem cargo</option>
                    @foreach($cargos as $cargo)
                        @if(!$cargo->isDefaultAdmin() && (!$cargo->is_admin || auth()->user()->isAdmin()))
                        <option value="{{ $cargo->id }}" {{ (int) $user->cargo_id === (int) $cargo->id ? 'selected' : '' }}>
                            {{ $cargo->nome }}
                        </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" data-modal-close
                    style="padding: 8px 16px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #374151; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Cancelar
            </button>
            <button type="submit" form="formCargoUsuario{{ $user->id }}"
                    style="padding: 8px 18px; border-radius: 8px; border: none; background: #2563eb; color: #fff; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Salvar Cargo
            </button>
        </x-slot:footer>
    </x-modal>
    @endif
@endforeach
@endif

@if(auth()->user()->temPermissao('atribuir_servidores_setor'))
@foreach($usuarios as $user)
    <x-modal id="modal-setores-usuario-{{ $user->id }}" title="Atribuir Setores: {{ $user->nome }}">
        <form action="{{ route('admin.users.atribuir-setores', $user->id) }}" method="POST" id="formSetoresUsuario{{ $user->id }}">
            @csrf
            @method('PATCH')
            <div style="display: flex; flex-direction: column; gap: 8px; max-height: 300px; overflow-y: auto;">
                @php
                    $setoresDoUsuario = $user->setoresSobResponsabilidade->pluck('id')->toArray();
                @endphp
                @foreach($setores as $setor)
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: #374151; background: #f9fafb; border: 1px solid #e5e7eb; padding: 8px 10px; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" name="setores[]" value="{{ $setor->id }}" {{ in_array($setor->id, $setoresDoUsuario) ? 'checked' : '' }}>
                        <span><strong>{{ $setor->setor_sigla }}</strong> — {{ $setor->nome }}</span>
                    </label>
                @endforeach
            </div>
        </form>
        <x-slot:footer>
            <button type="button" data-modal-close
                    style="padding: 8px 16px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #374151; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Cancelar
            </button>
            <button type="submit" form="formSetoresUsuario{{ $user->id }}"
                    style="padding: 8px 18px; border-radius: 8px; border: none; background: #0f766e; color: #fff; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Salvar Setores
            </button>
        </x-slot:footer>
    </x-modal>
@endforeach
@endif
@endsection
