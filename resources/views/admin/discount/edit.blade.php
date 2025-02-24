@extends('admin.layouts.master')

@section('title','ویرایش کدتخفیف ها')
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
              <div class="card">
                  <div class="card-body">
                      <div class="row">
                         <div class="col">
                             <h5>ویرایش کدتخفیف</h5>
                             <form action="{{ route('admin.discount.update',$plan->id) }}" method="post">
                                 @csrf
                                 @method('patch')
                                 <div class="modal-body">
                                     <div class="form-group">
                                         <label for="">نام کد تخفیف </label>
                                         <input type="text" class="form-control" name="name" value="{{ $plan->name }}">
                                     </div>
                                     <div class="form-group">
                                         <label for="">میزان کد تخفیف
                                             ( تومان )</label>
                                         <input type="text" class="form-control"
                                                name="value" value="{{ number_format( (int) $plan->value) }}">
                                     </div>
                                     <div class="filter-group">
                                         <label>از تاریخ </label>
                                         <input class="form-control fc-datepicker hasDatepicker2"
                                                value="{{ verta($plan->start_at)->format('Y-m-d') }}" placeholder="ماه / روز / سال"
                                                name="from" type="text" id="dp1695380339021">
                                     </div>
                                     <div class="filter-group ">
                                         <label>تا تاریخ </label>
                                         <input class="form-control fc-datepicker hasDatepicker2" placeholder="ماه / روز / سال"
                                                name="to"  value="{{ verta($plan->end_at)->format('Y-m-d') }}"
                                                type="text" id="dp1695380339021">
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

