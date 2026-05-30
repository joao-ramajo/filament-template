<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Fluxo de acordos
        </x-slot>

        <x-slot name="description">
            Acompanhe o avanço das negociações, pagamentos e finalizações no período selecionado.
        </x-slot>

        <div class="space-y-6">
            @foreach ($groups as $group)
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $group['title'] }}
                        </h3>

                        <div class="h-px flex-1 bg-gray-200 dark:bg-white/10"></div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        @foreach ($group['stats'] as $stat)
                            <article @class([
                                'rounded-xl border p-4 shadow-sm',
                                'border-info-200 bg-info-50/70 dark:border-info-500/30 dark:bg-info-500/10' => $stat['color'] === 'info',
                                'border-success-200 bg-success-50/70 dark:border-success-500/30 dark:bg-success-500/10' => $stat['color'] === 'success',
                                'border-warning-200 bg-warning-50/70 dark:border-warning-500/30 dark:bg-warning-500/10' => $stat['color'] === 'warning',
                                'border-danger-200 bg-danger-50/70 dark:border-danger-500/30 dark:bg-danger-500/10' => $stat['color'] === 'danger',
                            ])>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-200">
                                    {{ $stat['label'] }}
                                </p>

                                <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">
                                    {{ number_format($stat['count'], 0, ',', '.') }}
                                </p>

                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $stat['description'] }}
                                </p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
