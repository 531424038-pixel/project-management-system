<div class="tabs">
    <a href="{{ route('projects.show', $project) }}" class="tab {{ ($active ?? '') === 'show' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 11l3 3 8-8"></path><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"></path></svg>
        Aktivitas &amp; Dependensi
    </a>
    <a href="{{ route('projects.gantt', $project) }}" class="tab {{ ($active ?? '') === 'gantt' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h10"></path><path d="M7 12h11"></path><path d="M10 18h8"></path><path d="M3 3v18"></path></svg>
        Gantt Chart
    </a>
    <a href="{{ route('projects.cpm', $project) }}" class="tab {{ ($active ?? '') === 'cpm' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 3v18h18"></path><path d="M7 15l4-4 3 3 5-6"></path></svg>
        Analisis CPM
    </a>
    <a href="{{ route('projects.network', $project) }}" class="tab {{ ($active ?? '') === 'network' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="5" cy="6" r="2.5"></circle><circle cx="19" cy="6" r="2.5"></circle><circle cx="12" cy="18" r="2.5"></circle><path d="M7.5 6h9"></path><path d="M6 8.3l4.5 7.5"></path><path d="M18 8.3l-4.5 7.5"></path></svg>
        Network Diagram
    </a>
</div>
