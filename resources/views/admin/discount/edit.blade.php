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
                                     <div class="form-group">
                                         <label for="">مسابقه</label>
                                         <select id="competitions" name="competitions[]" class="form-control" multiple>
                                             <option value="" disabled >مسابقه را انتخاب کنید</option>
                                             @foreach($competitions as $competition)
                                                 <option {{in_array($competition->id,$plan->competitions->pluck('id')->toArray()) ? "selected" : ""}}  value="{{$competition->id}}"
                                                 >{{$competition->title}}</option>
                                             @endforeach

                                         </select>
                                     </div>
                                     <div class="form-group">
                                         <label for="">استان</label>
                                         <select id="provinces" name="provinces[]" class="form-control" multiple>
                                             <option value="" disabled >استان را انتخاب کنید</option>
                                             @foreach($provinces as $province)
                                                 <option {{in_array($province->id,$plan->provinces->pluck('id')->toArray()) ? "selected" : ""}}  value="{{$province->id}}"
                                                 >{{$province->name}}</option>
                                             @endforeach

                                         </select>
                                         <label for="">شهر</label>
                                         <select id="cities" name="cities[]" class="form-control" multiple>
                                             <option value="" disabled >شهر را انتخاب کنید</option>
                                             @foreach($cities as $city)
                                                 <option {{in_array($city->id,$plan->cities->pluck('id')->toArray()) ? "selected" : ""}}  value="{{$city->id}}"
                                                 >{{$city->name}}</option>
                                             @endforeach

                                         </select>
                                     </div>
                                     <div class="form-group">
                                         <div>
                                             <label for="">تعداد
                                             </label>
                                             <input type="number" class="form-control" name="quantity" value="{{$plan->quantity}}">
                                         </div>
                                     </div>
                                     <div class="form-group">
                                         <div>
                                             <label for="">حداقل سن
                                             </label>

                                             <input type="number" class="form-control" name="min_age" value="{{$plan->min_age}}">
                                         </div>
                                         <div>
                                             <label for="">حداکثر سن
                                             </label>
                                             <input type="number" class="form-control" name="max_age" value="{{$plan->max_age}}">
                                         </div>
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
      $("#competitions").selectize();
      $("#provinces").selectize();
      $("#cities").selectize();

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

