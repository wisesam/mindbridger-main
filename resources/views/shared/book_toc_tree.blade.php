@php
    // Build a genuine hierarchy from the flat, ordered ToC. The original idx
    // stays unchanged for reading status, PDF ranges, and resume storage.
    $mbTocArchived = $mbTocArchived ?? false;
    $mbTreeInput = is_array($mbTocSource) ? $mbTocSource : (json_decode((string) $mbTocSource, true) ?: []);
    if (!is_array($mbTreeInput)) $mbTreeInput = [];
    $mbTreeNodes = [];
    $mbTreeRoots = [];
    $mbTreeStack = [];
    $mbTreeParents = [];
    $mbTreeExpanded = [];
    $mbTreeRequestedIdx = request()->query('idx');
    if (!is_string($mbTreeRequestedIdx) && !is_int($mbTreeRequestedIdx)) $mbTreeRequestedIdx = null;

    foreach ($mbTreeInput as $mbKey => $mbEntry) {
        if (!is_array($mbEntry)) continue;
        $mbLevel = max(1, (int) ($mbEntry['level'] ?? 1));
        $mbNodeId = count($mbTreeNodes);
        $mbStart = $mbEntry['start'] ?? $mbEntry['page'] ?? null;
        $mbEnd = $mbEntry['end'] ?? $mbEntry['page'] ?? $mbStart;
        $mbTreeNodes[$mbNodeId] = [
            'idx' => $mbEntry['idx'] ?? $mbKey,
            'title' => $mbEntry['title'] ?? 'Untitled',
            'level' => $mbLevel,
            'start' => $mbStart,
            'end' => $mbEnd,
            'readable' => (int) $mbStart > 0 && (int) $mbEnd >= (int) $mbStart,
            'status' => $mbTocHistory ? ($mbEntry['status'] ?? 'none') : 'none',
            'start_time' => $mbTocHistory ? ($mbEntry['start_time'] ?? '') : '',
            'end_time' => $mbTocHistory ? ($mbEntry['end_time'] ?? '') : '',
            'summary' => $mbTocHistory && !empty($mbEntry['summary']),
            'summary_text' => $mbTocHistory ? ($mbEntry['summary'] ?? null) : null,
            'children' => [],
        ];

        // Skipped levels are attached to the nearest preceding lower level.
        // Same-level entries are siblings, not children.
        while ($mbTreeStack && $mbTreeNodes[end($mbTreeStack)]['level'] >= $mbLevel) {
            array_pop($mbTreeStack);
        }
        $mbParent = $mbTreeStack ? end($mbTreeStack) : null;
        $mbTreeParents[$mbNodeId] = $mbParent;
        if ($mbParent === null) {
            $mbTreeRoots[] = $mbNodeId;
        } else {
            $mbTreeNodes[$mbParent]['children'][] = $mbNodeId;
        }
        $mbTreeStack[] = $mbNodeId;
    }

    // Calculate actual descendant depth, not the numeric level label.
    // A group with children AND grandchildren is a navigation heading only.
    // Reverse insertion order guarantees children were calculated first.
    foreach (array_reverse(array_keys($mbTreeNodes)) as $mbDepthNodeId) {
        $mbDepth = 0;
        foreach ($mbTreeNodes[$mbDepthNodeId]['children'] as $mbDepthChildId) {
            $mbDepth = max($mbDepth, 1 + $mbTreeNodes[$mbDepthChildId]['descendant_depth']);
        }
        $mbTreeNodes[$mbDepthNodeId]['descendant_depth'] = $mbDepth;
        $mbTreeNodes[$mbDepthNodeId]['navigation_only'] = $mbDepth >= 2;
    }

    // A read/active node and its ancestors are expanded, as is the saved
    // last-opened location (even when it has not been marked Started yet).
    // Unrelated groups and unvisited deeper branches remain collapsed.
    foreach ($mbTreeNodes as $mbNodeId => $mbNode) {
        $mbHasActivity = $mbTocHistory && (
            in_array($mbNode['status'], ['in_progress', 'completed', 'suspended'], true)
            || $mbNode['start_time'] !== '' || $mbNode['end_time'] !== ''
        );
        $mbIsBookmark = $mbNode['readable'] && $mbTocResume !== null
            && (string) $mbNode['idx'] === (string) $mbTocResume;
        $mbIsRequested = $mbNode['readable'] && $mbTreeRequestedIdx !== null
            && (string) $mbNode['idx'] === (string) $mbTreeRequestedIdx;
        if (!$mbHasActivity && !$mbIsBookmark && !$mbIsRequested) continue;
        for ($mbAncestor = $mbNodeId; $mbAncestor !== null; $mbAncestor = $mbTreeParents[$mbAncestor]) {
            $mbTreeExpanded[$mbAncestor] = true;
        }
    }
@endphp

<style>
    #tocAccordion .mb-toc-row { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.65rem .75rem; min-width:0; }
    #tocAccordion .mb-toc-row.card-header:not(.mb-resume-row) { background-color:#f7f7f7; }
    #tocAccordion .mb-toc-label { min-width:0; overflow-wrap:anywhere; text-align:left; white-space:normal; flex:1 1 auto; padding:0; }
    #tocAccordion .mb-toc-toggle { text-decoration:none; }
    #tocAccordion .mb-toc-toggle::before { content:"▾"; display:inline-block; width:1em; margin-right:.3rem; }
    #tocAccordion .mb-toc-toggle.collapsed::before { content:"▸"; }
    #tocAccordion .mb-toc-children { padding-left:.65rem; border-left:1px solid #e4e7eb; margin-left:.5rem; }
    #tocAccordion .mb-toc-go { flex:0 0 auto; white-space:nowrap; }
    @media(max-width:576px) {
        #tocAccordion .mb-toc-children { padding-left:.25rem; margin-left:.25rem; }
        #tocAccordion .mb-toc-row { padding:.5rem .35rem; gap:.25rem; }
    }
</style>
<div id="tocAccordion">
    @foreach($mbTreeRoots as $mbRootId)
        @include('shared.book_toc_node', ['mbNodeId' => $mbRootId, 'mbNodeDepth' => 0])
    @endforeach
</div>
