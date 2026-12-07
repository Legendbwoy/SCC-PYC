@props([
    'name',
    'accept' => '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp',
    'multiple' => false,
    'required' => false,
    'label' => 'Click to select or drag & drop',
    'hint' => 'JPG, PNG, or WEBP',
    'compact' => false,
])

<div data-pyc-dropzone
     data-multiple="{{ $multiple ? '1' : '0' }}"
     class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 hover:border-[#1E549F] hover:bg-sky-50/40 transition-colors {{ $compact ? 'p-3' : 'p-4 sm:p-5' }} cursor-pointer select-none">
    <input type="file"
           name="{{ $name }}"
           accept="{{ $accept }}"
           @if($multiple) multiple @endif
           @if($required) required @endif
           class="sr-only"
           data-pyc-dropzone-input>

    <div class="flex flex-col items-center justify-center text-center gap-1.5 pointer-events-none" data-pyc-dropzone-prompt>
        <span class="{{ $compact ? 'h-8 w-8' : 'h-10 w-10' }} rounded-xl bg-[#0F2D59]/10 text-[#0F2D59] flex items-center justify-center">
            <svg class="{{ $compact ? 'h-4 w-4' : 'h-5 w-5' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
            </svg>
        </span>
        <p class="text-xs font-bold text-[#0F2D59]">{{ $label }}</p>
        <p class="text-[11px] text-slate-500">{{ $hint }}</p>
    </div>

    <div class="hidden mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2" data-pyc-dropzone-previews></div>
</div>
