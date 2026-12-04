<!DOCTYPE html>
<head>
    <title>Pusher Test</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="{{asset('admin/plugins/bootstrap/css/bootstrap.min.css')}}" rel="stylesheet"/>
    <script src="{{asset('admin/plugins/bootstrap/js/bootstrap-rtl.js')}}"></script>
    <script src="{{asset('admin/plugins/jquery/jquery.min.js')}}"></script>
    <script src="{{ asset('assets/js/pusher.min.js') }}"></script>
</head>
<body>
<h1>Pusher Test</h1>
<p>
    Try publishing an event to channel <code>my-channel</code>
    with event name <code>my-event</code>.
</p>
<div class="col-6 m-auto text-right" dir="rtl">
<form id="chatForm" onsubmit="sendMessage()">
    @CSRF
    <div class="form-group">
        <label class="form-label">آیدی گیرنده : </label>
        <input type="text" placeholder="آیدی گیرنده" value="User_2" name="chat_id" class="form-control">
    </div>
    <div class="form-group">
        <label class="form-label">نوع پیام : </label>
        <input type="text" placeholder="نوع پیام" value="text" name="type" class="form-control">
    </div>
    <div class="form-group">
        <label class="form-label">محتوای پیام : </label>
        <input type="text" placeholder="پیام" value="123" name="message" class="form-control">
    </div>
    <div class="form-group">
        <input type="submit" value="ارسال پیام" class="form-control btn-primary">
    </div>
</form>
</div>
<script>
    // Enable pusher logging - don't include this in production
    Pusher.logToConsole = true;
    const pusher = new Pusher(@json(config('broadcasting.connections.pusher.key')), Object.assign({
        cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            }
        }
    }, @json(config('broadcasting.connections.pusher.client'))));
    const privateChannel = pusher.subscribe('private-iChat.{{auth()->id()}}');
    privateChannel.bind('newMessage', function(data){
        console.info("Socket says : ");
        console.log(data);
    });
    function sendMessage(){
        event.preventDefault();
        let _token = $('#chatForm input[name=_token]').val();
        let chat_id = $('#chatForm input[name=chat_id]').val();
        let type = $('#chatForm input[name=type]').val();
        let message = $('#chatForm input[name=message]').val();
        $.ajax({
            url:"{{route('api.chat.sendMessage')}}",
            type:"POST",
            data:{
                chat_id: chat_id,
                type: type,
                text: message,
                _token: _token
            },
            success:function(response){
                console.info('Request sent result :');
                console.log(response);
            }
        });
    }
</script>
</body>
