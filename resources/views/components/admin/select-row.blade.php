@props(['id', 'name'])
<td class="pe-0"><input type="checkbox" class="form-check-input m-0" style="width:17px;height:17px;cursor:pointer" value="{{ $id }}" wire:model="selected" aria-label="{{ $name }}" /></td>
