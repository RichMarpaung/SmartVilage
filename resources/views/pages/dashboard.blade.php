<x-layouts.app :title="isset($pageTitle) && $pageTitle !== 'Dashboard' ? $pageTitle.' - Mata KUAAT' : 'Dashboard - Mata KUAAT'">
    @if (isset($config))
        @include('livewire.partials.portal-shell', ['staticShell' => true])
    @else
        <livewire:dashboard />
    @endif
</x-layouts.app>
