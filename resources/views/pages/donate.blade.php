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

            <form method="POST" action="{{ route('donate.checkout') }}" class="surface-card space-y-6 p-6 sm:p-8">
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
        </div>
    </section>
@endsection
