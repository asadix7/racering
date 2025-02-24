<label class="game-id">پلتفرم
    <select name="gameid[]" class="form-control">
        <option value="">انتخاب کنید</option>
        @foreach($games as $game)
            <option value="{{$game->id}}" {{$user->province_id === $game->id?'selected':''}}>{{$game->name}}</option>
        @endforeach
    </select>
</label>

<label class="usergameid">آی دی بازی
    <input id=""    class="form-control ltr wd-xl-250"  name="gameUsername[]"
           type="text" placeholder="نام کاربری" value="">
</label>