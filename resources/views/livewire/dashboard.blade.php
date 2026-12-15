<div x-data="{ sidebarOpen: false, sidebarHidden: (() => { try { return localStorage.getItem('sv_sidebar_hidden') === '1'; } catch (e) { return false; } })(), toggleSidebar() { this.sidebarHidden = !this.sidebarHidden; try { localStorage.setItem('sv_sidebar_hidden', this.sidebarHidden ? '1' : '0'); } catch (e) {} } }" @keydown.escape.window="sidebarOpen = false" class="{{ ($embedded ?? false) ? '' : 'min-h-screen bg-[radial-gradient(circle_at_top_left,_#dff5e5,_transparent_36%),linear-gradient(135deg,_#f7fbf5,_#eef7f1)]' }}">
    @if ($embedded ?? false)
        @include('livewire.partials.dashboard-content')
    @else
        @include('livewire.partials.portal-shell', ['unwrapRoot' => true])
    @endif
</div>
