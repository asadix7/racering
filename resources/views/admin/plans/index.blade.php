@extends('admin.layouts.master')

@section('title','لیست تعرفه ها')
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
              <div class="card">
                  <div class="card-body">
                      <div class="row">
                          <div class="col">
                              <h5 class="float-right">لیست تعرفه ها</h5>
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
                                      <th>تعداد روز</th>
                                      <th>مبلغ (تومان)</th>
                                      <th>تاریخ ایجاد</th>
                                      <th>عملیات</th>
                                  </tr>
                                  </thead>
                                  <tbody>
                                  @foreach($plans as $plan)
                                      <tr>
                                          <td>{{ $loop->index + 1 }}</td>
                                          <td>{{ $plan->name }}</td>
                                          <td>{{ $plan->days }}</td>
                                          <td>{{ number_format($plan->amount) }}</td>
                                          <td>{{ verta($plan->created_at)->format('Y-m-d') }}</td>
                                          <td>
                                              <a href="{{ route('admin.plans.edit',$plan->id) }}" class="badge badge-info">ویرایش</a> &nbsp;|&nbsp;
                                              <span class="badge badge-danger" onclick="askForDelete('{{ $plan->id }}')">حذف</span>
                                              <form id="delete-form-{{ $plan->id }}" action="{{ route('admin.plans.destroy',$plan->id) }}" method="post">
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
                    <h5 class="modal-title" id="exampleModalLabel">افزودن تعرفه جدید</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.plans.store') }}" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="">نام فارسی</label>
                            <input type="text" class="form-control" name="name">
                        </div>
                        <div class="form-group">
                            <label for="">تعداد روز</label>
                            <input type="text" class="form-control" name="days">
                        </div>
                        <div class="form-group">
                            <label for="">مبلغ</label>
                            <input type="text" class="form-control" name="amount">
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
