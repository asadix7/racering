

@if($allowSentSMSToParticipants)

    <div class="custom-checkbox">
        <input name="want_send_sms" value="1" id="c22"
               {{(bool)old('want_send_sms',($competition->want_send_sms??0) ==1) ? 'checked':''}} type="checkbox">
        <label for="c22">مایل به ارسال پیامک به شرکت کننده و کسر آن از حسابم هستم</label>
    </div>


@endif



<div class="custom-checkbox">
    <input name="is_private" value="1" id="c2"
           {{(bool)old('is_private',!(bool) ($competition->is_public ?? 1))? 'checked':''}} type="checkbox">
    <label for="c2">مسابقه خصوصی است</label>
</div>