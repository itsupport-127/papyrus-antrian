<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\ChatRead;
use App\Models\User;
use App\Support\ChatChannels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    private function me(): User
    {
        $u = auth()->user();
        abort_unless($u && $u->hasPermission('chat'), 403);

        return $u;
    }

    private function channelFor(User $u, string $channel): string
    {
        abort_unless(ChatChannels::can($u, $channel), 403);

        return $channel;
    }

    /** Ringkasan: kanal + belum dibaca + daftar orang/grup untuk tag. */
    public function state(): JsonResponse
    {
        $me = $this->me();
        $channels = [];
        $people = [];
        $seen = [];
        $total = 0;
        $anyMention = false;

        foreach (ChatChannels::for($me) as $key => $label) {
            $lastRead = (int) (ChatRead::where('user_id', $me->id)->where('channel', $key)->value('last_read_id') ?? 0);
            $base = ChatMessage::where('channel', $key)->where('id', '>', $lastRead)
                ->where('user_id', '!=', $me->id)->whereNull('deleted_at');
            $unread = (clone $base)->count();
            $mention = (clone $base)->whereJsonContains('mentions', $me->id)->count();
            $total += $unread;
            $anyMention = $anyMention || $mention > 0;
            $channels[] = ['key' => $key, 'label' => $label, 'unread' => $unread, 'mention' => $mention];

            foreach (ChatChannels::members($key) as $u) {
                if ($u->id === $me->id || isset($seen[$u->id])) {
                    continue;
                }
                $seen[$u->id] = true;
                $people[] = ['id' => $u->id, 'name' => $u->name, 'handle' => ChatChannels::handle($u), 'role' => $u->role];
            }
        }

        $groups = [];
        foreach (ChatChannels::groups() as $key => [$label]) {
            $groups[] = ['handle' => $key, 'label' => $label];
        }

        return response()->json([
            'me' => ['id' => $me->id, 'name' => $me->name, 'handle' => ChatChannels::handle($me)],
            'channels' => $channels,
            'people' => $people,
            'groups' => $groups,
            'total_unread' => $total,
            'has_mention' => $anyMention,
        ]);
    }

    /** Pesan kanal. ?after=ID -> yang lebih baru dari ID itu; tanpa -> 60 pesan terakhir. */
    public function messages(Request $request, string $channel): JsonResponse
    {
        $me = $this->me();
        $channel = $this->channelFor($me, $channel);
        $after = (int) $request->query('after', 0);

        $hidden = DB::table('chat_hidden_messages')->where('user_id', $me->id)->pluck('chat_message_id')->all();
        $q = ChatMessage::with('user:id,name,avatar_path,updated_at')->where('channel', $channel);
        if ($hidden) {
            $q->whereNotIn('id', $hidden);
        }
        $rows = $after > 0
            ? $q->where('id', '>', $after)->orderBy('id')->limit(200)->get()
            : $q->orderByDesc('id')->limit(60)->get()->reverse()->values();

        // "Terbaca": ada anggota lain yang last_read_id-nya sudah >= id pesan.
        $maxOthersRead = (int) ChatRead::where('channel', $channel)->where('user_id', '!=', $me->id)->max('last_read_id');

        $replyIds = $rows->pluck('reply_to_id')->filter()->unique()->all();
        $replies = $replyIds ? ChatMessage::with('user:id,name')->whereIn('id', $replyIds)->get()->keyBy('id') : collect();

        $out = $rows->map(function (ChatMessage $m) use ($me, $maxOthersRead, $replies) {
            $r = $m->reply_to_id ? $replies->get($m->reply_to_id) : null;

            return [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'name' => $m->user?->name ?? 'Pengguna dihapus',
                'initials' => $m->user?->initials() ?? '?',
                'avatar' => $m->user?->avatarUrl(),
                'body' => $m->deleted_at ? null : $m->body,
                'deleted' => (bool) $m->deleted_at,
                'time' => $m->created_at?->timezone(config('app.timezone'))->format('H:i'),
                'date' => $m->created_at?->timezone(config('app.timezone'))->format('Y-m-d'),
                'mine' => $m->user_id === $me->id,
                'read' => $m->user_id === $me->id && $m->id <= $maxOthersRead,
                'mentions_me' => in_array($me->id, $m->mentions ?? [], true),
                'reply' => $r ? [
                    'id' => $r->id,
                    'name' => $r->user?->name ?? '?',
                    'body' => $r->deleted_at ? 'Pesan dihapus' : mb_substr($r->body, 0, 80),
                ] : null,
            ];
        })->values();

        return response()->json(['messages' => $out, 'last_id' => $rows->max('id') ?? $after]);
    }

    public function send(Request $request, string $channel): JsonResponse
    {
        $me = $this->me();
        $channel = $this->channelFor($me, $channel);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'reply_to_id' => ['nullable', 'integer'],
        ]);
        $body = trim(preg_replace("/\r\n?/", "\n", $data['body']));
        abort_if($body === '', 422, 'Pesan kosong.');

        $replyTo = null;
        if (!empty($data['reply_to_id'])) {
            $replyTo = ChatMessage::where('channel', $channel)->whereKey($data['reply_to_id'])->value('id');
        }

        $msg = ChatMessage::create([
            'channel' => $channel,
            'user_id' => $me->id,
            'body' => $body,
            'reply_to_id' => $replyTo,
            'mentions' => $this->resolveMentions($body, $channel, $me),
        ]);

        // Pengirim otomatis dianggap sudah membaca sampai pesannya sendiri.
        $this->markRead($me, $channel, $msg->id);
        ChatMessageSent::dispatch($channel);

        return response()->json(['id' => $msg->id]);
    }

    public function read(Request $request, string $channel): JsonResponse
    {
        $me = $this->me();
        $channel = $this->channelFor($me, $channel);
        $id = (int) $request->input('last_id', 0);
        if ($id > 0) {
            $before = (int) (ChatRead::where('user_id', $me->id)->where('channel', $channel)->value('last_read_id') ?? 0);
            $this->markRead($me, $channel, $id);
            if ($id > $before) {
                ChatMessageSent::dispatch($channel); // supaya centang ✓✓ pengirim ikut live
            }
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(ChatMessage $message): JsonResponse
    {
        $me = $this->me();
        $this->channelFor($me, $message->channel);
        abort_unless($message->user_id === $me->id || $me->isAdmin(), 403);

        $message->update(['deleted_at' => now()]);
        ChatMessageSent::dispatch($message->channel);

        return response()->json(['ok' => true]);
    }

    /** "Hapus untuk saya": sembunyikan pesan hanya dari tampilan user ini. */
    public function hide(ChatMessage $message): JsonResponse
    {
        $me = $this->me();
        $this->channelFor($me, $message->channel);
        DB::table('chat_hidden_messages')->insertOrIgnore(['user_id' => $me->id, 'chat_message_id' => $message->id]);

        return response()->json(['ok' => true]);
    }

    private function markRead(User $me, string $channel, int $id): void
    {
        $row = ChatRead::firstOrCreate(['user_id' => $me->id, 'channel' => $channel]);
        if ($id > $row->last_read_id) {
            $row->update(['last_read_id' => $id]);
        }
    }

    /** Ubah @handle / @grup di teks menjadi daftar id user (hanya anggota kanal itu). */
    private function resolveMentions(string $body, string $channel, User $me): array
    {
        if (!preg_match_all('/@([a-z0-9]+)/i', $body, $m)) {
            return [];
        }
        $tokens = array_unique(array_map('strtolower', $m[1]));
        $members = ChatChannels::members($channel);
        $ids = [];

        foreach ($tokens as $t) {
            $groups = ChatChannels::groups();
            if (isset($groups[$t])) {
                $role = $groups[$t][1];
                foreach ($members as $u) {
                    if ($role === null || $u->role === $role) {
                        $ids[] = $u->id;
                    }
                }
                continue;
            }
            foreach ($members as $u) {
                if (ChatChannels::handle($u) === $t) {
                    $ids[] = $u->id;
                }
            }
        }

        return array_values(array_diff(array_unique($ids), [$me->id]));
    }
}
