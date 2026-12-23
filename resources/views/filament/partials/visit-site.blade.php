@if (filament()->getId() === 'admin')
    <span class="tisilo-topbar-brand" aria-hidden="true">TISILO ERP</span>
@endif
<a class="tisilo-visit-site" href="{{ url('/') }}" target="_blank" rel="noopener noreferrer">
    <x-filament::icon icon="heroicon-o-globe-alt" />
    <span>Visit Site</span>
</a>
