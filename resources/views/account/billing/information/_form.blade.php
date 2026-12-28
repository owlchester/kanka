<x-grid type="1/1">
    <x-helper>
        <p>{{ __('settings.billing.placeholder') }}</p>
    </x-helper>

    <textarea name="invoice_details" placeholder="" class="w-full rounded border p-2 mb-2" rows="5" maxlength="1024">{{ old('invoice_details', $user->billingInfo?->invoice_details) }}</textarea>
</x-grid>
