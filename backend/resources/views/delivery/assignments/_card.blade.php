@php
    /** @var \App\Models\DeliveryAssignment $assignment */
    $chipClass = 'chip-' . $assignment->status->value;
    $actionLabel = match ($assignment->status) {
        \App\Enums\DeliveryAssignmentStatus::Assigned => __('delivery.assignments.accept'),
        \App\Enums\DeliveryAssignmentStatus::Accepted => __('delivery.dashboard.mark_picked_up'),
        \App\Enums\DeliveryAssignmentStatus::PickedUp => __('delivery.assignments.confirm_delivery'),
        default => __('delivery.dashboard.view'),
    };
@endphp
<a href="{{ route('delivery.assignments.show', $assignment->id) }}"
    class="flex items-center gap-3 d-card min-h-16 hover:bg-gray-50 transition-colors">
    <div class="flex flex-1 min-w-0 items-start justify-between">
        <div class="flex-1 min-w-0">
            <p class="font-semibold text-base truncate" dir="ltr">
                #{{ $assignment->subOrder?->sub_order_number ?? substr($assignment->id, 0, 8) }}
            </p>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $assignment->subOrder?->items?->count() ?? '?' }} {{ __('delivery.assignments.items') }}
                @if($assignment->assigned_at)
                    · {{ $assignment->assigned_at->format('H:i') }}
                @endif
            </p>
        </div>
        <span class="chip {{ $chipClass }} ms-2 flex-shrink-0">
            {{ $assignment->status->label() }}
        </span>
    </div>
    <svg class="size-5 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
</a>
