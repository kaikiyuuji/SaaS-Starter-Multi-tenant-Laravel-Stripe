@props(['for'])

@error($for)
    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
@enderror
