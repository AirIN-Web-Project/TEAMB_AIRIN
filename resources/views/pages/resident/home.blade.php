<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Home')] #[Layout('layouts.resident')] class extends Component {
}; ?>

<div class="mx-auto w-full max-w-[900px]">
    <div>
        <h1 class="text-[22px] font-bold tracking-[-0.02em] text-[#192438]">
            {{ __('Welcome, :name', ['name' => auth()->user()->name]) }}
        </h1>
        <p class="mt-1 text-[11px] text-[#8791a4]">
            {{ __('Report public facility issues in your area and follow their progress here.') }}
        </p>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('reports.create') }}" class="rounded-[10px] border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)] transition hover:border-[#315ef2]">
            <span class="grid size-9 place-items-center rounded-[9px] bg-[#eef2ff] text-[#315ef2]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v8M8 12h8"/>
                </svg>
            </span>

            <h2 class="mt-4 text-[14px] font-semibold text-[#192438]">{{ __('Create Report') }}</h2>
            <p class="mt-1 text-[11px] text-[#8791a4]">
                {{ __('Submit a new issue report with photos and location details.') }}
            </p>
        </a>

        <a href="{{ route('reports.index') }}" class="rounded-[10px] border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)] transition hover:border-[#315ef2]">
            <span class="grid size-9 place-items-center rounded-[9px] bg-[#eef2ff] text-[#315ef2]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M8 4h8a2 2 0 0 1 2 2v14l-3-2-3 2-3-2-3 2V6a2 2 0 0 1 2-2Z"/>
                    <path d="M9 8h6M9 12h5"/>
                </svg>
            </span>

            <h2 class="mt-4 text-[14px] font-semibold text-[#192438]">{{ __('Report History') }}</h2>
            <p class="mt-1 text-[11px] text-[#8791a4]">
                {{ __('View and track the reports you have submitted.') }}
            </p>
        </a>
    </div>
</div>
