@component('layouts.app', [
    'title' => 'Paystack Checkout Simulator',
    'heading' => 'Paystack Secure Checkout (Local Dev Sandbox)',
    'subheading' => 'Local development simulator — configure PAYSTACK_SECRET_KEY in .env to switch to live/test hosted Paystack checkout.',
])
    <div class="max-w-lg mx-auto pyc-card overflow-hidden border-2 border-[#0F2D59]/15 shadow-lg">
        <!-- Header -->
        <div class="bg-[#0F2D59] text-white px-6 py-5 flex items-center justify-between border-b-4 border-[#F5C542]">
            <x-pyc-logo variant="dark" size="sm" subtitle="Paystack Checkout" />
            <div class="text-right">
                <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase">
                    Local Sandbox
                </span>
                <p class="mt-1 font-mono text-lg font-extrabold text-[#F5C542]">{{ $payment->amountMoney()->format() }}</p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                <div class="flex justify-between">
                    <span class="text-slate-500">Reference</span>
                    <span class="font-mono font-bold text-slate-900">{{ $payment->reference }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Member</span>
                    <span class="font-semibold text-slate-900">{{ $member?->fullName() }} ({{ $member?->member_number }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Customer Email</span>
                    <span class="font-mono text-slate-700">{{ $member?->email ?? auth()->user()?->email }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('member.payments.sandbox.complete', ['reference' => $payment->reference]) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Choose Payment Channel</label>
                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-center hover:border-[#1E549F] has-[:checked]:border-[#0F2D59] has-[:checked]:bg-sky-50 font-semibold">
                            <input type="radio" name="channel" value="mobile_money" checked class="sr-only">
                            <span>Mobile Money</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">MTN / Telecel / AT</span>
                        </label>
                        <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-center hover:border-[#1E549F] has-[:checked]:border-[#0F2D59] has-[:checked]:bg-sky-50 font-semibold">
                            <input type="radio" name="channel" value="card" class="sr-only">
                            <span>Bank Card</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">Visa / Mastercard</span>
                        </label>
                        <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-center hover:border-[#1E549F] has-[:checked]:border-[#0F2D59] has-[:checked]:bg-sky-50 font-semibold">
                            <input type="radio" name="channel" value="bank_transfer" class="sr-only">
                            <span>Bank</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">Instant Transfer</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <button type="submit" name="outcome" value="success" class="btn-pyc-green w-full py-3 text-xs font-extrabold justify-center">
                        Simulate Successful Pay ({{ $payment->amountMoney()->format() }})
                    </button>

                    <button type="submit" name="outcome" value="cancelled" class="btn-pyc-outline w-full py-3 text-xs font-bold justify-center">
                        Cancel Checkout
                    </button>
                </div>
            </form>
        </div>
    </div>
@endcomponent
