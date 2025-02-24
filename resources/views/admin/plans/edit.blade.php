@extends('admin.layouts.master')

@section('title','ویرایش تعرفه ها')
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
              <div class="card">
                  <div class="card-body">
                      <div class="row">
                         <div class="col">
                             <h5>ویرایش تعرفه</h5>
                             <form action="{{ route('admin.plans.update',$plan->id) }}" method="post">
                                 @csrf
                                 @method('patch')
                                 <div class="modal-body">
                                     <div class="form-group">
                                         <label for="">نام فارسی</label>
                                         <input type="text" class="form-control" name="name" value="{{ $plan->name }}">
                                     </div>
                                     <div class="form-group">
                                         <label for="">تعداد روز</label>
                                         <input type="text" class="form-control" name="days" value="{{ $plan->days }}">
                                     </div>
                                     <div class="form-group">
                                         <label for="">مبلغ (تومان)</label>
                                         <input type="text" class="form-control" name="amount" value="{{ $plan->amount }}">
                                     </div>
                                 </div>
                                 <div class="modal-footer">
                                     <button type="submit" class="btn btn-primary">ویرایش</button>
                                 </div>
                             </form>
                         </div>
                      </div>
                  </div>
              </div>
            </div>
        </div>
    </div>





@error('error')
  <script>
      toastr.options =
          {
              "closeButton" : true,
              "progressBar" : true,
              "positionClass": "toast-bottom-left"
          }
      toastr.error("{{ $message }}");
  </script>
    @enderror




@endsection

