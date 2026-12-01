@extends('layouts.dashboard')

@section('title', __('sponsorships.notices.title') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('sponsorships.notices.title') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('sponsorships.notices.lead') }}</p>
  </div>

  @if ($notices->isEmpty())
    <div class="rounded-2xl border border-gray-200 bg-white p-6 text-theme-sm text-gray-500 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-400">
      {{ __('sponsorships.notices.empty') }}
    </div>
  @else
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <table class="min-w-full text-theme-sm">
        <thead class="border-b border-gray-200 text-theme-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
          <tr>
            <th class="px-4 py-3 text-start font-medium">{{ __('sponsorships.notices.case') }}</th>
            <th class="px-4 py-3 text-start font-medium">{{ __('sponsorships.notices.file') }}</th>
            <th class="px-4 py-3 text-start font-medium">{{ __('sponsorships.notices.amount') }}</th>
            <th class="px-4 py-3 text-start font-medium">{{ __('sponsorships.notices.ends') }}</th>
            <th class="px-4 py-3 text-start font-medium"></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($notices as $notice)
            @php
              $sponsorship = $notice->sponsorship;
              $family = $sponsorship?->family;
              $name = $sponsorship?->beneficiaryName() ?: '—';
            @endphp
            <tr @class(['border-t border-gray-100 dark:border-gray-800', 'opacity-60' => $notice->read_at !== null])>
              <td class="px-4 py-3 text-gray-800 dark:text-gray-200">
                <p class="font-medium">{{ $name }}</p>
                <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">{{ __('sponsorships.notices.message', ['name' => $name]) }}</p>
              </td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $family ? '#'.$family->id : '—' }}</td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                {{ $sponsorship ? number_format((float) $sponsorship->monthly_amount, (float) $sponsorship->monthly_amount == floor((float) $sponsorship->monthly_amount) ? 0 : 2) : '—' }}
              </td>
              <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $notice->planned_ended_at?->format('Y-m-d') }}</td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                  @if ($family)
                    <a href="{{ route('dashboard.orphans.show', $family) }}" class="text-brand-600 hover:underline dark:text-brand-400">{{ __('sponsorships.notices.open') }}</a>
                  @endif
                  @if ($notice->read_at === null)
                    <form method="POST" action="{{ route('dashboard.sponsorship-notices.read', $notice) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="text-gray-600 hover:underline dark:text-gray-300">{{ __('sponsorships.notices.mark_read') }}</button>
                    </form>
                  @else
                    <span class="text-theme-xs text-gray-400">{{ __('sponsorships.notices.read') }}</span>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
