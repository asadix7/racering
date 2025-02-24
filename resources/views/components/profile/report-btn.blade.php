
<div class="profile__profile-fav"
     data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
    <i class="icon-remove-circle popup-button" data-show="#exampleModal3"></i>
    <a href="#" class="popup-button" id="withdrawGift" data-show="#exampleModal3">
        <span>ریپورت</span>
    </a>
</div>


<div id="exampleModal3" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2> ریپورت </h2>
                <i class="icon-close"></i>
            </div>
            <div class="modal-body">
                <form onsubmit="ajaxForm(this)" data-action="add-report"
                      action="{{route('users.profile.action',$user->username)}}"
                      method="POST"  class="form-tasvie" >

                    @csrf
                    <div class="row">
                        <div class="col-md-24">
                            <div class="form-group">
                                <textarea style="width: 100%;" name="reportText" id="bio-textarea" rows="4"
                                          placeholder="متن خود را وارد نمایید ..."></textarea>
                            </div>
                        </div>
                    </div>

                    <input type="submit" class="btn btn-success float-left font-weight-bold"
                           value="ارسال " style="color:white; background: #3daa4f; font-size: 14px">
                </form>
            </div>
        </div>
    </div>
</div>
