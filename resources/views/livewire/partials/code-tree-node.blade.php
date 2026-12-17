@foreach ($nodes as $node)
    @if ($node['type'] === 'dir')
        @php
            $containsSelected = $selectedPath !== '' && str_starts_with($selectedPath, $node['path'].'/');
            $defaultOpen = $containsSelected || $search !== '' || in_array($node['path'], ['routes', 'app', 'app/Http', 'app/Http/Controllers', 'app/Models', 'src', 'src/views', 'src/router'], true);
        @endphp
        <details @if ($defaultOpen) open @endif class="group">
            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded px-2 py-1 text-xs font-medium text-school-dark hover:bg-school-subtle">
                <span class="inline-block w-3 text-center text-[10px] text-school-muted transition-transform group-open:rotate-90" aria-hidden="true">&#9656;</span>
                <span class="truncate">{{ $node['name'] }}/</span>
            </summary>
            <div class="ml-3 border-l border-school-border pl-2">
                @include('livewire.partials.code-tree-node', [
                    'nodes' => $node['children'],
                    'selectedPath' => $selectedPath,
                    'search' => $search,
                    'commentCountsByFile' => $commentCountsByFile,
                ])
            </div>
        </details>
    @else
        @php
            $isSelected = $selectedPath === $node['path'];
            $commentCount = $commentCountsByFile[$node['path']] ?? 0;
        @endphp
        <button
            type="button"
            wire:click="selectFile('{{ addslashes($node['path']) }}')"
            class="flex w-full items-center justify-between gap-2 rounded px-2 py-1.5 text-left text-xs transition-colors {{ $isSelected
                ? 'bg-school-dark font-semibold text-white'
                : 'text-school-dark hover:bg-school-subtle' }}"
        >
            <span class="flex min-w-0 items-center gap-1.5">
                @if ($node['is_key'])
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $isSelected ? 'bg-school-primary' : 'bg-school-primary/80' }}" aria-hidden="true"></span>
                @else
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $isSelected ? 'bg-white/40' : 'bg-school-border' }}" aria-hidden="true"></span>
                @endif
                <span class="truncate font-mono text-[11px]">{{ $node['name'] }}</span>
            </span>
            @if ($commentCount > 0)
                <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $isSelected ? 'bg-school-primary text-white' : 'bg-amber-100 text-amber-900' }}">
                    {{ $commentCount }}
                </span>
            @endif
        </button>
    @endif
@endforeach
