@auth
    <div
        x-data="{
            interval: {{ (int) config('game.presence.heartbeat_interval') }} * 1000,
            timer:null,
            active: true,
            modal: null,

            init() {
                this.beat()
                setInterval(() => this.beat(), this.interval)
            },

            destroy() {
                clearInterval(this.timer)
            },

            markActive() {
                this.active = true    
            },

            onVisibility() {
                if (document.visibilityState === 'visible' ) {
                    this.active = true
                    this.beat()
                }
            },

            async beat() {
                if (document.visibilityState !== 'visible') return    

                const wasActive = this.active
                this.active = false

                try {
                    const response = await fetch('{{ route('heartbeat') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ active: wasActive}),
                    })
                    
                    if (! response.ok) throw new Error('heartbeat failed')

                    if (wasActive) window.dispatchEvent(new CustomEvent('presence:settled'))

                    const data = await response.json()
                    if (data.show_return_modal) this.modal = data
                } catch (error) {
                    this.active = this.active || wasActive 
                }
            },

            format(total) {
                const m = Math.floor(total / 60)
                const s = total % 60
                return m > 0 ? `${m} мин ${s} сек` : `${s} сек`
            },
        }"
        @pointerdown.window="markActive()"
        @pointermove.window.throttle.5000ms="markActive()"
        @visibilitychange.document="onVisibility()"
    >
        <template x-if="modal">
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
                <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-zinc-800">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">С возращением!</h2>
                    
                    <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">
                        Вас не было: <span class="font-medium" x-text="format(modal.away_seconds)"></span>
                    </p>
                    <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">
                        Засчитано: <span class="font-medium" x-text="format(modal.credited_seconds)"></span>
                    </p>
                    <p x-show="modal.capped" class="mt-2 text-sm text-amber-600">
                        Достигнут лимит накопления за отсутствие.
                    </p>
                    <template x-if="modal.gains.length">
                        <div class="mt-4 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">Получено:</p>
                            <template x-for="gain in modal.gains" :key="gain.resource_id">
                                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                                    <span x-text="gain.name"></span>:
                                    +<span x-text="Number(gain.amount).toFixed(2)"></span>
                                </p>
                            </template>
                        </div>
                    </template>

                    <button
                        type="button"
                        @click="modal = null"
                        class="mt-5 w-full rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900"
                    >
                        Продолжить
                    </button>
                </div>
            </div>
        </template>
    </div>
@endauth    