<div class="courier-track" style="margin-top:14px">
    <h3>Data dari kurir {{ $courier['courier'] ?? '' }}</h3>
    <p class="muted">
        Status: <b>{{ $courier['status'] ?? '-' }}</b>
        @if(!empty($courier['origin'])) · Asal: {{ $courier['origin'] }} @endif
        @if(!empty($courier['destination'])) · Tujuan: {{ $courier['destination'] }} @endif
    </p>

    @if(empty($courier['events']))
        <p class="muted">Belum ada riwayat dari kurir.</p>
    @else
        <ol class="timeline" aria-label="Riwayat dari kurir">
            @foreach($courier['events'] as $e)
                <li class="{{ $loop->first ? 'is-current' : '' }}">
                    <span class="tl-dot" aria-hidden="true"></span>
                    <div>
                        <b>{{ $e['title'] }}</b>
                        <small class="muted">
                            @if($e['at']) {{ \Carbon\Carbon::parse($e['at'])->format('d M Y, H:i') }} WIB @endif
                            @if($e['city']) · {{ $e['city'] }} @endif
                        </small>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
