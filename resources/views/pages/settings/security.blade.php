<div>
    <form wire:submit.prevent="updatePassword">
        <div>
            <label for="current_password">Current Password</label>
            <input id="current_password" type="password" wire:model="current_password" />
        </div>
        <div>
            <label for="password">New Password</label>
            <input id="password" type="password" wire:model="password" />
        </div>
        <div>
            <label for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" />
        </div>
        <button type="submit">Update password</button>
    </form>
</div>
