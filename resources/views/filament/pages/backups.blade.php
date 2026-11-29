<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Cópias guardadas</x-slot>
        <x-slot name="description">
            Um backup automático por dia às 03:30, guardado por {{ config('stigmacult.backup.keep_days') }} dias.
            Cada arquivo tem a base de dados e todas as imagens enviadas.
        </x-slot>

        @php($backups = $this->getBackups())

        @if (empty($backups))
            <p class="text-sm text-gray-500">Ainda não há backups. Use o botão "Fazer backup agora".</p>
        @else
            <div class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($backups as $backup)
                    <div class="flex items-center gap-4 py-3" wire:key="{{ $backup['name'] }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-mono text-sm">{{ $backup['name'] }}</p>
                            <p class="text-xs text-gray-500">{{ $backup['date'] }} · {{ $backup['size'] }}</p>
                        </div>
                        <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $backup['name'] }}')">
                            Baixar
                        </x-filament::button>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
