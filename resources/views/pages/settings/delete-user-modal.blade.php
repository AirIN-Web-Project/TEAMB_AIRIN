<div>
    <form wire:submit.prevent="deleteUser">
        <div>
            <label for="password">Password</label>
            <input id="password" type="password" wire:model="password" />
        </div>
        <button type="submit">Delete Account</button>
    </form>
</div>
