@php
    use App\Models\Institution;
    use App\Models\Report;
    use App\Models\Substance;
    use App\Models\User;

    /** Link to the record the entry is about, when it still exists and the viewer may open it. */
    $recordLink = function ($activity) {
        $subject = $activity->subject;
        return match (true) {
            $subject instanceof Institution => route('institutions.show', $subject),
            $subject instanceof Report => route('reports.show', $subject),
            $subject instanceof Substance && auth()->user()->can('update', $subject) => route('substances.edit', $subject),
            $subject instanceof User && auth()->user()->can('update', $subject) => route('users.edit', $subject),
            default => null,
        };
    };
    $recordName = function ($activity) {
        $subject = $activity->subject;
        return match (true) {
            $subject instanceof Institution => $subject->displayName(),
            $subject instanceof Report => $subject->institution_name.' · '.$subject->title(),
            $subject instanceof Substance => trim($subject->name.' '.$subject->strength),
            $subject instanceof User => $subject->name,
            default => null,
        };
    };
    $ownLabels = [
        'is_active' => __('Active'), 'strength' => __('Strength'), 'inn' => __('International name (INN)'),
        'status' => __('Status'), 'review_comment' => __('Comment from the supervision service'),
    ];
    $fieldLabel = fn (string $field) => $ownLabels[$field]
        ?? (\Illuminate\Support\Facades\Lang::has('validation.attributes.'.$field) ? __('validation.attributes.'.$field) : $field);
@endphp
<x-layouts.app :title="__('Audit log')">
    <x-page-header :title="__('Audit log')" />

    <form method="GET" class="mb-2 grid items-end gap-3 sm:grid-cols-2 md:grid-cols-4">
        <x-search-select name="user" :options="$users" :value="$filters['user'] ?? null" :placeholder="__('All users')" data-autosubmit />
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="{{ __('From date') }}" title="{{ __('From date') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="{{ __('To date') }}" title="{{ __('To date') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <div class="flex items-center gap-3">
            <x-button variant="secondary">{{ __('Filter') }}</x-button>
            @if (array_filter($filters))
                <a href="{{ route('audit') }}" class="text-sm text-sky-700 hover:underline">{{ __('Reset filters') }}</a>
            @endif
        </div>
    </form>
    <p class="mb-4 text-xs text-slate-500">{{ __('Found: :count', ['count' => $activities->total()]) }}</p>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Time') }}</th>
                    <th class="px-4 py-3">{{ __('User') }}</th>
                    <th class="px-4 py-3">{{ __('Action') }}</th>
                    <th class="px-4 py-3">{{ __('Record') }}</th>
                    <th class="px-4 py-3">{{ __('Changes') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 align-top">
                @forelse ($activities as $activity)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-2 text-slate-600">{{ $activity->created_at->format('d.m.Y H:i') }}</td>
                        <td class="px-4 py-2">{{ $activity->causer?->name ?? '—' }}</td>
                        <td class="px-4 py-2">{{ __('audit.'.$activity->description) }}</td>
                        <td class="px-4 py-2 text-slate-600">
                            @if ($activity->subject_type)
                                <div class="text-xs text-slate-400">{{ $subjects[$activity->subject_type] ?? class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</div>
                                @if ($name = $recordName($activity))
                                    @if ($link = $recordLink($activity))
                                        <a href="{{ $link }}" class="text-sky-700 hover:underline">{{ $name }}</a>
                                    @else
                                        {{ $name }}
                                    @endif
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-2 text-xs text-slate-600">
                            @foreach (($activity->properties['attributes'] ?? []) as $field => $value)
                                <div><span class="text-slate-400">{{ $fieldLabel($field) }}:</span> {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('Nothing found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $activities->links() }}</div>
</x-layouts.app>
