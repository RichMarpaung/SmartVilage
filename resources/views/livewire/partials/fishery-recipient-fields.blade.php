<label><span class="mb-2 block text-sm font-bold">Jenis Pengelola/Penerima</span><x-select wire:model.live="form.recipient_type"><option value="ACTOR">Pelaku</option><option value="GROUP">Kelompok</option></x-select></label>
@if(($form['recipient_type']??'ACTOR')==='ACTOR')
    <label><span class="mb-2 block text-sm font-bold">Pelaku Perikanan</span><x-select wire:model="form.fishery_actor_id"><option value="">Pilih pelaku</option>@foreach($actors as $a)<option value="{{ $a->id }}">{{ $a->resident->full_name }}</option>@endforeach</x-select></label>
@else
    <label><span class="mb-2 block text-sm font-bold">Kelompok</span><x-select wire:model="form.fishery_group_id"><option value="">Pilih kelompok</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-select></label>
@endif
