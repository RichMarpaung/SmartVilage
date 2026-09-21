@props(['source', 'compact' => false])
@php($workflow = app(\App\Support\LetterWorkflow::class))
<p class="mt-2 text-xs font-semibold text-sky-800">{{ $workflow->description($source) }}</p>
@if(!$compact)
    @php($run = $workflow->run($source))
    @if($run)<ol class="mt-3 space-y-2 rounded-xl bg-stone-50 p-3 text-xs text-stone-600">@foreach($run->history as $event)<li><span class="font-semibold">{{ $event['event'] }}</span> · {{ $event['actor'] }} · {{ \App\Support\LocalTime::format($event['at']) }}@if(!empty($event['note']))<p class="mt-1">Catatan: {{ $event['note'] }}</p>@endif</li>@endforeach</ol>@endif
@endif
