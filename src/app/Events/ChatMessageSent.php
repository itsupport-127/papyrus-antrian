<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Sinyal ringan "ada pesan baru/diubah di kanal X". Isi pesan TIDAK ikut disiarkan
 * (channel publik) -- klien mengambilnya lewat endpoint yang butuh login.
 */
class ChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public string $chatChannel) {}

    public function broadcastOn(): array
    {
        return [new Channel('staff-chat')];
    }

    public function broadcastAs(): string
    {
        return 'chat.updated';
    }

    public function broadcastWith(): array
    {
        return ['channel' => $this->chatChannel];
    }
}
