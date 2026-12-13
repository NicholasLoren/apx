{{-- APX UI · Textarea --}}
@props(['rows' => 4, 'invalid' => false])

<textarea rows="{{ $rows }}"
          @if ($invalid) aria-invalid="true" @endif
          {{ $attributes->class([
              'block w-full rounded border border-input bg-card px-3 py-2.5 text-base text-foreground shadow-xs sm:text-sm',
              'placeholder:text-muted-foreground',
              'focus-visible:border-ring focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-ring/30',
              'disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70',
              'aria-invalid:border-destructive',
          ]) }}>{{ $slot }}</textarea>
