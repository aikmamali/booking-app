@php($card = $this->card())
<x-filament-panels::page>
    @vite('resources/js/jsqr.js')

    <div class="grid gap-6">
        <x-filament::section>
            <div
                x-data="{
                    active: false,
                    failed: false,
                    stream: null,
                    busy: false,
                    async start() {
                        this.failed = false;
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                            this.$refs.video.srcObject = this.stream;
                            await this.$refs.video.play();
                            this.active = true;
                            requestAnimationFrame(() => this.tick());
                        } catch (e) {
                            this.failed = true;
                        }
                    },
                    stop() {
                        this.active = false;
                        this.stream?.getTracks().forEach((t) => t.stop());
                        this.stream = null;
                    },
                    tick() {
                        if (! this.active) return;
                        const video = this.$refs.video;
                        if (video.readyState === video.HAVE_ENOUGH_DATA && window.jsQR && ! this.busy) {
                            const canvas = this.$refs.canvas;
                            canvas.width = video.videoWidth;
                            canvas.height = video.videoHeight;
                            const ctx = canvas.getContext('2d', { willReadFrequently: true });
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                            const found = window.jsQR(ctx.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height);
                            if (found?.data) {
                                this.busy = true;
                                $wire.scan(found.data).then(() => setTimeout(() => this.busy = false, 2500));
                            }
                        }
                        requestAnimationFrame(() => this.tick());
                    },
                }"
                x-on:livewire:navigating.window="stop()"
                class="space-y-4"
            >
                <div class="overflow-hidden rounded-lg bg-black" x-show="active">
                    <video x-ref="video" class="w-full" playsinline muted></video>
                    <canvas x-ref="canvas" class="hidden"></canvas>
                </div>
                <div class="flex gap-2">
                    <x-filament::button x-show="! active" x-on:click="start()" icon="heroicon-o-camera">{{ __('booking.checkin.camera_on') }}</x-filament::button>
                    <x-filament::button x-show="active" x-on:click="stop()" color="gray">{{ __('booking.checkin.camera_off') }}</x-filament::button>
                </div>
                <p x-show="failed" class="text-sm text-danger-600">{{ __('booking.checkin.camera_failed') }}</p>

                <form wire:submit="scan" class="flex gap-2">
                    <label for="checkin-code" class="sr-only">{{ __('booking.checkin.code') }}</label>
                    <x-filament::input.wrapper class="flex-1">
                        <x-filament::input id="checkin-code" type="text" wire:model="code" autocomplete="off" :placeholder="__('booking.checkin.code_hint')" />
                    </x-filament::input.wrapper>
                    <x-filament::button type="submit">{{ __('booking.checkin.find') }}</x-filament::button>
                </form>
            </div>
        </x-filament::section>

        <x-filament::section>
            @if ($error)
                <p class="text-danger-600" role="alert">{{ $error }}</p>
            @elseif ($card === null)
                <p class="text-sm text-gray-500">{{ __('booking.checkin.waiting') }}</p>
            @else
                <div class="space-y-4" data-checkin-card>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xl font-semibold">{{ $card->customer->fullName() }}</p>
                            <p class="text-sm text-gray-500">{{ $card->customer->email }} · {{ $card->customer->phone }}</p>
                        </div>
                        <x-filament::link tag="button" wire:click="clear">{{ __('booking.checkin.next') }}</x-filament::link>
                    </div>

                    @if ($card->warnings !== [])
                        <div class="flex flex-col items-start gap-2" role="alert">
                            @foreach ($card->warnings as $warning)
                                <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle">{{ $warning }}</x-filament::badge>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <p class="mb-1 text-sm font-medium">{{ __('booking.checkin.today') }}</p>
                        @forelse ($card->today as $booking)
                            <div class="flex items-center justify-between border-t border-gray-100 py-2 text-sm dark:border-white/10">
                                <span>{{ app(\App\Shared\BusinessTime::class)->toLocal($booking->session->starts_at)->format('H:i') }} · {{ $booking->session->service->name }} · {{ $booking->status->label() }}</span>
                                @if ($card->current?->id === $booking->id)
                                    <x-filament::button size="sm" color="success" wire:click="checkIn({{ $booking->id }})">{{ __('booking.checkin.action') }}</x-filament::button>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('booking.checkin.no_booking') }}</p>
                        @endforelse
                    </div>

                    <div @class(['hidden' => $card->memberships === []])>
                        <p class="mb-1 text-sm font-medium">{{ __('booking.checkin.memberships') }}</p>
                        @foreach ($card->memberships as $membership)
                            <p class="text-sm">{{ $membership->packageName }} · {{ \App\View\Format::credits($membership->balance) }} credits · {{ __('booking.checkin.until', ['date' => $membership->endsOn->format('d/m/Y')]) }}</p>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
