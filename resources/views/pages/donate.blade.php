@extends('layouts.public')

@use('App\Support\Money')

@section('title', __('page.donate.title').' — '.__('brand.name'))
@section('meta_description', __('page.donate.intro'))

@php
    $selectedCampaignId = old('campaign_id', $selectedCampaignId);
    $selectedCampaign = $campaigns->firstWhere('id', (int) $selectedCampaignId);
    $amounts = array_values($selectedCampaign?->preset_amounts ?: [10, 25, 50, 100]);
    $selectedAmount = old('amount', $amount);
    $isPresetAmount = in_array((float) $selectedAmount, array_map('floatval', $amounts), true);
@endphp

@section('content')
    <x-bader.page-hero
        :kicker="__('page.donate.kicker')"
        :title="__('page.donate.title')"
        :intro="__('page.donate.intro')"
    />

    <section class="band-base section-y">
        <div class="container-bader max-w-3xl" data-amount-picker data-amount="{{ $selectedAmount }}">
            @if (session('warning_message'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800" role="status">
                    <x-bader.icon name="info" class="mt-0.5 h-5 w-5 shrink-0" />
                    {{ session('warning_message') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    <p class="font-bold">{{ __('donate_page.errors_title') }}</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="surface-card space-y-6 p-6 sm:p-8" data-pay-methods>
                @if (filled(config('bader.usdt_trc20_address')))
                    <fieldset>
                        <legend class="field-label">{{ __('donate_page.step_payment') }}</legend>
                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2" role="group" aria-label="{{ __('donate_page.step_payment') }}">
                            <button type="button" class="chip min-h-14 w-full flex-col gap-0.5" data-pay-method="stripe" aria-pressed="true">
                                <span>{{ __('donate_page.stripe_title') }}</span>
                                <span class="text-xs font-medium opacity-80">{{ __('donate_page.method_stripe_hint') }}</span>
                            </button>
                            <button type="button" class="chip min-h-14 w-full flex-col gap-0.5" data-pay-method="usdt" aria-pressed="false">
                                <span>{{ __('donate_page.usdt_title') }}</span>
                                <span class="text-xs font-medium opacity-80">{{ __('donate_page.method_usdt_hint') }}</span>
                            </button>
                        </div>
                    </fieldset>
                @else
                    <h2 class="font-display text-xl font-bold">{{ __('donate_page.stripe_title') }}</h2>
                @endif

                <form method="POST" action="{{ route('donate.checkout') }}" class="space-y-6" data-pay-panel="stripe">
                    @csrf
                    <input type="hidden" name="amount" value="{{ $selectedAmount }}" data-picker-field="amount">

                    <label class="block">
                        <span class="field-label">{{ __('donate_page.campaign') }}</span>
                        <select name="campaign_id" class="field-input">
                            <option value="">{{ __('donate_page.campaign_direct') }}</option>
                            @foreach ($campaigns as $campaign)
                                <option value="{{ $campaign->id }}" @selected((string) $selectedCampaignId === (string) $campaign->id)>{{ $campaign->title }}</option>
                            @endforeach
                        </select>
                    </label>

                    <fieldset>
                        <legend class="field-label">{{ __('donate_page.step_amount') }}</legend>
                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4" role="group" aria-label="{{ __('donation.amount_label') }}">
                            @foreach ($amounts as $presetAmount)
                                <button type="button" class="chip min-h-12 text-base" data-amount-option data-amount="{{ $presetAmount }}" aria-pressed="{{ (float) $presetAmount === (float) $selectedAmount ? 'true' : 'false' }}" dir="ltr">{{ Money::format($presetAmount) }}</button>
                            @endforeach
                        </div>
                        <label class="mt-4 block">
                            <span class="field-label">{{ __('donation.custom_amount') }}</span>
                            <input type="number" min="1" max="1000000" step="0.01" inputmode="decimal" value="{{ $isPresetAmount ? '' : $selectedAmount }}" class="field-input" dir="ltr" data-amount-input @unless ($isPresetAmount) required @endunless>
                        </label>
                    </fieldset>

                    <button type="submit" class="btn-primary min-h-13 w-full text-base" @disabled(! $stripeReady)>
                        <x-bader.icon name="lock" class="h-5 w-5" />
                        {{ __('donate_page.submit') }}
                        <span dir="ltr">$<span data-amount-display>{{ $selectedAmount }}</span></span>
                    </button>

                    <p class="flex items-center justify-center gap-2 text-xs text-subtle">
                        <x-bader.icon name="shield" class="h-4 w-4 text-forest-600" />
                        {{ __('donate_page.stripe_redirect') }}
                    </p>
                </form>

                @if (filled(config('bader.usdt_trc20_address')))
                    <section class="space-y-4" data-pay-panel="usdt" hidden>
                        <div class="rounded-2xl border border-gray-200 bg-gray-50 px-4 py-6 text-center">
                            <img src="{{ asset('images/usdt-trc20.png') }}" alt="{{ __('donate_page.usdt_qr') }}" width="200" height="200" class="mx-auto rounded-2xl bg-white p-3 shadow-sm">
                            <p class="mx-auto mt-4 max-w-md text-sm leading-7 text-subtle">{{ __('donate_page.usdt_network') }}</p>
                        </div>
                        <p class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800">
                            <x-bader.icon name="info" class="mt-0.5 h-5 w-5 shrink-0" />
                            <span>{{ __('donate_page.usdt_warning') }}</span>
                        </p>
                        <div>
                            <label for="usdt-address" class="field-label">{{ __('donate_page.usdt_address') }}</label>
                            <p id="usdt-address" dir="ltr" class="field-input break-all text-center font-mono text-sm leading-6">{{ config('bader.usdt_trc20_address') }}</p>
                            <button type="button" class="btn-primary mt-3 w-full" data-usdt-copy>
                                {{ __('donate_page.usdt_copy') }}
                            </button>
                        </div>
                    </section>
                @endif
            </div>
            @if (filled(config('bader.usdt_trc20_address')))
                <script>
                    document.querySelectorAll('[data-pay-methods]').forEach((root) => {
                        const buttons = root.querySelectorAll('[data-pay-method]');
                        const panels = root.querySelectorAll('[data-pay-panel]');

                        buttons.forEach((button) => {
                            button.addEventListener('click', () => {
                                const method = button.dataset.payMethod;
                                buttons.forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
                                panels.forEach((panel) => {
                                    panel.hidden = panel.dataset.payPanel !== method;
                                });
                            });
                        });

                        const copyButton = root.querySelector('[data-usdt-copy]');
                        const addressNode = root.querySelector('#usdt-address');
                        if (copyButton && addressNode) {
                            copyButton.addEventListener('click', async () => {
                                const address = addressNode.textContent.trim();
                                let copied = false;

                                try {
                                    await navigator.clipboard.writeText(address);
                                    copied = true;
                                } catch (error) {
                                    const selection = window.getSelection();
                                    const range = document.createRange();
                                    range.selectNodeContents(addressNode);
                                    selection.removeAllRanges();
                                    selection.addRange(range);
                                    copied = document.execCommand('copy');
                                    selection.removeAllRanges();
                                }

                                if (copied) {
                                    copyButton.textContent = @js(__('donate_page.usdt_copied'));
                                }
                            });
                        }
                    });
                </script>
            @endif
        </div>
    </section>
@endsection
