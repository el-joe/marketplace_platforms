{{-- AI-00 control centre: provider, budget, usage per feature, search-by-photo coverage, assistant needs, prices --}}
@php $canManage = auth('admin')->user()?->can('ai.manage'); @endphp

<div class="space-y-6">
    {{-- Provider / budget --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.provider') }}</p>
            <p class="mt-1 text-lg font-semibold text-gray-900">{{ $platform['provider'] === 'openai' ? __('ai.dashboard.provider_openai') : __('ai.dashboard.provider_mock') }}</p>
            @if($platform['provider'] === 'openai' && ! $platform['key_set'])
                <p class="mt-1 text-xs text-red-600">{{ __('ai.dashboard.key_missing') }}</p>
            @endif
            @unless($platform['enabled'])
                <p class="mt-1 text-xs text-red-600">{{ __('ai.dashboard.kill_switch_off') }}</p>
            @endunless
            <a href="{{ route('admin.settings.index') }}#integrations" class="mt-2 inline-block text-xs font-medium text-primary-600 hover:underline">{{ __('ai.dashboard.settings_link') }} →</a>
        </div>
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.spend_month') }}</p>
            <p class="mt-1 text-lg font-semibold text-gray-900">${{ number_format($platform['budget']['spent_usd'], 2) }}</p>
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.budget') }}: {{ $platform['budget']['cap_usd'] > 0 ? '$'.number_format($platform['budget']['cap_usd'], 0).' ('.$platform['budget']['percent'].'%)' : __('ai.dashboard.no_cap') }}</p>
            @if($platform['budget']['percent'] !== null)
                <div class="mt-2 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full {{ $platform['budget']['percent'] >= 80 ? 'bg-red-500' : 'bg-violet-500' }}" style="width: {{ min(100, $platform['budget']['percent']) }}%"></div></div>
            @endif
        </div>
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.calls_month') }}</p>
            <p class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($platform['calls']) }}</p>
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.errors_month') }}: {{ number_format($platform['problems']) }}</p>
        </div>
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.image_search') }}</p>
            <p class="mt-1 text-sm text-gray-900">{{ __('ai.dashboard.embedding_coverage', $platform['coverage']) }}</p>
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.searches_month') }}: {{ number_format($platform['image_searches']) }}</p>
            @if($canManage)
                <form method="POST" action="{{ route('admin.ai.embeddings.backfill') }}" class="mt-2">@csrf
                    <button class="rounded-lg border border-violet-300 px-2.5 py-1 text-xs font-medium text-violet-700 hover:bg-violet-50">{{ __('ai.dashboard.backfill') }}</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Usage by feature --}}
    <div class="rounded-2xl border bg-white p-5">
        <h2 class="mb-3 font-semibold text-gray-700">{{ __('ai.dashboard.by_feature') }}</h2>
        <div class="table-responsive">
            <table class="min-w-full text-sm">
                <thead><tr class="border-b text-start text-gray-500">
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.feature') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.status') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.calls') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.tokens') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.cost_usd') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach($platform['by_feature'] as $row)
                    <tr>
                        <td class="py-2">{{ $row['feature']->label() }}</td>
                        <td class="py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $row['enabled'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $row['enabled'] ? __('ai.dashboard.enabled') : __('ai.dashboard.disabled') }}</span></td>
                        <td class="py-2">{{ number_format($row['calls']) }}</td>
                        <td class="py-2 text-gray-500" dir="ltr">{{ number_format($row['tokens_in']) }} / {{ number_format($row['tokens_out']) }}</td>
                        <td class="py-2 font-semibold" dir="ltr">${{ number_format($row['cost'], 4) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        {{-- Assistant needs without results --}}
        <div class="rounded-2xl border bg-white p-5">
            <h2 class="font-semibold text-gray-700">{{ __('ai.dashboard.assistant') }}</h2>
            <p class="text-xs text-gray-500">{{ __('ai.dashboard.conversations_month') }}: {{ number_format($platform['conversations']) }}</p>
            <h3 class="mt-3 text-sm font-medium text-gray-700">{{ __('ai.dashboard.zero_result_needs') }}</h3>
            <ul class="mt-1 space-y-1 text-sm text-gray-600">
                @forelse($platform['zero_needs'] as $need)
                    <li class="flex justify-between gap-2"><span>{{ $need->last_intent }}</span><span class="text-xs text-gray-400">{{ $need->last_message_at?->diffForHumans() }}</span></li>
                @empty
                    <li class="text-gray-400">{{ __('ai.dashboard.none') }}</li>
                @endforelse
            </ul>
        </div>
        {{-- Photo searches without results --}}
        <div class="rounded-2xl border bg-white p-5">
            <h2 class="font-semibold text-gray-700">{{ __('ai.dashboard.zero_result_searches') }}</h2>
            <ul class="mt-2 space-y-1 text-sm text-gray-600">
                @forelse($platform['zero_image_searches'] as $q)
                    <li class="flex justify-between gap-2"><span>{{ app()->getLocale() === 'ar' ? ($q->query_text_ar ?: $q->query_text_en) : $q->query_text_en }}</span><span class="text-xs text-gray-400">{{ $q->created_at?->diffForHumans() }}</span></li>
                @empty
                    <li class="text-gray-400">{{ __('ai.dashboard.none') }}</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Recent calls --}}
    <div class="rounded-2xl border bg-white p-5">
        <h2 class="mb-3 font-semibold text-gray-700">{{ __('ai.dashboard.recent_calls') }}</h2>
        <div class="table-responsive">
            <table class="min-w-full text-sm">
                <thead><tr class="border-b text-gray-500">
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.when') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.feature') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.operation') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.model') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.panel') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.status') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.latency') }}</th>
                    <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.cost_usd') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($platform['recent'] as $event)
                    <tr>
                        <td class="py-1.5 text-xs text-gray-500">{{ $event->created_at?->diffForHumans() }}</td>
                        <td class="py-1.5">{{ \App\Enums\AiFeature::tryFrom($event->feature)?->label() ?? $event->feature }}</td>
                        <td class="py-1.5 font-mono text-xs">{{ $event->operation }}</td>
                        <td class="py-1.5 font-mono text-xs" dir="ltr">{{ $event->model ?? '—' }}</td>
                        <td class="py-1.5 text-xs">{{ $event->panel }}</td>
                        <td class="py-1.5"><span class="rounded-full px-2 py-0.5 text-xs {{ $event->status === 'ok' ? 'bg-green-100 text-green-700' : ($event->status === 'blocked' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ $event->status }}{{ $event->error_code ? ' · '.$event->error_code : '' }}</span></td>
                        <td class="py-1.5 text-xs" dir="ltr">{{ number_format($event->latency_ms) }} ms</td>
                        <td class="py-1.5 text-xs" dir="ltr">${{ number_format($event->cost_usd_micros / 1_000_000, 5) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-3 text-center text-gray-400">{{ __('ai.dashboard.none') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Model prices --}}
    <div class="rounded-2xl border bg-white p-5">
        <h2 class="mb-3 font-semibold text-gray-700">{{ __('ai.dashboard.prices') }}</h2>
        <form method="POST" action="{{ route('admin.ai.prices.update') }}">
            @csrf
            <div class="table-responsive">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-gray-500">
                        <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.model') }}</th>
                        @foreach(['input_per_m' => 'price_input', 'cached_input_per_m' => 'price_cached', 'output_per_m' => 'price_output', 'image_input_per_m' => 'price_image_input', 'image_output_per_m' => 'price_image_output'] as $col => $label)
                            <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.'.$label) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @foreach($platform['prices'] as $price)
                        <tr>
                            <td class="py-1.5 font-mono text-xs" dir="ltr">{{ $price->model }}</td>
                            @foreach(['input_per_m', 'cached_input_per_m', 'output_per_m', 'image_input_per_m', 'image_output_per_m'] as $col)
                                <td class="py-1.5"><input type="number" step="0.0001" min="0" name="prices[{{ $price->id }}][{{ $col }}]" value="{{ $price->$col }}" @disabled(! $canManage) class="w-24 rounded-lg border-gray-300 py-1 text-xs" dir="ltr"></td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($canManage)
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <input name="new_model" placeholder="model-id" class="rounded-lg border-gray-300 py-1 text-xs" dir="ltr">
                    <button class="rounded-lg bg-violet-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-violet-700">{{ __('ai.dashboard.save_prices') }}</button>
                </div>
            @endif
        </form>
    </div>
</div>
