<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    #[On('notifications-read')]
    public function refreshCount(): void
    {
        unset($this->unreadCount);
    }

    #[Computed]
    public function unreadCount(): int
    {
        return Auth::user()->reportNotifications()->whereNull('read_at')->count();
    }
};

?>

<span
    class="{{ $this->unreadCount > 0 ? 'ml-auto grid' : 'hidden' }} min-w-5 place-items-center rounded-full bg-[#315ef2] px-1.5 py-0.5 text-[9px] font-bold text-white"
    data-test="sidebar-unread-count"
>
    {{ $this->unreadCount }}
</span>
