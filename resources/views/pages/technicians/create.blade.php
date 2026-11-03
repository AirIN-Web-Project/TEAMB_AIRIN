<?php

use App\Models\Technician;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add technician')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $region_id = '';
    public string $availability = 'available';
    public string $max_active_tasks = '3';

    /**
     * Validation rules for the add technician form.
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'region_id' => ['required', 'integer', 'min:1'],
            'availability' => ['required', 'in:available,unavailable'],
            'max_active_tasks' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * Create the technician account and its profile.
     */
    public function save(): void
    {
        $validated = $this->validate();

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            Technician::create([
                'user_id' => $user->id,
                'region_id' => $validated['region_id'],
                'availability' => $validated['availability'],
                'max_active_tasks' => $validated['max_active_tasks'],
            ]);
        });

        $this->reset();

        Flux::toast(variant: 'success', text: __('Technician added.'));
    }
}; ?>

<section class="w-full">
    <flux:heading size="xl" level="1">{{ __('Add technician') }}</flux:heading>
    <flux:subheading>{{ __('Create a technician account and assign a region') }}</flux:subheading>

    <form wire:submit="save" class="my-6 w-full max-w-lg space-y-6">
        <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus />
        <flux:input wire:model="email" :label="__('Email')" type="email" required />
        <flux:input wire:model="password" :label="__('Password')" type="password" required viewable />
        <flux:input wire:model="password_confirmation" :label="__('Confirm password')" type="password" required />

        <flux:input wire:model="region_id" :label="__('Region ID')" type="number" min="1" required />

        <flux:select wire:model="availability" :label="__('Availability')">
            <flux:select.option value="available">{{ __('Available') }}</flux:select.option>
            <flux:select.option value="unavailable">{{ __('Unavailable') }}</flux:select.option>
        </flux:select>

        <flux:input wire:model="max_active_tasks" :label="__('Max active tasks')" type="number" min="1" max="20" required />

        <flux:button variant="primary" type="submit" data-test="add-technician-button">
            {{ __('Save') }}
        </flux:button>
    </form>
</section>