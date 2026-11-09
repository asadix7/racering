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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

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
        $this->createChatWithReceiver($receiver);

        return redirect(url('chats') . '?chat_id=User_' . $receiver);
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
                'message' => $lastMessage->message,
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

        $chat = $this->getChat($request->get('chat_id'));



        $message              = new Message();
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
            $public        = Storage::disk('public');
            $file          = request()->file($type);
            $path          = $file->store("chats/{$type}s", 'public');
            $width         = 500;
            $height        = 500;
            $originalImage = Image::make($public->path($path));
            $img           = Image::canvas($originalImage->width(), $originalImage->height());
            $img->fill('#ffffff');
            $img->insert($public->path($path));
            if ($width < $img->width() && $height < $img->height()) {
                $img->fit($width, $height);
            }
            if ($width < $img->width()) {
                $img->resize(null, $height, function ($constraint) {
                    $constraint->aspectRatio();
                });
            }
            if ($height < $img->height()) {
                $img->resize($width, null, function ($constraint) {
                    $constraint->aspectRatio();
                });
            }
            $img->blur(15);
            $hashName   = getFileName(request()->file($type)->hashName()); // Remove extension from file name
            $outputPath = "chats/{$type}s/" . $hashName . '-pre.' . $request->file($type)->getClientOriginalExtension();
            $img->save($public->path($outputPath));
            $size             = $file->getSize();
            $message->message = ['size' => $size, $type => ['preview' => getUploadDir() . $outputPath, 'original' => getUploadDir() . $path]];
        }
        // Video Messages
        elseif ($type == 'video') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'public');
            $size             = $file->getSize();
            $message->message = ['size' => $size, 'original' => getUploadDir() . $path];
        }
        // Audio Messages
        elseif ($type == 'audio') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'public');
            $size             = $file->getSize();
            $message->message = ['size' => $size, 'original' => getUploadDir() . $path];
        }
        // Document Messages
        elseif ($type == 'document') {
            $file             = request()->file($type);
            $path             = $file->store("chats/{$type}s", 'public');
            $size             = $file->getSize();
            $name             = $file->getClientOriginalName();
            $message->message = ['size' => $size, 'name' => $name, 'original' => getUploadDir() . $path];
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
                    'content'     => $message->message,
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
            });
        } else {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی در ارسال پیام پیش آمده';
        }
        return $result;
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
                'message'     => $message->message,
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
