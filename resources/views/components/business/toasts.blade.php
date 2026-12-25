@php($flashed = session('toast'))
<div
    class="capel-toast-stack"
    x-data="{
        toasts: [],
        seq: 0,
        duration: 4000,
        titles: {{ \Illuminate\Support\Js::from(['success' => __('Success'), 'error' => __('Error'), 'warning' => __('Warning')]) }},
        show(type, message) {
            if (!message) return;
            type = this.titles[type] ? type : 'success';
            this.toasts.filter((toast) => toast.type === type && toast.message === message).forEach((toast) => this.remove(toast.id));
            const id = ++this.seq;
            this.toasts.push({ id, type, message, leaving: false, timer: setTimeout(() => this.dismiss(id), this.duration) });
            this.toasts.filter((toast) => !toast.leaving).slice(0, -3).forEach((toast) => this.dismiss(toast.id));
        },
        dismiss(id) {
            const toast = this.toasts.find((item) => item.id === id);
            if (!toast || toast.leaving) return;
            clearTimeout(toast.timer);
            toast.leaving = true;
            setTimeout(() => this.remove(id), 260);
        },
        remove(id) {
            const toast = this.toasts.find((item) => item.id === id);
            if (toast) clearTimeout(toast.timer);
            this.toasts = this.toasts.filter((item) => item.id !== id);
        },
        destroy() {
            this.toasts.forEach((toast) => clearTimeout(toast.timer));
        }
    }"
    x-init="@if ($flashed) show(@js($flashed[0]), @js($flashed[1])) @endif"
    x-on:toast.window="show($event.detail.type, $event.detail.message)"
>
    <template x-for="toast in toasts" x-bind:key="toast.id">
        <div class="capel-toast" x-bind:class="[toast.type, toast.leaving ? 'is-leaving' : '']" x-bind:role="toast.type === 'success' ? 'status' : 'alert'" x-on:click="dismiss(toast.id)">
            <span class="capel-toast-icon" aria-hidden="true">
                <svg x-show="toast.type === 'success'" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline class="capel-toast-check" points="20 6 9 17 4 12"></polyline></svg>
                <svg x-show="toast.type === 'warning'" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /><line x1="12" y1="9" x2="12" y2="13" /><line x1="12" y1="17" x2="12.01" y2="17" /></svg>
                <svg x-show="toast.type === 'error'" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="7" x2="12" y2="13"></line><circle cx="12" cy="17.5" r="0.9" fill="currentColor"></circle></svg>
            </span>
            <div class="capel-toast-body">
                <div class="capel-toast-title" x-text="titles[toast.type]"></div>
                <div class="capel-toast-message" x-text="toast.message"></div>
            </div>
            <button type="button" class="capel-toast-close" x-on:click.stop="dismiss(toast.id)" aria-label="{{ __('Close') }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
            <span class="capel-toast-track" aria-hidden="true"><span class="capel-toast-progress" x-bind:style="{ animationDuration: duration + 'ms' }"></span></span>
        </div>
    </template>
</div>
