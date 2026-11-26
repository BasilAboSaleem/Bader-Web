@php
  use App\Models\Sponsorship;
  use App\Support\SponsorshipAmounts;

  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-theme-sm text-gray-800 shadow-theme-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $canRecord = auth()->user()?->canManageFinance() ?? false;
  $active = $family->activeSponsorships;
  $prepaid = $active->first(fn (Sponsorship $row): bool => $row->isPrepaid() && $row->planned_ended_at !== null);
@endphp

@if ($canRecord && $active->isNotEmpty())
  <form action="{{ route('dashboard.orphans.disbursements.prepaid', $family) }}" method="POST" class="mb-5 space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
    @csrf
    <div>
      <h3 class="text-theme-sm font-semibold text-gray-900 dark:text-white">{{ __('sponsors.disbursements.prepaid_title') }}</h3>
      <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">{{ __('sponsors.disbursements.prepaid_hint') }}</p>
      <p class="mt-2 text-theme-sm font-medium text-gray-800 dark:text-white/90">
        {{ __('sponsors.disbursements.prepaid_monthly') }}
        @foreach (SponsorshipAmounts::monthlyTotals($active) as $currency => $amount)
          <span dir="ltr">{{ SponsorshipAmounts::format($amount, $currency) }}</span>@if (! $loop->last) · @endif
        @endforeach
      </p>
    </div>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
      <label class="block">
        <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.prepaid_from') }}</span>
        <input type="date" name="covers_from" value="{{ old('covers_from', $prepaid?->started_at?->toDateString()) }}" required class="{{ $inputClass }}">
        @error('covers_from') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </label>
      <label class="block">
        <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.prepaid_until') }}</span>
        <input type="date" name="covers_until" value="{{ old('covers_until', $prepaid?->planned_ended_at?->toDateString()) }}" required class="{{ $inputClass }}">
        @error('covers_until') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </label>
      <label class="block">
        <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.paid_on') }}</span>
        <input type="date" name="paid_on" value="{{ old('paid_on') }}" required class="{{ $inputClass }}">
        @error('paid_on') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </label>
    </div>
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.notes') }}</span>
      <input type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" class="{{ $inputClass }}">
      @error('notes') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
    </label>
    <button type="submit" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('sponsors.disbursements.prepaid_submit') }}</button>
  </form>
@elseif ($canRecord)
  <p class="mb-4 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('sponsors.disbursements.prepaid_needs_sponsorship') }}</p>
@endif
