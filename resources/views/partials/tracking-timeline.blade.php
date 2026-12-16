@if($events->isEmpty())
    <p class="muted">Belum ada riwayat pengiriman.</p>
@else
    @php($latestId = $events->first()->id)
    @foreach($events->groupBy(fn ($e) => $e->occurred_at->format('d M Y')) as $day => $list)
        <p class="tl-day" style="margin:16px 0 6px;font-weight:700">{{ $day }}</p>
        <ol class="timeline" aria-label="Riwayat {{ $day }}">
            @foreach($list as $e)
                <li class="{{ $e->id === $latestId ? 'is-current' : '' }}">
                    <span class="tl-dot" aria-hidden="true"></span>
                    <div>
                        <b>{{ $e->title }}</b>
                        @if($e->description)<p>{{ $e->description }}</p>@endif
                        <small class="muted">
                            {{ $e->occurred_at->format('H:i') }} WIB
                            @if($e->location) · {{ $e->location }} @endif
                        </small>
                    </div>
                </li>
            @endforeach
        </ol>
    @endforeach
@endif
