@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','لیست کدتخفیف ها')
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
              <div class="card">
                  <div class="card-body">
                      <div class="row">
                          <div class="col">
                              <h5 class="float-right">لیست کدتخفیف ها</h5>
                              <a href="" class="btn btn-primary btn-sm float-left mb-3" data-toggle="modal" data-target="#exampleModal">افزودن تعرفه جدید</a>
                              <div style="clear: both"></div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col">
                              <table class="table table-bordered">
                                  <thead>
                                  <tr>
                                      <th>ردیف</th>
                                      <th>نام</th>
                                      <th>میزان( تومان )</th>
                                      <th> از  تاریخ</th>
                                      <th>تا  تاریخ</th>
                                      <th>عملیات</th>
                                  </tr>
                                  </thead>
                                  <tbody>
                                  @foreach($discounts as $plan)
                                      <tr>
                                          <td>{{ $loop->index + 1 }}</td>
                                          <td>{{ $plan->name }}</td>
                                          <td>{{ number_format((int)$plan->value) }}</td>
                                          <td>{{ verta($plan->start_at)->format('Y-m-d') }}</td>
                                          <td>{{ verta($plan->end_at)->format('Y-m-d') }}</td>
                                          <td>
                                              <a href="{{ route('admin.discount.edit',$plan->id) }}" class="badge badge-info">ویرایش</a> &nbsp;|&nbsp;
                                              <span class="badge badge-danger" onclick="askForDelete('{{ $plan->id }}')">حذف</span>
                                              <form id="delete-form-{{ $plan->id }}" action="{{ route('admin.discount.destroy',$plan->id) }}" method="post">
                                                  @csrf
                                                  @method('delete')
                                              </form>
                                          </td>
                                      </tr>
                                  @endforeach
                                  </tbody>
                              </table>
                          </div>
                      </div>
                  </div>
              </div>
            </div>
        </div>
    </div>




    <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">افزودن کدتخفیف جدید</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.discount.store') }}" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="">نام کد تخفیف </label>
                            <input type="text" class="form-control" name="name" value="">
                        </div>
                        <div class="form-group">
                            <label for="">میزان کد تخفیف
                                ( تومان )</label>
                            <input type="text" class="form-control" name="value" value="">
                        </div>
                        <div class="filter-group">
                            <label>از تاریخ </label>
                            <input class="form-control fc-datepicker hasDatepicker2"
                                   value="{{$requestData->get('from')}}" placeholder="ماه / روز / سال"
                                   name="from" type="text" id="dp1695380339021">
                        </div>
                        <div class="filter-group ">
                            <label>تا تاریخ </label>
                            <input class="form-control fc-datepicker hasDatepicker2" placeholder="ماه / روز / سال"
                                   name="to"  value="{{$requestData->get('to') }}"
                                   type="text" id="dp1695380339021">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">ذخیره</button>
                    </div>
                </form>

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


    @if(\Session::has('success'))
    <script>
        toastr.options =
            {
                "closeButton" : true,
                "progressBar" : true,
                "positionClass": "toast-bottom-left"
            }
        toastr.success("{{ session('success') }}");
    </script>
    @endif

@endsection
@section('script')
    <script>
        function askForDelete(id) {
            Swal.fire({
                text:  'آیا از حذف این تعرفه اطمینان دارید ؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'بله',
                cancelButtonText:'لغو عملیات'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-'+id).submit();
            }
        })
        }
    </script>

@endsection
