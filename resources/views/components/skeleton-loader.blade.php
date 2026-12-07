@props(['type' => 'card', 'count' => 1])

@if ($type === 'card')
    @for ($i = 0; $i < $count; $i++)
        <div class="bg-surface rounded-xl border border-line p-5 shadow-sm">
            <div class="skeleton-title mb-3"></div>
            <div class="space-y-2">
                <div class="skeleton-text"></div>
                <div class="skeleton-text w-5/6"></div>
            </div>
        </div>
    @endfor
@elseif ($type === 'table-row')
    @for ($i = 0; $i < $count; $i++)
        <tr class="border-b border-line">
            <td class="px-4 py-3"><div class="skeleton-avatar"></div></td>
            <td class="px-4 py-3"><div class="skeleton-text"></div></td>
            <td class="px-4 py-3"><div class="skeleton-text w-3/4"></div></td>
            <td class="px-4 py-3"><div class="skeleton-text w-1/2"></div></td>
        </tr>
    @endfor
@elseif ($type === 'stat-card')
    @for ($i = 0; $i < $count; $i++)
        <div class="bg-surface rounded-xl border border-line p-5 flex items-center gap-4 shadow-sm">
            <div class="skeleton-avatar"></div>
            <div class="flex-1">
                <div class="skeleton h-7 w-1/3 mb-2"></div>
                <div class="skeleton-text w-2/3"></div>
            </div>
        </div>
    @endfor
@elseif ($type === 'list-item')
    @for ($i = 0; $i < $count; $i++)
        <div class="flex items-center gap-3 p-3">
            <div class="skeleton-avatar"></div>
            <div class="flex-1 space-y-2">
                <div class="skeleton-text w-1/3"></div>
                <div class="skeleton-text w-1/2"></div>
            </div>
        </div>
    @endfor
@endif
