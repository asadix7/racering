<?php


    //dd($notification,$notification->data);

    $content =  $notification->data['content'] ?? ( $notification->data['text'] ?? "" ) ;
    $title =  $notification->data['title'] ??  ""  ;
    $type  =  $notification->data['type'] ??  ""  ;
    $object  =  $notification->data['object'] ??  ""  ;

?>

<li data-id="{{$notification->id}}" class="{{is_null($notification->read_at)?'':'read'}}">
    <div class="head">
        <span class="title">{{@$title}}</span>
        <span class="type">{{@$type}}</span>
        <span class="time">{{verta($notification->created_at)->format('Y-n-j H:i')}}</span>
    </div>
    <div class="content">{!! @$content!!}</div>
</li>
