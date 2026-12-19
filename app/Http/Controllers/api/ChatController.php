<?php

namespace App\Http\Controllers\api;

use App\Events\messageSent;
use App\Events\MessageSeen;
use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\Chatable;
use App\Models\Message;
use App\Models\User;
use App\Rules\ChatId;
use App\Rules\ChatTypes;
use App\Services\AntiSpamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManager;

class ChatController extends Controller
{
    //Get Authenticated User
    private User $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    public function createChat($receiver)
    {
        abort_unless(User::whereKey($receiver)->where('type', '<>', 0)->where('id', '<>', $this->user->id)->exists(), 404);
        $this->getChat("User_{$receiver}");

        return redirect(url('chats') . '?chat_id=User_' . $receiver);
    }

    public function search(Request $request): array
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $query = trim($validated['q']);
        if (mb_strlen($query) < 2) {
            return ['ok' => true, 'users' => []];
        }

        $pattern = '%' . addcslashes($query, '\\%_') . '%';

        $users = User::where('type', '<>', 0)
            ->where('id', '<>', $this->user->id)
            ->where(function ($builder) use ($pattern) {
                $builder->where('username', 'LIKE', $pattern)
                    ->orWhere('displayName', 'LIKE', $pattern);
            })
            ->orderBy('username')
            ->limit(10)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'username' => $user->username,
                'displayName' => $user->displayName(),
                'avatar' => $user->avatar(),
            ]);

        return ['ok' => true, 'users' => $users];
    }

    public function chatList(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'chat_id'  => ['nullable', 'string', new ChatId()],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->errors()->first();
        }
        else {

            $chats = $this->user->chats();

            if ($request->filled('status') and $request->status==2) {
                $chats = $this->user->liked()->where('likeable_type','User');
            }else if ($request->filled('status')) {
                $chats = $chats->where(['status' => $request->get('status')]);
            }

            $chats = $chats->orderBy('updated_at', 'DESC')->take(50)->get();

            if($request->get('chat_id')){
                $specificChatData  = $this->getChat($request->get('chat_id'));
                // بررسی اینکه آیا چت با chatID در میان چت‌ها هست یا نه
                $chatIDs = $chats->pluck('id')->toArray();
                if (!in_array($specificChatData->id, $chatIDs)) {
                    $chats->prepend($specificChatData);
                }
            }




            if ($chats->isNotEmpty()) {
                $result['ok']     = true;
                $result['result'] = $chats->map(function ($chat) {
                    return $this->chatDetails($chat);
                });
            } else {
                $result['ok']  = false;
                $result['msg'] = 'چتی یافت نشد !';
                $result['result'] = [];
            }
        }
        return $result;
    }
    private function chatDetails($chat)
    {
        $details = [];
        if ($chat instanceof Chat)
        {
            if ($chat->type === 'private')
            {
                $user = $chat->users()->firstWhere('users.id', '<>', auth()->id());
                if (!is_null($user))
                {
                    $details['chat_id'] = "User_{$user->id}";
                    $details['id'] = $user->id;
                    $details['username'] = $user->username;
                    $details['displayName'] = !empty($user->displayName) ? $user->displayName : $user->username;
                    $details['avatar'] = $user->avatar();
                    $details['isOnline'] = $user->is_online();
                    $details['lastSeen'] = $user->lastSeen();
                    $details['unreadCount'] = $chat->messages()->where(['from_id' => $user->id, 'seen' => '0'])->count();
                } else
                {
                    $details['displayName'] = 'کاربر حذف شده';
                    $details['avatar'] = '';
                    $details['lastSeen'] = 'خیلی وقت پیش';
                    $details['unreadCount'] = '0';
                }
            }

            $details['type'] = $chat->type;
            $details['lastMessage'] = $this->getLastMessage($chat);
            $details['isArchive'] = $chat->isArchive();
        }
        else{
            $user = $chat->likeable;
            $details['chat_id'] = "User_{$user->id}";

            $details['displayName'] = !empty($user->displayName) ? $user->displayName : $user->username;
            $details['avatar'] = $user->avatar();
            $details['id'] = $user->id;
            $details['username'] = $user->username;
            $details['isOnline'] = $user->is_online();
            $details['lastSeen'] = $user->lastSeen();
        }
        return $details;
    }
    private function getLastMessage($chat)
    {
        /** @var Chat $chat */
        $lastMessage = null;
        if($chat instanceof Chat){

            $lastMessage = $chat->messages()->latest()->first();
        }

        if (is_null($lastMessage)) {
            return [
                'type'    => 'text',
                'message' => ['text' => 'پیامی وجود ندارد'],
            ];
        } else {
            return [
                'type'    => $lastMessage->contentType,
                'message' => $this->publicContent($lastMessage->message),
                'id' => $lastMessage->id,
                'seen' => $lastMessage->seen,
                'Isme' => $this->checkSenderIsCurrentUser($lastMessage),
            ];
        }
    }


    public function fetchMessages(Request $request): array
    {
        $result    = [];
        $validator = Validator::make($request->all(), [
            'chat_id'   => ['required', 'string', new ChatId()],
            'show_from' => ['nullable', 'string'],
            'take'      => ['nullable', 'integer', 'max:100', 'min:10'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا

            return  $result ;
        }
        $chat = $this->getChat($request->get('chat_id'));
        /** @var Chat $chat */


        $take = $request->filled('take') ? (int)$request->get('take') : 1;
        if (!is_null($chat)) {
            if ($chat->messages()->exists()) {
                $result['ok']   = true;

                $result['chat'] = $this->chatDetails($chat);


                $result['messages'] =  $this->FetchChatMessage($request, $chat);



            }
            else {
                $result['ok']  = false;
                $result['msg'] = 'پیامی برای نمایش وجود ندارد';
            }
        }
        else {
            $result['ok']  = false;
            $result['msg'] = 'چت موردنظر یافت نشد';
        }

         return $result;
    }

    public function deleteMessage(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'chat_id' => ['required', 'string', new ChatId()],
            'id'      => ['required', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $chat = $this->getChat($request->get('chat_id'));
            if (!is_null($chat)) {
                $message = $chat->messages()->firstWhere(['id' => $request->get('id'), 'from_type' => 'User', 'from_id' => $this->user->id]);
                if (!is_null($message) && $message->delete()) {
                    $result['ok']     = true;
                    $result['result'] = 'پیام مورد نظر حذف شد';
                } else {
                    $result['ok']  = false;
                    $result['msg'] = 'پیام مورد نظر وجود ندارد';
                }
            } else {
                $result['ok']  = false;
                $result['msg'] = 'چت موردنظر یافت نشد';
            }
        }
        return $result;
    }

    public function seenMessage(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'chat_id' => ['required', 'string', new ChatId()],
            'id'      => ['required', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $chat = $this->getChat($request->get('chat_id'));
            if (!is_null($chat)) {
                $message = $chat->messages()->where('from_id', '<>', $this->user->id)->firstWhere(['id' => $request->get('id')]);
                if (!is_null($message)) {
                    if ($message->seen == 0) {
                        $message->seen = 1;
                        $message->save();
                        app()->terminating(function () use ($message, $chat) {
                            event(new MessageSeen($message->from_id, $message->id, $chat->id));
                        });
                        $result['ok']     = true;
                        $result['result'] = 'پیام مورد نظر سین شد';
                    } else {
                        $result['ok']     = true;
                        $result['result'] = 'پیام مورد نظر قبلا سین شده است';
                    }
                } else {
                    $result['ok']  = false;
                    $result['msg'] = 'پیام مورد نظر وجود ندارد';
                }
            } else {
                $result['ok']  = false;
                $result['msg'] = 'چت موردنظر یافت نشد';
            }
        }
        return $result;
    }

    public function sendMessage(Request $request): array
    {
        $result    = [];
        $validator = Validator::make($request->all(), [
            'chat_id'  => ['required', 'string', new ChatId()],
            'type'     => ['required', 'string', new ChatTypes()],
            'text'     => ['sometimes', 'required', 'string'],
            'photo'    => ['sometimes', 'required', 'file', 'max:20480', 'mimes:jpg,jpeg,png,gif'],
            'video'    => ['sometimes', 'required', 'file', 'max:20480', 'mimes:mp4,mkv,avi,mpg,mpeg,mov,3gp'],
            'audio'    => ['sometimes', 'required', 'file', 'max:20480', 'mimes:mp3,wav,aac,ogg,flac,m4a,aac,oga'],
            'document' => ['sometimes', 'required', 'file', 'max:20480', 'mimes:pdf,doc,docx,gz,zip,rar,7z,ppt,pptx,svg,tar,txt,csv'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages();
            return $result;
        }


        // A file that exceeds PHP's upload_max_filesize / post_max_size never reaches
        // the request, so report it instead of crashing on a null upload.
        $sentType = $request->get('type');
        if ($sentType !== 'text' && !$request->hasFile($sentType)) {
            return ['ok' => false, 'msg' => 'فایل دریافت نشد؛ احتمالاً حجم آن از حد مجاز سرور بیشتر است'];
        }

        $fingerprint = $sentType === 'text'
            ? $request->get('chat_id') . '|' . trim((string) $request->get('text'))
            : $request->get('chat_id') . '|' . $sentType . '|' . optional($request->file($sentType))->getClientOriginalName() . '|' . optional($request->file($sentType))->getSize();
        $spam = app(AntiSpamService::class)->checkMessage($request, $fingerprint);
        if (!$spam['ok']) return $spam;

        $chat = $this->getChat($request->get('chat_id'));



        $message              = new Message();
        $message->id          = (string) Str::uuid();
        $message->from_id     = $this->user->id;
        $message->from_type   = $this->user->getMorphClass();
        $message->contentType = $request->get('type');
        if ($request->filled('reply_to') && $chat->messages()->where(['id' => $request->get('reply_to')])->exists()) {
            $message->reply_id = $request->get('reply_to');
        }
        $type = $request->get('type');
        // Text Messages
        if ($type == 'text') {
            $message->message = [$type => $request->get($type)];
        }
        // Photo Messages
        elseif ($type == 'photo') {
            $public        = Storage::disk('private');
            $file          = request()->file($type);
            $path          = $file->store("chats/{$type}s", 'private');
            $width         = 500;
            $height        = 500;
            $manager = ImageManager::gd(autoOrientation: false);
            $originalImage = $manager->read($public->path($path));
            $img = $manager->create($originalImage->width(), $originalImage->height())
                ->fill('#ffffff')
                ->place($originalImage);
            if ($width < $img->width() && $height < $img->height()) {
                $img->cover($width, $height);
            } else {
                $img->scaleDown(width: $width, height: $height);
            }
            $img->blur(15);
            $hashName   = getFileName(request()->file($type)->hashName()); // Remove extension from file name
            $outputPath = "chats/{$type}s/" . $hashName . '-pre.' . $request->file($type)->getClientOriginalExtension();
            $img->save($public->path($outputPath));
            $size             = $file->getSize();
            $message->message = [
                'size' => $size,
                $type  => [
                    'preview' => $this->mediaUrl($message, 'preview'),
                    'original' => $this->mediaUrl($message, 'original'),
                ],
                'path' => $path,
                'preview_path' => $outputPath,
            ];
        }
        // Video Messages
        elseif ($type == 'video') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'private');
            $size             = $file->getSize();
            $message->message = ['size' => $size, 'original' => $this->mediaUrl($message, 'original'), 'path' => $path];
        }
        // Audio Messages
        elseif ($type == 'audio') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'private');
            $size             = $file->getSize();
            $message->message = ['size' => $size, 'original' => $this->mediaUrl($message, 'original'), 'path' => $path];
        }
        // Document Messages
        elseif ($type == 'document') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'private');
            $size             = $file->getSize();
            $name             = $file->getClientOriginalName();
            $message->message = ['size' => $size, 'name' => $name, 'original' => $this->mediaUrl($message, 'original'), 'path' => $path];
        }
        if ($chat->messages()->save($message)) {
            DB::table('chats')->where('id', $chat->id)->update(['updated_at' => $message->created_at]);
            $receiver     = $this->chatIdParser($request->get('chat_id'));
            $result['ok'] = true;

            $v        = verta($message->created_at);
            $date     = $v->format('Y.n.j - H:i');
            $time     = $v->format('H:i');
            $dayKey   = $v->format('Y.n.j');
            $dayLabel = $v->format('l، d %B');



            $result['result'] = [
                'message' => [
                    'id'          => $message->id,
                    'from'        => "{$message->from_type}_{$message->from_id}",
                    'to'          => "{$receiver['type']}_{$receiver['id']}",
                    'seen'        => 0,
                    'Isme'        => $this->checkSenderIsCurrentUser($message),
                    'date'        => $date,
                    'time'        => $time,
                    'day_key'     => $dayKey,
                    'day_label'   => $dayLabel,
                    'created_at'  => optional($message->created_at)->toDateTimeString(),
                    'contentType' => $message->contentType,
                    'content'     => $this->publicContent($message->message),
                ],
                'from' => [
                    'chat_id'        => $message->from_type . '_' . $message->from_id,
                    'displayName'    => $this->user->displayName(),
                    'profilePicture' => $this->user->avatar('small'),
                ],

            ];
            // Defer broadcasting until after the HTTP response is sent so text sends
            // do not wait on network I/O to the broadcaster.
            app()->terminating(function () use ($receiver, $result) {
                event(new messageSent($receiver['id'], $result));
                if ($receiver['type'] === $this->user->getMorphClass()) {
                    $text = $result['result']['message']['content']['text'] ?? null;
                    \App\Services\WebPushService::sendToUser(
                        $receiver['id'],
                        $result['result']['from']['displayName'] ?? 'پیام جدید',
                        is_string($text) && $text !== '' ? $text : 'یک پیام جدید برای شما ارسال شد',
                        route('chats'),
                        'chat-' . $result['result']['message']['from']
                    );
                }
            });
        } else {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی در ارسال پیام پیش آمده';
        }
        return $result;
    }


    private function mediaUrl(Message $message, string $variant): string
    {
        return route('chat.media', ['message' => $message->id, 'variant' => $variant]);
    }

    private function publicContent($content)
    {
        if (is_array($content)) {
            unset($content['path'], $content['preview_path']);
        }
        return $content;
    }

    /**
     * Serve a chat attachment only to participants of the chat it belongs to.
     */
    public function media(string $message, string $variant)
    {
        $message = Message::findOrFail($message);
        $chat    = Chat::findOrFail($message->chat_id);

        $isParticipant = $chat->users()->where('users.id', $this->user->id)->exists()
            || $chat->creator_id == $this->user->id
            || $chat->receiver_id == $this->user->id;
        abort_unless($isParticipant, 404);

        $content = $message->message;
        $key     = $variant === 'preview' ? 'preview_path' : 'path';
        $path    = $content[$key] ?? null;
        abort_if(!in_array($variant, ['original', 'preview'], true) || !$path, 404);

        $disk = Storage::disk('private');
        // Guard against path traversal and files outside the chat folder.
        abort_unless(Str::startsWith($path, 'chats/') && !Str::contains($path, '..') && $disk->exists($path), 404);

        $headers = [
            'Cache-Control'          => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($message->contentType === 'document') {
            return response()->download($disk->path($path), $content['name'] ?? basename($path), $headers);
        }
        return response()->file($disk->path($path), $headers);
    }

    private function getChat($chat_id)
    {
        if (is_null($chat_id)) return null;

        $receiver = $this->chatIdParser($chat_id);
        $cacheKey = "chat_pair_{$this->user->id}_{$receiver['type']}_{$receiver['id']}";

        $resolvedId = Cache::remember($cacheKey, 86400, function () use ($receiver) {
            return $this->user->chats()->whereHas('users', function ($query) use ($receiver) {
                $query->where(['chatables.chatable_type' => $receiver['type'], 'chatables.chatable_id' => $receiver['id']]);
            })->value('chats.id');
        });

        if ($resolvedId) {
            return Chat::find($resolvedId);
        }

        $chat = $this->user->chats()->create(['type' => 'private']);
        $chat->users()->attach([$receiver['id']]);
        Cache::put($cacheKey, $chat->id, 86400);
        return $chat;
    }

    private function chatIdParser($chat_id)
    {
        $receiver = explode('_', $chat_id);
        $receiver = ['type' => $receiver[0], 'id' => $receiver[1]];
        return $receiver;
    }



    private function prepareMessages(\Illuminate\Database\Eloquent\Relations\HasMany $messages)
    {

       return $messages->get()->map(function ($message) {
            $v = verta($message->created_at);
            $date = $v->format('Y.n.j - H:i');
            return [
                'id'          => $message->id,
                'contentType' => $message->contentType,
                'message'     => $this->publicContent($message->message),
                'seen'        => $message->seen,
                'Isme'        => $this->checkSenderIsCurrentUser($message),
                'date'        => $date,
                'time'        => $v->format('H:i'),
                'day_key'     => $v->format('Y.n.j'),
                'day_label'   => $v->format('l، d %B'),
                'created_at'  => optional($message->created_at)->toDateTimeString(),
            ];
        });
    }

    private function FetchChatMessage(request  $request ,Chat $chat)
    {

        $messages  = $chat->messages()->orderBy('created_at', 'ASC')->take(500);

        if ($request->filled('show_from')) {
            $showFrom = $chat->messages()->firstWhere(['id' => $request->get('show_from')]);
            if (!is_null($showFrom)) {
                $messages->where('created_at', '<=', $showFrom->created_at);
            }
        }

        return $this->prepareMessages($messages);
    }

    private function checkSenderIsCurrentUser($message)
    {
        return $message->from_id == auth()->id() ;
    }

    private function createChatWithReceiver($receiverUserID)
    {
        $userId   = \auth()->id();
        $chatId   = 'default-chat-' . time();
        $lastChat = Chat::where([
            'creator_id'  => $userId,
            'receiver_id' => $receiverUserID,
        ])->count();

        if ($lastChat == 0) {
            Chat::create([
                'id'          => $chatId,
                'type'        => 'private',
                'status'      => 1,
                'creator_id'  => $userId,
                'receiver_id' => $receiverUserID,
            ]);
            Chatable::create([
                'chat_id'       => $chatId,
                'chatable_type' => 'User',
                'chatable_id'   => $userId,
            ]);
            Chatable::create([
                'chat_id'       => $chatId,
                'chatable_type' => 'User',
                'chatable_id'   => $receiverUserID,
            ]);
        }
    }
}
