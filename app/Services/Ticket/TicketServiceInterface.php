<?php

namespace App\Services\Ticket;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;

interface TicketServiceInterface
{
    public function addMessage(Ticket $ticket, Collection $data): bool;

    public function createNewTicket(User $user, Collection $data): Ticket;
}
