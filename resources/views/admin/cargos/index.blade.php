@extends('layouts.app')

@section('content')
<div style="max-width: 1100px; margin: 24px auto; padding: 0 16px;">
    <div style="margin-bottom: 14px;">
        <x-btn-voltar />
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="margin: 0; font-size: 1.55rem; font-weight: 700; color: #111827;">Cargos e Permissões</h2>
            <p style="margin: 4px 0 0; font-size: 0.9rem; color: #6b7280;">Gerencie os cargos do sistema e atribua permissões aos servidores.</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="button" data-modal-target="modal-criar-cargo"
                    style="display: inline-flex; align-items: center; gap: 6px; background: #16a34a; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; font-weight: 600; font-size: 0.875rem; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.08);">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Novo Cargo
            </button>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb; font-size: 0.85rem; color: #4b5563;">
                    <th style="padding: 12px 16px;">Cargo</th>
                    <th style="padding: 12px 16px;">Servidores</th>
                    <th style="padding: 12px 16px; text-align: right;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cargos as $cargo)
                    <tr style="border-bottom: 1px solid #f3f4f6;">
                        <td style="padding: 14px 16px; font-weight: 700; color: #111827;">
                            {{ $cargo->nome }}
                            @if($cargo->is_admin)
                                <span style="margin-left: 6px; font-size: 0.75rem; background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 999px; font-weight: 600;">
                                    Admin
                                </span>
                            @endif
                        </td>
                        <td style="padding: 14px 16px; font-size: 0.9rem; color: #374151;">
                            {{ $cargo->usuarios_count }}
                        </td>
                        <td style="padding: 14px 16px; text-align: right;">
                            <div style="display: inline-flex; gap: 8px;">
                                @if(strtolower(trim($cargo->nome)) === 'admin')
                                    <span style="font-size: 0.8rem; color: #6b7280; padding: 6px 12px;">Cargo padrão protegido</span>
                                @elseif((int) auth()->user()->cargo_id === (int) $cargo->id)
                                    <span style="font-size: 0.8rem; color: #6b7280; padding: 6px 12px;">Seu cargo</span>
                                @elseif(!$cargo->is_admin || auth()->user()->isAdmin())
                                    <button type="button" data-modal-target="modal-editar-cargo-{{ $cargo->id }}"
                                            style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                                        Editar
                                    </button>
                                @endif
                                @if(strtolower(trim($cargo->nome)) !== 'admin' && (int) auth()->user()->cargo_id !== (int) $cargo->id && (!$cargo->is_admin || auth()->user()->isAdmin()))
                                    <form action="{{ route('admin.cargos.destroy', $cargo->id) }}" method="POST"
                                          onsubmit="return confirm('Tem certeza que deseja excluir este cargo?');" style="margin: 0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                                            Excluir
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@include('admin.cargos.partials.modal-criar')
@include('admin.cargos.partials.modal-editar')
@endsection
