<script>
    @if(session('success') !== null)
    showDashToast('success', '{{ session('success') }}');
    @endif

    @if(session('error'))
    showDashToast('error', '{{ session('error') }}');
    @elseif($errors->any())
    @php
        $allErrors = implode(' | ', $errors->all());
    @endphp
    showDashToast('error', '{!! $allErrors !!}');
    @endif
</script>
