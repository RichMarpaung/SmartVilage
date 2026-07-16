@props(['rows' => 3])

<textarea rows="{{ $rows }}"
          {{ $attributes->class('w-full rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-medium text-stone-700 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100') }}>{{ $slot }}</textarea>
