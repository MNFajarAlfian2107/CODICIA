{{-- Shared tracking progress for the order and public tracking pages. --}}
<div class="track-hero {{ $progress['cancelled'] ? 'track-cancelled' : '' }}">
    <div class="track-hero-top">
        <span class="track-kicker"><span class="track-live-dot" aria-hidden="true"></span> Status pesanan</span>
    </div>
    <h3>{{ $progress['title'] }}</h3>
    @if($progress['description'])
        <p class="muted">{{ $progress['description'] }}</p>
    @endif
    <div class="track-estimate">
        <span>{{ $progress['final'] ? 'Status pengiriman' : 'Estimasi tiba' }}</span>
        <b>{{ $progress['eta'] }}</b>
    </div>
    @if($progress['updated_at'])
        <small class="muted">Terakhir diperbarui {{ $progress['updated_at']->format('d M Y, H:i') }} WIB</small>
    @endif
</div>
<ol class="track-stages" aria-label="Tahap pengiriman">
    @foreach($progress['stages'] as $s)
        <li class="track-step {{ $s['done'] ? 'is-done' : '' }} {{ $s['current'] ? 'is-current' : '' }}" @if($s['current']) aria-current="step" @endif>
            <span class="track-step-line" aria-hidden="true"></span>
            <span class="track-step-icon" aria-hidden="true">{{ $s['done'] ? '✓' : $loop->iteration }}</span>
            <small>{{ $s['label'] }}</small>
            <span class="sr-only">{{ $s['done'] ? 'Tercapai' : 'Belum tercapai' }}</span>
        </li>
    @endforeach
</ol>
