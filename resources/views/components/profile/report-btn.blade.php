
<div class="profile__profile-fav"
     data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
    <a href="#" class="popup-button" id="withdrawGift" data-show="#exampleModal3">
        <i class="icon-paper popup-button d-block" data-show="#exampleModal3"></i>

        <span>ریپورت</span>
    </a>
</div>


<div id="exampleModal3" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2> ریپورت </h2>
                <i class="icon-close text-dark"></i>
            </div>
            <div class="modal-body">
                <form onsubmit="ajaxForm(this)" data-action="add-report"
                      action="{{route('users.profile.action',$user->username)}}"
                      method="POST"  class="form-tasvie" >

                    @csrf
                    <div class="row">
                        <div class="col-md-24">
                            <div class="form-group">
                                <textarea style="width: 100%;
  border: 1px solid #eee;
  padding: 10px;
  font-size: 15px;
  font-weight: bold;" name="reportText" id="bio-textarea" rows="4"
                                          placeholder="متن خود را وارد نمایید ..."></textarea>
                            </div>
                        </div>
                    </div>

                    <input type="submit" class="p-2 px-3 mt-2 btn btn-success float-left font-weight-bold"
                           value="ارسال " style="border-radius: 5px;color:white; background: #3daa4f; font-size: 14px">
                </form>
            </div>
        </div>
    </div>
</div>
