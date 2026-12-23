@foreach($cargos as $cargo)
    <x-modal id="modal-editar-cargo-{{ $cargo->id }}" title="Editar Cargo: {{ $cargo->nome }}">
        <form action="{{ route('admin.cargos.update', $cargo->id) }}" method="POST" id="formEditarCargo{{ $cargo->id }}">
            @csrf
            @method('PUT')
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.85rem; color: #374151; margin-bottom: 5px;">Nome do Cargo *</label>
                    <input type="text" name="nome" value="{{ $cargo->nome }}" required
                           style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box; font-size: 0.9rem;">
                </div>
                @if(auth()->user()->isAdmin())
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 12px;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 0.875rem; color: #b91c1c; cursor: pointer;">
                        <input type="checkbox" name="is_admin" value="1" {{ $cargo->is_admin ? 'checked' : '' }}>
                        Administrador (acesso total)
                    </label>
                </div>
                @endif
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.85rem; color: #374151; margin-bottom: 8px;">Permissões:</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 8px;">
                        @foreach($permissoesDisponiveis as $chave => $rotulo)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #374151; background: #f9fafb; border: 1px solid #e5e7eb; padding: 8px 10px; border-radius: 6px; cursor: pointer;">
                                <input type="checkbox" name="permissoes[]" value="{{ $chave }}"
                                       {{ ($cargo->is_admin || in_array($chave, $cargo->permissoes ?? [], true)) ? 'checked' : '' }}>
                                <span>{{ $rotulo }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" data-modal-close
                    style="padding: 8px 16px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #374151; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Cancelar
            </button>
            <button type="submit" form="formEditarCargo{{ $cargo->id }}"
                    style="padding: 8px 18px; border-radius: 8px; border: none; background: #0284c7; color: #fff; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                Salvar Alterações
            </button>
        </x-slot:footer>
    </x-modal>
@endforeach
