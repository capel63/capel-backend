@props(['label' => null, 'required' => false, 'placeholder' => 'Type here...', 'minHeight' => 160, 'maxLength' => null, 'error' => null, 'id' => null, 'imageUpload' => null])
@php
    $id = $id ?: 'editor-'.\Illuminate\Support\Str::random(8);
    $buttons = [
        ['undo', 'Undo', 'Undo (Ctrl+Z)'], ['redo', 'Redo', 'Redo (Ctrl+Y)'], '|',
        ['block:h1', 'Heading1', 'Heading 1'], ['block:h2', 'Heading2', 'Heading 2'], ['block:h3', 'Heading3', 'Heading 3'], ['block:p', null, 'Normal Paragraph'], '|',
        ['bold', 'Bold', 'Bold (Ctrl+B)'], ['italic', 'Italic', 'Italic (Ctrl+I)'], ['underline', 'Underline', 'Underline (Ctrl+U)'], ['strikeThrough', 'Strikethrough', 'Strikethrough'], '|',
        ['color', 'Palette', 'Text Color'], ['highlight', 'Highlighter', 'Highlight Color'], '|',
        ['justifyLeft', 'AlignLeft', 'Align Left'], ['justifyCenter', 'AlignCenter', 'Align Center'], ['justifyRight', 'AlignRight', 'Align Right'], ['justifyFull', 'AlignJustify', 'Justify'], '|',
        ['insertUnorderedList', 'List', 'Bullet List'], ['insertOrderedList', 'ListOrdered', 'Numbered List'], ['outdent', 'Outdent', 'Decrease Indent'], ['indent', 'Indent', 'Increase Indent'], '|',
        ['link', 'Link', 'Insert Link'], ['unlink', 'Unlink', 'Remove Link'], ['block:blockquote', 'Quote', 'Quote'], ['insertHorizontalRule', 'Minus', 'Horizontal Divider'],
        ['table', 'Table', 'Insert Table'], ['removeFormat', 'RemoveFormatting', 'Clear Formatting'],
    ];
    if ($imageUpload) {
        array_splice($buttons, count($buttons) - 2, 0, [['image', 'Image', 'Insert Image']]);
    }
    $tracked = ['bold', 'italic', 'underline', 'strikeThrough', 'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull', 'insertUnorderedList', 'insertOrderedList'];
    $table = '<table style="width: 100%; border-collapse: collapse; margin: 10px 0;" border="1"><thead><tr style="background-color: #f8fafc;">'
        .'<th style="padding: 8px 12px; border: 1px solid #cbd5e1; text-align: left;">Specification</th><th style="padding: 8px 12px; border: 1px solid #cbd5e1; text-align: left;">Detail</th>'
        .'</tr></thead><tbody><tr><td style="padding: 8px 12px; border: 1px solid #cbd5e1;">Material</td><td style="padding: 8px 12px; border: 1px solid #cbd5e1;">Premium Quality</td></tr>'
        .'<tr><td style="padding: 8px 12px; border: 1px solid #cbd5e1;">Warranty</td><td style="padding: 8px 12px; border: 1px solid #cbd5e1;">1 Year Manufacturer</td></tr></tbody></table><p><br></p>';
@endphp
<div class="rich-text-wrapper mb-3 text-start"
    x-data="{
        html: '',
        last: '',
        range: null,
        imageStatus: '',
        active: {},
        words: 0,
        chars: 0,
        max: {{ $maxLength ? (int) $maxLength : 'null' }},
        text(html) {
            return (html || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&lt;/g, '<')
                .replace(/&gt;/g, '>').replace(/&quot;/g, '\u0022').replace(/&#39;/g, '\u0027');
        },
        count(html) {
            const text = this.text(html);
            this.chars = text.length;
            this.words = text.trim() ? text.trim().split(/\s+/).length : 0;
        },
        show(value) {
            const editor = this.$refs.editor;
            if (editor.innerHTML !== (value || '')) {
                editor.innerHTML = value || '';
                this.last = value || '';
                this.count(value);
            }
        },
        changed() {
            const editor = this.$refs.editor;
            if (this.max && this.text(editor.innerHTML).length > this.max) {
                editor.innerHTML = this.last;
                return;
            }
            const html = editor.innerHTML === '<br>' || editor.innerHTML === '<p><br></p>' ? '' : editor.innerHTML;
            this.last = html;
            this.html = html;
            this.count(html);
            if (this.$root.querySelector('.rich-text-editor-container.is-invalid')) this.commit();
        },
        commit: Alpine.debounce(function () { this.$wire.$commit() }, 400),
        room() {
            const selected = window.getSelection()?.toString().length || 0;
            return this.max ? this.max - (this.text(this.$refs.editor.innerHTML).length - selected) : Infinity;
        },
        keydown(e) {
            if (!this.max || e.ctrlKey || e.metaKey || e.altKey || ['Backspace', 'Delete', 'Home', 'End', 'PageUp', 'PageDown', 'Escape'].includes(e.key) || e.key.startsWith('Arrow')) return;
            if (this.room() <= 0) e.preventDefault();
        },
        beforeinput(e) {
            if (!this.max || (e.inputType && (e.inputType.startsWith('delete') || e.inputType.startsWith('history')))) return;
            if ((e.data || '').length > this.room()) e.preventDefault();
        },
        paste(e) {
            if (!this.max) return;
            const pasted = e.clipboardData.getData('text/plain');
            if (!pasted) return;
            const room = this.room();
            if (room <= 0) return e.preventDefault();
            if (pasted.length > room) {
                e.preventDefault();
                document.execCommand('insertText', false, pasted.substring(0, room));
                this.changed();
            }
        },
        formats() {
            try {
                this.active = Object.fromEntries({{ \Illuminate\Support\Js::from($tracked) }}.map((name) => [name, document.queryCommandState(name)]));
            } catch (e) {}
        },
        run(command, value) {
            this.$refs.editor.focus();
            document.execCommand(command, false, value);
            this.changed();
            this.formats();
        },
        upload(file) {
            if (!file) return;
            this.imageStatus = {{ \Illuminate\Support\Js::from(__('Uploading image...')) }};
            const failed = {{ \Illuminate\Support\Js::from(__('Unable to upload the image.')) }};
            this.$wire.upload('editorImage', file, () => {
                this.$wire.call({{ \Illuminate\Support\Js::from((string) $imageUpload) }}).then((result) => {
                    if (!result || !result.url) return this.imageStatus = (result && result.error) || failed;
                    this.$refs.editor.focus();
                    const selection = window.getSelection();
                    if (this.range && selection) {
                        selection.removeAllRanges();
                        selection.addRange(this.range);
                    }
                    document.execCommand('insertImage', false, result.url);
                    this.changed();
                    this.imageStatus = '';
                });
            }, () => this.imageStatus = failed);
        },
        press(action) {
            if (action.startsWith('block:')) return this.run('formatBlock', action.slice(6));
            if (action === 'color') return this.$refs.color.click();
            if (action === 'highlight') return this.$refs.highlight.click();
            if (action === 'image') {
                const selection = window.getSelection();
                this.range = selection && selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
                return this.$refs.image.click();
            }
            if (action === 'table') return this.run('insertHTML', {{ \Illuminate\Support\Js::from($table) }});
            if (action === 'link') {
                const selected = window.getSelection()?.toString() || '';
                const url = window.prompt({{ \Illuminate\Support\Js::from(__('Enter link URL (e.g. https://example.com):')) }}, 'https://');
                if (!url || !url.trim() || url === 'https://') return;
                if (selected) return this.run('createLink', url);
                const link = document.createElement('a');
                link.href = url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.textContent = url;
                return this.run('insertHTML', link.outerHTML);
            }
            this.run(action);
        }
    }"
    x-modelable="html"
    {{ $attributes->whereStartsWith('wire:model') }}
    x-init="$nextTick(() => show(html)); $watch('html', (value) => show(value))"
