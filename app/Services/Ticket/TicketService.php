<?php

namespace App\Services\Ticket;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TicketService implements TicketServiceInterface
{
    public function createNewTicket(User $user, Collection $data): Ticket
    {
        $ticket = $user->tickets()->create([
            'subject'        => $data->get('subject'),
            'competition_id' => $data->get('competition_id'),
        ]);

        $this->attachDepartment($ticket, $data);

        return  $ticket;
    }

    private function attachDepartment(Ticket $ticket, Collection $data): void
    {
        $ticket->categories()->attach($data->get('department_id'));
    }

    public function addMessage(Ticket $ticket, Collection $data): bool
    {
        try {
            $this->saveMessage($ticket, $data);
            return  true;
        } catch (Exception $e) {
            return false;
        }
    }
    private function saveMessage(Ticket $ticket, Collection $data)
    {
        $content = $this->prepareMessage($data);
        $userID  = $data->get('user')->id;
        $this->storeMessage($ticket, $content, $userID);
    }
    private function prepareMessage(Collection $data)
    {
        $content = [
            'text' => nl2br(strip_tags($data->get('text'))),
        ];

        $content = $this->fetchAttachments($data->get('attachments'), $content);

        $content = collect($content)->sortByDesc('type')->toArray();

        return $content;
    }
    private function fetchAttachments($attachments, array $content): array
    {
        if (!is_null($attachments)) {
            foreach ($attachments as $file) {
                if ($file->isValid()) {
                    if (in_array($file->extension(), ['jpg', 'png'])) {
                        $fileType = 'photo';
                    } elseif (in_array($file->extension(), ['mp3'])) {
                        $fileType = 'audio';
                    } else {
                        $fileType = 'document';
                    }
                    $path                     = $file->store('tickets/' . $fileType, 'public');
                    $content['attachments'][] = [
                        'type' => $fileType,
                        'path' => $path,
                        'name' => strip_tags(Str::limit($file->getClientOriginalName(), 30)),
                    ];
                }
            }
        }
        return $content;
    }
    private function storeMessage(Ticket $ticket, array $content, int $userID): void
    {
        $ticket->messages()->create([
            'user_id' => $userID,
            'content' => $content,
        ]);
    }
    public function changeTicketStatus(Ticket $ticket, TicketStatus $status = TicketStatus::WAITING): bool
    {
        $ticket->status = $status->value;

        return $ticket->save();
    }
}
