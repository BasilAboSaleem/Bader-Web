@if ((auth()->user()?->canManageFinance() ?? false) && ($disbursements ?? collect())->isNotEmpty())
  <div class="mb-5 space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
    <h3 class="text-theme-sm font-semibold text-gray-900 dark:text-white">{{ __('sponsors.disbursements.case_records') }}</h3>
    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
      @foreach ($disbursements as $row)
        <li class="flex flex-wrap items-center justify-between gap-3 py-2">
          <span class="text-theme-sm text-gray-700 dark:text-gray-300">
            {{ $row->sponsorship->beneficiaryName() }}
            — <span dir="ltr">{{ $row->periodLabel() }}</span>
          </span>
          <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('dashboard.disbursements.update', $row) }}" method="POST" class="flex items-center gap-2">
              @csrf
              @method('PATCH')
              <input type="date" name="paid_on" value="{{ old('paid_on', $row->paid_on->toDateString()) }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
              <button type="submit" class="rounded-lg bg-brand-500 px-3 py-2 text-theme-xs font-medium text-white hover:bg-brand-600">{{ __('sponsors.disbursements.paid_on_save') }}</button>
            </form>
            <form action="{{ route('dashboard.disbursements.destroy', $row) }}" method="POST">
              @csrf
              @method('DELETE')
              <button type="submit" onclick="return confirm('{{ __('sponsors.disbursements.confirm_delete') }}')" class="text-theme-xs font-medium text-error-600 hover:underline">{{ __('sponsors.disbursements.delete') }}</button>
            </form>
          </div>
        </li>
      @endforeach
    </ul>
  </div>
@endif
