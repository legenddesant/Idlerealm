<?php

use App\Domain\Production\Services\FactoryOverview;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;


new class extends Component
{
    #[Computed]
    public function overview(): array{ 
        return app(FactoryOverview::class)->snapshot(auth()->user(), now());
    }

    #[Computed]
    public function producers(): Collection{     
        return auth()->user()->producers()->with('resource')->get();
    }
};
?>

<section class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700"
    x-data="{
        rows: @js($this->overview['resources']),
        limit: {{ (int) $this->overview['seconds_until_cap'] }},
        cap {{ (int) $this->overview['cap_seconds'] }},
        t0: performance.now(),
        now: performance.now(),
        timer: null,
        handler: null,

        init() {
            this.handler = () => this.rebase()
            window.addEventListener('presence::settled', this.handler)
            this.timer = setInterval(() => this.now = performance.now(), 1000)
        },

        destroy() {
            clearInterval(this.timer)
            window.removeEventListener('presence::settled', this.handler)
        },

        seconds() {
            return Math.min(Math.floor((this.now - this.t0) / 1000), this.limit)
        },

        value(row) {
            return row.quantity + row.rate * this.seconds()
        },

        rebase() {
            this.now = performance.now()
            this.rows = this.rows.map((row) => ({ ...row, quantity: this.value(row) }))
            this.t0 = this.now
            this.limit = this.cap
        },

        fmt(n) {
            return n.toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        },
    }"
>
    <flux:heading>Склад</flux:heading>

    <template x-for="row in rows" :key="row.resource_id">
        <div class="mt-3 flex items-center justify-between text-sm">
            <span x-text="row.name"></span>
            <span class="flex items-baseline gap-2">
                <span class="font-medium" x-text="fmt(value(row))"></span>
                <span class="text-xs tesxt-neutral-500" x-show="row.rate > 0" x-text="'+' + fmt(row.rate) +  ' / сек'"></span>
            </span>
        </div>
    </template>

    <p x-show="rows.length === 0" class="mt-3 text-sm text-neutral-500">
        Пока пусто. Ресурсы появятся, когда начнёт работать производство.
    </p>   

    <p x-show="rows.length > 0 && seconds() >= limit" class="mt-3 text-xs text-amber-600">
        Достигнут лимит накопления. Подвигайте мышью чтобы продолжить.
    </p>
</section>