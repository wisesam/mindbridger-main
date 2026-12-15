{{-- Include as HTML inside bilingualReaderModal, outside scripts and audio-ready conditions. --}}
@php
    $mbAudioDebug = null;
    if (config('app.debug') && app()->environment('local')
        && in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)) {
        try {
            $mbAudioDebug = \App\Support\BookAudioAvailability::diagnostics();
        } catch (\Throwable $e) {
            $mbAudioDebug = ['ready' => false, 'checks' => [[
                'name' => 'Diagnostics execution', 'ok' => false,
                'detail' => 'Diagnostic checker failed (' . get_class($e) . '). Check the installed support class.',
            ]]];
        }
    }
@endphp
@if(is_array($mbAudioDebug))
    <details class="alert {{ !empty($mbAudioDebug['ready']) ? 'alert-success' : 'alert-warning' }} py-2 px-3 mb-2 mb-audio-diagnostics" @if(empty($mbAudioDebug['ready'])) open @endif>
        <summary>
            {{ !empty($mbAudioDebug['ready']) ? 'Audio server ready — local diagnostics' : 'Audio unavailable — local diagnostics' }}
        </summary>
        @foreach(($mbAudioDebug['checks'] ?? []) as $mbCheck)
            @php($mbOk = $mbCheck['ok'] ?? null)
            <div class="small mt-1">
                <strong class="{{ $mbOk === null ? 'text-muted' : ($mbOk ? 'text-success' : 'text-danger') }}">
                    {{ $mbOk === null ? 'SKIPPED' : ($mbOk ? 'OK' : 'FAILED') }} · {{ $mbCheck['name'] ?? 'Check' }}
                </strong>
                @if(!empty($mbCheck['detail']))
                    <pre class="small mb-1" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $mbCheck['detail'] }}</pre>
                @endif
            </div>
        @endforeach
    </details>
@endif
