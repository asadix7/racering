<script>


    @if(session('success') !== null)
    Toast.fire({
        position:'top-end',
        icon: 'success',
        title: '{{ session('success') }}',
        timer: 5000
    })
    @endif

    @if(session('error'))
    Toast.fire({
        position: 'top-end',
        icon: 'warning',
        title: '{{ session('error') }}',
        timer: 5000
    })
    @elseif($errors->any())
    @php
        $allErrors = implode('<br>', $errors->all());
    @endphp

    Toast.fire({
        position: 'top-end',
        icon: 'error',
        title: '{!! $allErrors !!}',
        timer: 5000
    })
    @endif


</script>