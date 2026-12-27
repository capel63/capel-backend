@props(['ids'])
<th style="width:44px" class="pe-0" wire:key="select-all-{{ md5($ids->implode(',')) }}">
    <input type="checkbox" class="form-check-input m-0" style="width:17px;height:17px;cursor:pointer" title="{{ __('Select All') }}" aria-label="{{ __('Select All') }}" @disabled($ids->isEmpty())
        x-data="{
            ids: @js($ids->map(fn ($id) => (string) $id)->values()),
            get picked() { return this.ids.filter((id) => $wire.selected.some((item) => String(item) === id)).length },
            get all() { return this.ids.length > 0 && this.picked === this.ids.length },
            set all(checked) {
                const others = $wire.selected.map(String).filter((id) => ! this.ids.includes(id));
                $wire.selected = checked ? [...others, ...this.ids] : others;
            }
        }"
        x-model="all" x-effect="$el.indeterminate = picked > 0 && ! all" />
</th>
