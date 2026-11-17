<div>
    <form wire:submit.prevent="updateProfileInformation">
        <div>
            <label for="name">Name</label>
            <input id="name" type="text" wire:model="name" />
        </div>
        <div>
            <label for="email">Email</label>
            <input id="email" type="email" wire:model="email" />
        </div>
        <button type="submit">Save</button>
    </form>
</div>
