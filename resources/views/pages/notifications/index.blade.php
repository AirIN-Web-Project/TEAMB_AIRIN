<?php

use App\Models\ReportNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Notifications')] #[Layout('layouts.resident')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function notifications(): LengthAwarePaginator
    {
        return Auth::user()->reportNotifications()
            ->with(['report.region', 'report.category'])
            ->latest()
            ->latest('id')
            ->paginate(6);
    }

    #[Computed]
    public function unreadCount(): int
    {
        return Auth::user()->reportNotifications()->whereNull('read_at')->count();
    }

    public function markAsRead(int $notificationId): void
    {
        $notification = Auth::user()->reportNotifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        if ($notification->read_at === null) {
            Auth::user()->reportNotifications()
                ->whereKey($notificationId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        unset($this->notifications, $this->unreadCount);
        $this->dispatch('notifications-read');
    }

    public function markAllAsRead(): void
    {
        Auth::user()->reportNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
        $this->dispatch('notifications-read');
    }
};

?>

@php
    $wib = fn ($time) => $time->timezone('Asia/Jakarta')->format('j M Y, H:i').' WIB';
@endphp

<section class="w-full" data-test="notifications-page">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Notifications') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Stay up to date with your clean water disruption reports.') }}</flux:text>
        </div>
        <button
            type="button"
            wire:click="markAllAsRead"
            wire:loading.attr="disabled"
            @disabled($this->unreadCount === 0)
            class="inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-[10px] font-semibold text-white disabled:cursor-not-allowed disabled:bg-[#b9c7e8] bg-[#3563f5]"
            data-test="mark-all-read"
        >
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m4 12 4 4L18 6"/>
                <path d="m10 16 2 2 8-8"/>
            </svg>
            {{ __('Mark All as Read') }}
        </button>
    </div>

    <div class="mt-5 flex items-end justify-between gap-3">
        <div>
            <div class="text-[9px] font-bold uppercase tracking-[0.14em] text-[#4166de]">FEATURE 10 / RESIDENT</div>
            <h2 class="mt-2 text-[20px] font-bold text-[#192438]">Notifications</h2>
            <p class="mt-1 text-xs text-[#8a94a7]">{{ __('Status updates for your reports, newest first.') }}</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dfe5ef] bg-white px-2.5 py-1 text-[10px] text-[#718198]" data-test="unread-badge">
            <span class="size-1.5 rounded-full bg-[#4f7cff]"></span>
            {{ $this->unreadCount }} unread
        </span>
    </div>

    @if ($this->unreadCount > 0)
        <div class="mt-5 flex items-center gap-2 rounded-lg border border-[#d9e6ff] bg-[#eef5ff] px-4 py-3 text-[11px] text-[#315ea8]" data-test="notifications-info">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5M12 8h.01"/>
            </svg>
            You have {{ $this->unreadCount }} unread notifications. Open a report to see its latest status and full timeline.
        </div>
    @else
        <div class="mt-5 flex items-center gap-2 rounded-lg border border-[#bee3d2] bg-[#effaf5] px-4 py-3 text-[11px] text-[#24814f]" data-test="notifications-info-all-read">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 3 3 5-6"/>
            </svg>
            All notifications marked as read. Your notification history is still available below.
        </div>
    @endif

    <div class="mt-5 overflow-hidden rounded-xl border border-[#e5e9f0] bg-white">
        <div class="flex items-center justify-between gap-4 px-5 py-4">
            <h3 class="text-[14px] font-bold">Report Updates</h3>
            <div class="text-[10px] text-[#9aa4b5]">{{ $this->notifications->total() }} notifications &bull; Sorted: newest first</div>
        </div>

        @forelse ($this->notifications as $notification)
            @php
                $report = $notification->report;
                $isUnread = is_null($notification->read_at);
            @endphp
            <article class="border-t border-[#edf0f4] px-5 py-4" wire:key="notification-{{ $notification->id }}" data-test="notification-item">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 grid size-[18px] shrink-0 place-items-center rounded-full {{ $isUnread ? 'bg-[#edf5ff] text-[#3374c9]' : 'bg-[#edf0f4] text-[#8795a8]' }}">
                        @if (str_contains(strtolower($notification->title), 'completed'))
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                        @elseif (str_contains(strtolower($notification->title), 'progress'))
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12.8 2.7 12 12l6.7 3.9M21 12a9 9 0 1 1-9-9"/></svg>
                        @elseif (str_contains(strtolower($notification->title), 'assigned'))
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M16 11h6M19 8v6"/></svg>
                        @elseif (str_contains(strtolower($notification->title), 'accepted'))
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 7"/></svg>
                        @else
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-4">
                            <div class="text-[12px] font-bold">
                                {{ $report->ticket_number }} &bull; {{ $notification->title }}
                                @if ($isUnread)
                                    <span class="ml-1 inline-block size-1.5 rounded-full bg-[#4f7cff] align-middle"></span>
                                @endif
                            </div>
                            <time class="whitespace-nowrap text-[10px] text-[#8e9bad]">{{ $wib($notification->created_at) }}</time>
                        </div>
                        <p class="mt-1 text-[11px] text-[#8391a6]">{{ $notification->message }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-[10px] text-[#718198]">
                            <span>{{ $report->category?->name }}</span>
                            <span>&bull;</span>
                            <span>{{ $report->region?->name }}</span>
                            <a href="{{ route('reports.timeline', $report) }}" wire:navigate class="ml-1 font-semibold text-[#4166de]" data-test="open-report">
                                Open Report <span aria-hidden="true">&rarr;</span>
                            </a>
                            @if ($isUnread)
                                <button
                                    type="button"
                                    wire:click="markAsRead({{ $notification->id }})"
                                    wire:loading.attr="disabled"
                                    class="ml-auto font-semibold text-[#4166de] hover:underline disabled:opacity-50"
                                    data-test="mark-read-link"
                                >
                                    Mark as Read
                                </button>
                                <span class="font-semibold text-[#8391a6]">Unread</span>
                            @else
                                <span class="ml-auto text-[#8391a6]">Read</span>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="border-t border-[#edf0f4] px-5 py-10 text-center text-sm text-[#8391a6]" data-test="no-notifications">
                No notifications yet.
            </div>
        @endforelse

        @if ($this->notifications->hasPages())
            <div class="border-t border-[#edf0f4] px-5 py-4">
                {{ $this->notifications->links() }}
            </div>
        @endif

        <div class="flex items-center justify-between border-t border-[#edf0f4] px-5 py-3 text-[10px] text-[#9aa4b5]">
            <span data-test="notification-range">Showing {{ $this->notifications->firstItem() ?? 0 }}-{{ $this->notifications->lastItem() ?? 0 }} of {{ $this->notifications->total() }} notifications</span>
            <span>Page {{ $this->notifications->currentPage() }} of {{ $this->notifications->lastPage() }}</span>
        </div>
    </div>
</section>
