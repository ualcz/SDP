@extends('layouts.app')

@section('content')
<div style="max-width: 1100px; margin: 24px auto; padding: 0 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="margin: 0; font-size: 1.6rem; font-weight: 700; color: #111827;">Configurações do Sistema</h2>
            <p style="margin: 4px 0 0; font-size: 0.9rem; color: #6b7280;">Selecione uma área para gerenciar setores, usuários ou cargos e permissões.</p>
        </div>
        <x-btn-voltar />
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
        <a href="{{ route('admin.setores.index') }}"
           style="display: block; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.15s, border-color 0.15s;">
            <div style="width: 44px; height: 44px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h3 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 700; color: #111827;">Setores e Assuntos</h3>
            <p style="margin: 0; font-size: 0.875rem; color: #6b7280; line-height: 1.4;">Gerencie setores, objetos de requerimento, documentos exigidos e responsáveis.</p>
        </a>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.users.index') }}"
               style="display: block; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.15s, border-color 0.15s;">
                <div style="width: 44px; height: 44px; border-radius: 10px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                </div>
                <h3 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 700; color: #111827;">Usuários</h3>
                <p style="margin: 0; font-size: 0.875rem; color: #6b7280; line-height: 1.4;">Visualize e cadastre servidores, professores e administradores do sistema.</p>
            </a>
        @endif

        @if(auth()->user()->temPermissao('gerenciar_cargos'))
            <a href="{{ route('admin.cargos.index') }}"
               style="display: block; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.15s, border-color 0.15s;">
                <div style="width: 44px; height: 44px; border-radius: 10px; background: #fef2f2; color: #dc2626; display: flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <h3 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 700; color: #111827;">Cargos e Permissões</h3>
                <p style="margin: 0; font-size: 0.875rem; color: #6b7280; line-height: 1.4;">Crie cargos, defina permissões de acesso e atribua aos servidores.</p>
            </a>
        @endif
    </div>
</div>
@endsection
