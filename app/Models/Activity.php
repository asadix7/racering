<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;
    protected $table    = 'activity_log'; // جدول دیتابیس فعالیت کاربران
    protected $fillable = [
        'id',
        'user_id',
        'activity',
        'section',
        'action',
        'created_at',
        'updated_at',
    ];


    public function user()
    {
        return  $this->belongsTo(User::class, 'user_id');
    }

    public function log_type()
    {
        switch ($this->section) {
            case "BlogPost":
                $name = ' مجله خبری';
                break;
            case "Competitions":
                $name = ' مسابقه ';
                break;
            case "tweets":
            case "Tweet":
                $name = ' دیوار ';
                break;
            default:
                $name = $this->commentable_type;
                break;
        }
        return $name;
    }




    public function delete_for()
    {
        $activities      = json_decode($this->activity);
        $title           = $activities->title   ?? '';
        $activities_text = $activities->content ?? '';

        $link = $this->comment_link($activities);

        $address = '<a href="' . $link . '">' . $title . '</a>';


        switch ($this->section) {
            case "BlogPost":
                $name = ' مجله خبری';
                break;
            case "Competitions":
                $name = ' مسابقه ';
                break;
            case "tweets":
            case "Tweet":
            default:

                $for_id   = $activities->parent_id ?? 0;
                $for_user = user::find($activities->to_id); // مشخص کردن کامنت مورد نظر

                if ($for_id) {
                    $for_object = tweet::find($for_id); // مشخص کردن کامنت مورد نظر
                    if ($for_object) {
                        $for_object_title = "برای نوشته   " . $for_object->title;
                        $link             = route("users.profile", $for_user->username . "?did={$for_object->id}#wall" );
                    } else {
                        $for_object_title = "برای نوشته حذف شده   ";
                        $link             = "#";
                    }
                } else {
                    $for_object_title = "برای دیوار   " . $for_user->username;
                    $link             = route("users.profile", $for_user->username . '?wall=tweets');
                }
                $activities_text = $activities_text?->text ?? "";
                $address         = '<a href="' . $link . '">' . $for_object_title . '</a>';
                break;
        }


        return '<span>  عنوان : ' . $title . '  </span> <br> <span>  با متن :  <br> <p>' . $activities_text . ' </p>' . $address;
    }


    public function comment_link($activities)
    {
        $name           = $activities->commentable_type ?? '';
        $link           = '';
        $commentable_id = $activities->commentable_id ?? ''; // بازیابی مدل مرتبط با کامنت


        switch ($name) {
            case "BlogPost":
                $blog_data = BlogPost::find($commentable_id);
                if ($blog_data) {
                    $link = route('blog.single', $blog_data->slug);
                } else {
                    $link = "#";
                }
                break;
            case "Competitions":
                $Competition_data = Competition::find($commentable_id);
                if ($Competition_data) {
                    $link = route('competitions.single', $Competition_data->slug);
                } else {
                    $link = "#";
                }
                break;
        }


        return $link;
    }


    public function render($activities)
    {
        $from_user = user::find($activities->from_id); // مشخص کردن کامنت مورد نظر

        switch ($activities->type) {
            case "text":
                return view('frontend.layouts.tweets.text', [
                    'tweet' => $activities,
                    'user'  => $from_user->first(),
                    'time'  => verta($activities->created_at),
                ])->render();
                break;
            case "audio":
                return view('frontend.layouts.tweets.audio', [
                    'tweet' => $activities,
                    'user'  => $from_user->first(),
                    'time'  => verta($activities->created_at),
                ])->render();
                break;
            case "video":
                return view('frontend.layouts.tweets.video', [
                    'tweet' => $activities,
                    'user'  => $from_user->first(),
                    'time'  => verta($activities->created_at),
                ])->render();
                break;
            case "photo":
                return view('frontend.layouts.tweets.photo', [
                    'tweet' => $activities,
                    'user'  => $from_user->first(),
                    'time'  => verta($activities->created_at),
                ])->render();
                break;
            case "competition":
                $competition = $activities->competition();
                if (is_null($competition)) {
                    return null;
                }
                return view('frontend.layouts.tweets.competition', [
                    'tweet'       => $activities,
                    'user'        => $from_user->first(),
                    'time'        => verta($activities->created_at),
                    'competition' => $competition,
                ])->render();
                break;
            default:
                return null;
        }
    }
}
