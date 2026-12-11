{{-- Create ($group = null) or edit an option group. Old input comes back only to the form that was submitted. --}}
@php
    $key = $group?->id ?? 'new';
    $submitted = (string) old('_group') === (string) $key;
    $options = $submitted
        ? array_values(old('options', []))
        : ($group?->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'price' => (float) $o->price])->all() ?: [['id' => null, 'name' => '', 'price' => '']]);
@endphp

<form method="POST" action="{{ $group ? route('dashboard.product.optionGroup.update', $group->id) : route('dashboard.product.optionGroup.store') }}" class="space-y-4"
      x-data="{
          options: @js(collect($options)->map(fn ($o, $i) => [...$o, 'uid' => $i])->values()),
          next: {{ count($options) }},
          add() { this.options.push({ id: null, name: '', price: '', uid: this.next++ }) },
      }">
    @csrf
    @if ($group) @method('PUT') @endif
    <input type="hidden" name="_tab" value="option-groups">
    <input type="hidden" name="_group" value="{{ $key }}">

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_10rem]">
        <div>
            <label for="group-name-{{ $key }}" class="block text-sm font-medium">Group name</label>
            <input id="group-name-{{ $key }}" name="name" value="{{ $submitted ? old('name') : $group?->name }}" required maxlength="255" class="input mt-1.5" placeholder="e.g. Spice level">
        </div>
        <div>
            <label for="group-max-{{ $key }}" class="block text-sm font-medium">Max. choices</label>
            <input id="group-max-{{ $key }}" type="number" name="max_selection" min="0" max="50" value="{{ $submitted ? old('max_selection') : ($group?->max_selection ?: '') }}" class="input mt-1.5" placeholder="No limit">
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_required" value="1" @checked($submitted ? old('is_required') : $group?->is_required) class="rounded border-ink/20 text-brand-500 focus:ring-brand-500">
        Customers must choose at least one
    </label>

    <fieldset>
        <legend class="text-sm font-medium">Choices</legend>
        <div class="mt-2 space-y-2">
            <template x-for="(option, i) in options" :key="option.uid">
                <div class="flex items-center gap-2">
                    <input type="hidden" :name="`options[${i}][id]`" :value="option.id ?? ''">
                    <input :name="`options[${i}][name]`" x-model="option.name" required maxlength="255" class="input flex-1" placeholder="e.g. Extra hot" aria-label="Choice name">
                    <div class="relative w-28 shrink-0">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">+A$</span>
                        <input type="number" :name="`options[${i}][price]`" x-model="option.price" min="0" max="10000" step="0.01" class="input pl-11" placeholder="0.00" aria-label="Extra price">
                    </div>
                    <button type="button" class="btn-ghost shrink-0 !px-3 text-red-600" x-on:click="options.splice(i, 1)" x-show="options.length > 1" aria-label="Remove choice">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </template>
        </div>
        <button type="button" class="btn-ghost mt-2 !px-3 text-brand-600" x-on:click="add()"><i class="fa-solid fa-plus"></i>Add choice</button>
    </fieldset>

    <div class="flex flex-wrap justify-end gap-2 border-t border-ink/5 pt-4">
        @if ($group)
            <button type="button" class="btn-ghost" x-on:click="$dispatch('close-edit')">Cancel</button>
        @endif
        <button type="submit" class="btn-primary">{{ $group ? 'Save changes' : 'Create group' }}</button>
    </div>
</form>
