@php
    $mbTreeNode = $mbTreeNodes[$mbNodeId];
    $mbNodeHasChildren = !empty($mbTreeNode['children']);
    $mbNodeOpen = $mbNodeHasChildren && isset($mbTreeExpanded[$mbNodeId]);
    $mbHeadingId = 'mbTocHeading' . $mbNodeId;
    $mbCollapseId = 'mbTocCollapse' . $mbNodeId;
    $mbNodeStatus = $mbTreeNode['status'];
    $mbNodeIsGroup = $mbTreeNode['navigation_only'];
    $mbNodeCanOpen = $mbTreeNode['readable'] && !$mbNodeIsGroup;
    // Preserve the old bookmark even if this row is now a navigation-only group.
    $mbStaticBookmark = ($mbTocArchived || $mbNodeIsGroup) && $mbTocResume !== null
        && (string) $mbTreeNode['idx'] === (string) $mbTocResume;
@endphp
<div class="{{ $mbNodeDepth === 0 ? 'card' : 'mb-toc-node' }}">
    <div class="mb-toc-row {{ $mbNodeDepth === 0 ? 'card-header' : 'list-group-item' }}{{ $mbStaticBookmark ? ' mb-resume-row' : '' }}" id="{{ $mbHeadingId }}" data-mb-toc-row-idx="{{ $mbTreeNode['idx'] }}" @if($mbNodeIsGroup) data-mb-toc-group="1" @endif>
        @if($mbNodeHasChildren)
            <button type="button" class="btn btn-link mb-toc-label mb-toc-toggle{{ $mbNodeOpen ? '' : ' collapsed' }}"
                    data-toggle="collapse" data-target="#{{ $mbCollapseId }}"
                    aria-expanded="{{ $mbNodeOpen ? 'true' : 'false' }}" aria-controls="{{ $mbCollapseId }}">
        @else
            <span class="mb-toc-label">
        @endif
            @if($mbTreeNode['summary'])
                <span class="badge badge-olive mr-1" title="{{ __('Summary') }}"><i class="fas fa-file-lines" aria-hidden="true"></i><span class="sr-only">{{ __('Summary') }}</span></span>
            @endif
            @if($mbTocHistory)
                <span data-mb-status-idx="{{ $mbTreeNode['idx'] }}" class="badge {{ $mbNodeStatus === 'in_progress' ? 'badge-warning' : ($mbNodeStatus === 'completed' ? 'badge-success' : '') }}">{{ $mbNodeStatus === 'in_progress' ? __('Reading..') : ($mbNodeStatus === 'completed' ? __('Done :)') : '') }}</span>
            @endif
            {{ $mbTreeNode['title'] }}
            @if($mbStaticBookmark)<span class="badge badge-info ml-1 mb-resume-badge">{{ __('Last opened') }}</span>@endif
            @if($mbTreeNode['readable'])
                <span class="badge badge-secondary ml-1">{{ (int) $mbTreeNode['start'] === (int) $mbTreeNode['end'] ? 'p. ' . $mbTreeNode['start'] : 'pp. ' . $mbTreeNode['start'] . '–' . $mbTreeNode['end'] }}</span>
            @endif
        @if($mbNodeHasChildren)
            </button>
        @else
            </span>
        @endif

        @if($mbNodeCanOpen && $mbTocArchived)
            <button type="button" class="btn btn-sm btn-outline-secondary mb-toc-go" disabled title="{{ __('Original PDF unavailable') }}">{{ __('Unavailable') }}</button>
        @elseif($mbNodeCanOpen)
            <button type="button" class="btn btn-sm mb-toc-go {{ $mbNodeDepth === 0 ? 'btn-primary' : 'btn-outline-secondary' }}"
                    data-idx="{{ $mbTreeNode['idx'] }}"
                    data-start="{{ $mbTreeNode['start'] }}"
                    data-end="{{ $mbTreeNode['end'] }}"
                    data-rf="{{ $rfiles[0] ?? '' }}"
                    data-rid="{{ $book->rid }}"
                    data-status="{{ $mbNodeStatus }}"
                    data-start_time="{{ $mbTreeNode['start_time'] }}"
                    data-end_time="{{ $mbTreeNode['end_time'] }}"
                    data-summary="{{ $mbTreeNode['summary'] ? '1' : '' }}"
                    data-mb-toc-title="{{ $mbTreeNode['title'] }}"
                    onclick="goToPage(this)">
                @if($mbNodeDepth === 0)
                    {{ __('Go to page') }}
                @else
                    {{ (int) $mbTreeNode['start'] === (int) $mbTreeNode['end'] ? 'p. ' . $mbTreeNode['start'] : 'pp. ' . $mbTreeNode['start'] . '–' . $mbTreeNode['end'] }}
                @endif
            </button>
        @endif
    </div>
    @if($mbTocArchived && ($mbTreeNode['start_time'] || $mbTreeNode['end_time'] || $mbTreeNode['summary']))
        <details class="small px-3 py-1">
            <summary>{{ __('Saved reading details') }}</summary>
            @if($mbTreeNode['start_time'])<div>{{ __('Start') }}: {{ $mbTreeNode['start_time'] }}</div>@endif
            @if($mbTreeNode['end_time'])<div>{{ __('Finish') }}: {{ $mbTreeNode['end_time'] }}</div>@endif
            @if($mbTreeNode['summary'])
                <div class="mt-1" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ is_string($mbTreeNode['summary_text']) ? $mbTreeNode['summary_text'] : json_encode($mbTreeNode['summary_text'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</div>
            @endif
        </details>
    @endif
    @if($mbNodeHasChildren)
        <div id="{{ $mbCollapseId }}" class="collapse{{ $mbNodeOpen ? ' show' : '' }}" aria-labelledby="{{ $mbHeadingId }}">
            <div class="mb-toc-children">
                @foreach($mbTreeNode['children'] as $mbChildId)
                    @include('shared.book_toc_node', ['mbNodeId' => $mbChildId, 'mbNodeDepth' => $mbNodeDepth + 1])
                @endforeach
            </div>
        </div>
    @endif
</div>