>
    @if ($label)
        <label class="form-label fw-semibold mb-1" for="{{ $id }}" style="font-size:13px;color:#334155">{{ __($label) }} @if ($required)<span class="text-danger">*</span>@endif</label>
    @endif
    <div @class(['rich-text-editor-container', 'is-invalid border-danger' => $error])>
        <input type="color" x-ref="color" style="position:absolute;opacity:0;pointer-events:none" x-on:change="run('foreColor', $event.target.value)" tabindex="-1" aria-hidden="true" />
        <input type="color" x-ref="highlight" value="#fef08a" style="position:absolute;opacity:0;pointer-events:none" x-on:change="run('hiliteColor', $event.target.value)" tabindex="-1" aria-hidden="true" />

        <div class="rich-text-toolbar">
            @foreach ($buttons as $button)
                @if ($button === '|')
                    <span class="rich-text-divider"></span>
                @else
                    <button type="button" class="rich-text-btn" title="{{ __($button[2]) }}" x-on:mousedown.prevent="press(@js($button[0]))"
                        @if (in_array($button[0], $tracked, true)) x-bind:class="{ active: active[@js($button[0])] }" @endif
                        @if (! $button[1]) style="font-size:12px;font-weight:600;width:auto;padding:0 5px" @endif>
                        @if ($button[1])
                            <x-icon :name="$button[1]" :size="14" />
                        @else
                            P
                        @endif
                    </button>
                @endif
            @endforeach
        </div>

        @if ($imageUpload)
            <input type="file" x-ref="image" accept="image/png,image/jpeg" hidden x-on:change="upload($event.target.files[0]); $event.target.value = ''" />
            <div class="small px-3 py-1 text-muted" role="status" x-show="imageStatus" x-text="imageStatus" x-cloak></div>
        @endif
        <div wire:ignore>
            <div id="{{ $id }}" x-ref="editor" class="rich-text-content" contenteditable="true" style="min-height:{{ (int) $minHeight }}px" data-placeholder="{{ __($placeholder) }}"
                x-on:keydown="keydown($event)" x-on:beforeinput="beforeinput($event)" x-on:paste="paste($event)" x-on:input="changed()"
                x-on:keyup="formats()" x-on:mouseup="formats()"></div>
        </div>

        <div class="rich-text-footer d-flex justify-content-between align-items-center">
            <div></div>
            <div class="d-flex align-items-center gap-3">
                <span style="font-size:11px;color:#94a3b8"><span x-text="words"></span> <span x-text="words === 1 ? @js(__('word')) : @js(__('words'))"></span></span>
                @if ($maxLength)
                    <span style="font-size:11px" x-bind:style="{ color: chars > max ? '#ef4444' : '#64748b', fontWeight: chars > max ? 600 : 400 }">
                        <span x-text="chars.toLocaleString()"></span> / {{ number_format((int) $maxLength) }} {{ __('characters') }}
                    </span>
                @else
                    <span style="font-size:11px;color:#64748b"><span x-text="chars.toLocaleString()"></span> {{ __('characters') }}</span>
                @endif
            </div>
        </div>
    </div>
    @if ($error)
        <div class="invalid-feedback d-block mt-1">{{ __($error) }}</div>
    @endif
</div>
