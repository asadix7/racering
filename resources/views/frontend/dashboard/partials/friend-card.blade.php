{{-- "My friends" card: suggested-user card with an unfollow / remove-follower action --}}
<x-su-card class="dl-friend" :user="$user" :primary-game="$game" :placement="convert2persian($user->placement())">
    <x-slot name="action">
        @if($follower)
            <button type="button" class="dl-text-btn dl-text-btn--danger dl-friend__action dl-friend-remove"
                    data-id="{{ $user->id }}" data-name="{{ $user->displayName(false) }}">
                حذف
                <span class="dl-ico" style="--s:16px;--ico:url('{{ asset('assets/img/icons/dl-close-circle.svg') }}')"></span>
            </button>
        @else
            <button type="button" class="dl-text-btn dl-friend__action dl-friend-unfollow"
                    data-id="{{ $user->id }}" data-type="{{ $user->getMorphClass() }}" data-name="{{ $user->displayName(false) }}">
                دنبال شده
                <span class="dl-ico" style="--s:16px;--ico:url('{{ asset('assets/img/icons/dl-check-big.svg') }}')"></span>
            </button>
        @endif
    </x-slot>
</x-su-card>
