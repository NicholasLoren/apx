{{-- APX UI · Textarea --}}
@props(['rows' => 4, 'invalid' => false])

<textarea rows="{{ $rows }}"
          @if ($invalid) aria-invalid="true" @endif
          {{ $attributes->class('min-h-24 resize-y px-3 py-2.5 block w-full rounded border border-input bg-card text-base text-foreground shadow-inset transition-[border-color,box-shadow] duration-150
           placeholder:text-muted-foreground
           focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20
           disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70
           aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20') }}>{{ $slot }}</textarea>
