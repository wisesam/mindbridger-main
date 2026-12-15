@if ($isAdmin)
    <details data-mb-audio-check="v2" @if ($mbExpand) open @endif
        style="background:#fff;color:#17324b;border:1px solid #94a3b8;border-radius:6px;padding:6px 10px;font:14px/1.5 system-ui;max-height:45vh;overflow:auto;overflow-wrap:anywhere">
        <summary style="cursor:pointer;font-weight:600">
            Audio diagnostics · {{ $mbViewName }} · {{ $mbAudioReady ? 'Ready' : 'Unavailable' }}
        </summary>
        @if ($mbReport)
            @forelse ($mbReport['checks'] as $check)
                <div style="border-top:1px solid #dae3ea;margin-top:6px">
                    <strong>{{ $check['ok'] === null ? 'INFO' : ($check['ok'] ? 'OK' : 'FAILED') }} · {{ $check['name'] }}</strong>
                    <pre style="white-space:pre-wrap;overflow-wrap:anywhere;color:#233b50;margin:0">{{ $check['detail'] }}</pre>
                </div>
            @empty
                <p>Diagnostics could not run. Check BookAudioAvailability.php and the Laravel log.</p>
            @endforelse
            @if (!$mbAudioReady && !empty($mbReport['ready']))
                <p>The live probe passed. Reload after 60 seconds to refresh the readiness cache.</p>
            @endif
        @endif
        <a href="{{ request()->fullUrlWithQuery(['audio_debug' => '1']) }}">Run fresh checks</a>
    </details>
@elseif (request()->query('audio_debug') === '1')
    <p role="status" style="background:white;color:#334155;padding:8px">Audio check · {{ $mbViewName }} · {{ $mbAudioReady ? 'Ready' : 'Unavailable' }}. Sign in as an administrator for technical details.</p>
@endif
