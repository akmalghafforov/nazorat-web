<x-layouts.app :title="__('Audit log')">
    <x-page-header :title="__('Audit log')" />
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
                @foreach ($activities as $activity)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-2 text-slate-600">{{ $activity->created_at->format('d.m.Y H:i') }}</td>
                        <td class="px-4 py-2">{{ $activity->causer?->name ?? '—' }}</td>
                        <td class="px-4 py-2">{{ __('audit.'.$activity->description) }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $activity->subject_type ? class_basename($activity->subject_type).' #'.$activity->subject_id : '—' }}</td>
                        <td class="px-4 py-2 text-xs text-slate-600">
                            @foreach (($activity->properties['attributes'] ?? []) as $field => $value)
                                <div><span class="text-slate-400">{{ $field }}:</span> {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $activities->links() }}</div>
</x-layouts.app>
